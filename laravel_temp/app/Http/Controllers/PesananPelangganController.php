<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Midtrans\Config;
use Midtrans\Snap;

class PesananPelangganController extends Controller
{
    /**
     * Menampilkan semua pesanan milik pelanggan.
     */
    public function index()
    {
        $pesanan = Pesanan::with([
            'detailPesanan.produk.ulasanProduk',
            'detailPesanan.varian',
            'detailPesanan.returProduk',
            'detailPesanan.ulasanProduk',
            'pembayaran',
            'pengiriman.ekspedisi',
            'alamat',
        ])
            ->where('id_user', Auth::user()->id_user)
            ->orderByDesc('tanggal_pesanan')
            ->orderByDesc('id_pesanan')
            ->paginate(10);

        return view('customer.pesanan.index', compact('pesanan'));
    }

    /**
     * Menampilkan detail pesanan.
     */
    public function show($id)
    {
        $pesanan = Pesanan::with([
            'detailPesanan.produk.ulasanProduk',
            'detailPesanan.varian',
            'detailPesanan.returProduk',
            'detailPesanan.ulasanProduk',
            'pembayaran',
            'pengiriman.ekspedisi',
            'alamat',
        ])
            ->where('id_user', Auth::user()->id_user)
            ->where('id_pesanan', $id)
            ->firstOrFail();

        return view('customer.pesanan.show', compact('pesanan'));
    }

    /**
     * Mengajukan pembatalan pesanan.
     */
    public function ajukanPembatalan(Request $request, $id)
    {
        $validated = $request->validate([
            'alasan' => 'required|string|max:255',
            'keterangan' => 'nullable|string|max:1000',
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.max' => 'Alasan maksimal 255 karakter.',
            'keterangan.max' => 'Keterangan maksimal 1000 karakter.',
        ]);

        DB::transaction(function () use ($id, $validated) {

            $pesanan = Pesanan::where('id_user', Auth::user()->id_user)
                ->where('id_pesanan', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $statusDiizinkan = [
                'menunggu_pembayaran',
                'dibayar',
                'diproses',
            ];

            if (!in_array(
                $pesanan->status_pesanan,
                $statusDiizinkan,
                true
            )) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Pesanan ini tidak dapat diajukan untuk pembatalan.',
                ]);
            }

            $pernahMengajukan = DB::table('permohonan_pembatalan')
                ->where('id_pesanan', $pesanan->id_pesanan)
                ->exists();

            if ($pernahMengajukan) {
                throw ValidationException::withMessages([
                    'pembatalan' =>
                        'Permohonan pembatalan pesanan ini sudah pernah diajukan.',
                ]);
            }

            DB::table('permohonan_pembatalan')->insert([
                'id_pesanan' => $pesanan->id_pesanan,
                'id_user' => Auth::user()->id_user,
                'alasan' => $validated['alasan'],
                'keterangan' => $validated['keterangan'] ?? null,
                'status_pembatalan' => 'menunggu',
                'tanggal_pengajuan' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            'Permohonan pembatalan berhasil dikirim. Silakan menunggu persetujuan admin.'
        );
    }

    /**
     * Melanjutkan pembayaran atau membuat transaksi Midtrans baru
     * untuk pesanan yang sama.
     */
    public function bayarUlang($id)
    {
        // Pastikan pesanan milik pelanggan yang login.
        $pesanan = Pesanan::where('id_user', Auth::user()->id_user)
            ->where('id_pesanan', $id)
            ->firstOrFail();

        if ($pesanan->status_pesanan !== 'menunggu_pembayaran') {
            return back()->with(
                'error',
                'Pesanan ini tidak dapat dibayar ulang.'
            );
        }

        // Ambil data pembayaran.
        $pembayaran = DB::table('pembayaran')
            ->where('id_pesanan', $pesanan->id_pesanan)
            ->first();

        if (!$pembayaran) {
            return back()->with(
                'error',
                'Data pembayaran tidak ditemukan.'
            );
        }

        if ($pembayaran->metode_pembayaran !== 'midtrans') {
            return back()->with(
                'error',
                'Pesanan ini bukan menggunakan pembayaran Midtrans.'
            );
        }

        if ($pembayaran->status_pembayaran === 'berhasil') {
            return back()->with(
                'error',
                'Pembayaran pesanan ini sudah berhasil.'
            );
        }

        if (!in_array(
            $pembayaran->status_pembayaran,
            ['menunggu', 'gagal'],
            true
        )) {
            return back()->with(
                'error',
                'Status pembayaran tidak memungkinkan untuk dilanjutkan.'
            );
        }

        // Jika URL transaksi tersedia, lanjutkan transaksi yang sama.
        if (
            $pembayaran->status_pembayaran === 'menunggu' &&
            !empty($pembayaran->snap_redirect_url)
        ) {
            return redirect()->away($pembayaran->snap_redirect_url);
        }

        try {
            // Pastikan konfigurasi Midtrans tersedia.
            if (!config('midtrans.server_key')) {
                throw new \RuntimeException(
                    'Konfigurasi Midtrans Server Key belum tersedia.'
                );
            }

            Config::$serverKey = config('midtrans.server_key');
            Config::$isProduction = (bool) config('midtrans.is_production');
            Config::$isSanitized = true;
            Config::$is3ds = true;

            $nominal = (int) round((float) $pembayaran->nominal);

            if ($nominal <= 0) {
                throw new \RuntimeException(
                    'Nominal pembayaran tidak valid.'
                );
            }

            // Buat ID transaksi baru untuk pesanan yang sama.
            $orderId = 'EM-' . $pesanan->id_pesanan . '-'
                . Str::upper(Str::random(10));

            $params = [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $nominal,
                ],
            ];

            // Buat transaksi baru di Midtrans.
            $snap = Snap::createTransaction($params);

            if (empty($snap->token) || empty($snap->redirect_url)) {
                throw new \RuntimeException(
                    'Midtrans tidak mengembalikan token atau URL pembayaran.'
                );
            }

            // Simpan transaksi baru dan perbarui pembayaran utama.
            DB::transaction(function () use (
                $pembayaran,
                $orderId,
                $snap
            ) {
                $paymentTerkunci = DB::table('pembayaran')
                    ->where('id_pembayaran', $pembayaran->id_pembayaran)
                    ->lockForUpdate()
                    ->first();

                if (!$paymentTerkunci) {
                    throw new \RuntimeException(
                        'Data pembayaran tidak ditemukan.'
                    );
                }

                if ($paymentTerkunci->status_pembayaran === 'berhasil') {
                    throw new \RuntimeException(
                        'Pembayaran sudah berhasil.'
                    );
                }

                if (!in_array(
                    $paymentTerkunci->status_pembayaran,
                    ['menunggu', 'gagal'],
                    true
                )) {
                    throw new \RuntimeException(
                        'Status pembayaran sudah berubah.'
                    );
                }

                // Jika transaksi lain sudah memiliki URL,
                // jangan menimpa transaksi tersebut.
                if (
                    $paymentTerkunci->status_pembayaran === 'menunggu' &&
                    !empty($paymentTerkunci->snap_redirect_url)
                ) {
                    throw new \RuntimeException(
                        'Transaksi pembayaran sudah dibuat. Muat ulang halaman.'
                    );
                }

                DB::table('midtrans_transaksi')->insert([
                    'id_pembayaran' => $pembayaran->id_pembayaran,
                    'order_id' => $orderId,
                    'snap_token' => $snap->token,
                    'snap_redirect_url' => $snap->redirect_url,
                    'transaction_status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('pembayaran')
                    ->where('id_pembayaran', $pembayaran->id_pembayaran)
                    ->update([
                        'midtrans_order_id' => $orderId,
                        'snap_token' => $snap->token,
                        'snap_redirect_url' => $snap->redirect_url,
                        'transaction_status' => 'pending',
                        'fraud_status' => null,
                        'status_pembayaran' => 'menunggu',
                    ]);
            });

            Log::info('Transaksi pembayaran Midtrans berhasil dibuat.', [
                'id_pesanan' => $id,
                'order_id' => $orderId,
            ]);

            return redirect()->away($snap->redirect_url);

        } catch (\Throwable $e) {

            Log::error('Gagal membuat pembayaran ulang Midtrans.', [
                'id_pesanan' => $id,
                'error' => $e->getMessage(),
            ]);

            return back()->with(
                'error',
                'Pembayaran gagal dibuat. Silakan coba kembali.'
            );
        }
    }
}
