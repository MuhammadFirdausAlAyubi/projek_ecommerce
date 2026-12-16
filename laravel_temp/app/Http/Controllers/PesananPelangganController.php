<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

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
        $user = Auth::user();

        // Pastikan pesanan milik pelanggan yang sedang login.
        $pesanan = Pesanan::with('pembayaran')
            ->where('id_pesanan', $id)
            ->where('id_user', $user->id_user)
            ->firstOrFail();

        // Pembayaran ulang hanya untuk pesanan yang belum dibayar.
        if ($pesanan->status_pesanan !== 'menunggu_pembayaran') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan ini tidak dapat dibayar ulang.',
            ], 422);
        }

        $pembayaran = $pesanan->pembayaran;

        if (!$pembayaran) {
            return response()->json([
                'success' => false,
                'message' => 'Data pembayaran tidak ditemukan.',
            ], 404);
        }

        if ($pembayaran->metode_pembayaran !== 'midtrans') {
            return response()->json([
                'success' => false,
                'message' => 'Metode pembayaran pesanan ini bukan Midtrans.',
            ], 422);
        }

        if (!in_array($pembayaran->status_pembayaran, ['menunggu', 'gagal'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Status pembayaran tidak memungkinkan untuk dibayar ulang.',
            ], 422);
        }

        // Jika transaksi masih menunggu dan Snap Token tersedia,
        // gunakan token yang sama.
        if (
            $pembayaran->status_pembayaran === 'menunggu'
            && !empty($pembayaran->snap_token)
        ) {
            return response()->json([
                'success' => true,
                'metode_pembayaran' => 'midtrans',
                'snap_token' => $pembayaran->snap_token,
                'client_key' => config('midtrans.client_key'),
                'is_production' => (bool) config('midtrans.is_production'),
                'redirect_url' => route('pesanan-saya.show', $pesanan->id_pesanan),
                'message' => 'Transaksi pembayaran berhasil dimuat.',
            ]);
        }

        // Buat transaksi baru jika pembayaran sebelumnya gagal
        // atau Snap Token sebelumnya tidak tersedia.
        try {
            if (!config('midtrans.server_key')) {
                throw new \RuntimeException('MIDTRANS_SERVER_KEY belum diatur.');
            }

            if (!config('midtrans.client_key')) {
                throw new \RuntimeException('MIDTRANS_CLIENT_KEY belum diatur.');
            }

            Config::$serverKey = config('midtrans.server_key');
            Config::$isProduction = (bool) config('midtrans.is_production');
            Config::$isSanitized = true;
            Config::$is3ds = true;

            $nominal = (int) round((float) $pembayaran->nominal);

            if ($nominal <= 0) {
                throw new \RuntimeException('Nominal pembayaran tidak valid.');
            }

            $orderId = 'EM-' . $pesanan->id_pesanan . '-'
                . Str::upper(Str::random(8));

            $params = [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $nominal,
                ],
            ];

            $snap = Snap::createTransaction($params);

            if (empty($snap->token) || empty($snap->redirect_url)) {
                throw new \RuntimeException(
                    'Midtrans tidak mengembalikan Snap Token atau URL pembayaran.'
                );
            }

            DB::transaction(function () use ($pembayaran, $orderId, $snap) {
                $paymentTerkunci = DB::table('pembayaran')
                    ->where('id_pembayaran', $pembayaran->id_pembayaran)
                    ->lockForUpdate()
                    ->first();

                if (!$paymentTerkunci) {
                    throw new \RuntimeException('Data pembayaran tidak ditemukan.');
                }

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

                DB::table('midtrans_transaksi')->insert([
                    'id_pembayaran' => $pembayaran->id_pembayaran,
                    'order_id' => $orderId,
                    'snap_token' => $snap->token,
                    'snap_redirect_url' => $snap->redirect_url,
                    'transaction_status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            return response()->json([
                'success' => true,
                'metode_pembayaran' => 'midtrans',
                'snap_token' => $snap->token,
                'client_key' => config('midtrans.client_key'),
                'is_production' => (bool) config('midtrans.is_production'),
                'redirect_url' => route('pesanan-saya.show', $pesanan->id_pesanan),
                'message' => 'Transaksi pembayaran baru berhasil dibuat.',
            ]);

        } catch (\Throwable $e) {
            Log::error('Gagal membuat transaksi pembayaran ulang Midtrans.', [
                'id_pesanan' => $pesanan->id_pesanan,
                'pesan' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyiapkan pembayaran. Silakan coba beberapa saat lagi.',
            ], 500);
        }
    }

    /**
     * Mengambil dan menyinkronkan status pembayaran terbaru dari Midtrans.
     */
    public function cekStatusPembayaran($id)
    {
        $pesanan = Pesanan::with('pembayaran')
            ->where('id_pesanan', $id)
            ->where('id_user', Auth::user()->id_user)
            ->firstOrFail();

        $pembayaran = $pesanan->pembayaran;

        // Jika tidak menggunakan Midtrans, gunakan status database.
        if (
            !$pembayaran ||
            $pembayaran->metode_pembayaran !== 'midtrans' ||
            empty($pembayaran->midtrans_order_id)
        ) {
            return response()->json([
                'success' => true,
                'status_pesanan' => $pesanan->status_pesanan,
                'status_pembayaran' => $pembayaran
                    ? $pembayaran->status_pembayaran
                    : null,
            ]);
        }

        try {
            if (!config('midtrans.server_key')) {
                throw new \RuntimeException(
                    'MIDTRANS_SERVER_KEY belum dikonfigurasi.'
                );
            }

            Config::$serverKey = config('midtrans.server_key');
            Config::$isProduction = (bool) config('midtrans.is_production');
            Config::$isSanitized = true;
            Config::$is3ds = true;

            // Meminta status transaksi langsung ke Midtrans.
            $orderId = $pembayaran->midtrans_order_id;
            $status = Transaction::status($orderId);

            // Validasi order ID.
            if (
                empty($status->order_id) ||
                $status->order_id !== $orderId
            ) {
                throw new \RuntimeException(
                    'Order ID dari respons Midtrans tidak sesuai.'
                );
            }

            // Validasi nominal transaksi.
            if (
                !isset($status->gross_amount) ||
                !is_numeric($status->gross_amount) ||
                round((float) $status->gross_amount, 2) !==
                round((float) $pembayaran->nominal, 2)
            ) {
                throw new \RuntimeException(
                    'Nominal transaksi Midtrans tidak sesuai.'
                );
            }

            $transactionStatus = $status->transaction_status ?? null;
            $fraudStatus = $status->fraud_status ?? null;

            DB::transaction(function () use (
                $pembayaran,
                $pesanan,
                $orderId,
                $transactionStatus,
                $fraudStatus
            ) {
                $payment = Pembayaran::where(
                    'id_pembayaran',
                    $pembayaran->id_pembayaran
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                $pesananTerkunci = Pesanan::where(
                    'id_pesanan',
                    $pesanan->id_pesanan
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                // Pastikan transaksi yang diperiksa masih transaksi aktif.
                if ($payment->midtrans_order_id !== $orderId) {
                    return;
                }

                $isSuccessful =
                    $transactionStatus === 'settlement' ||
                    (
                        $transactionStatus === 'capture' &&
                        $fraudStatus === 'accept'
                    );

                // Jangan menurunkan status pembayaran yang sudah berhasil.
                if ($payment->status_pembayaran !== 'berhasil') {

                    if ($isSuccessful) {

                        // Lindungi pesanan yang sudah dibatalkan.
                        if (
                            $pesananTerkunci->status_pesanan !== 'dibatalkan' &&
                            (int) $pesananTerkunci->stok_dikembalikan !== 1
                        ) {
                            $payment->status_pembayaran = 'berhasil';

                            if (!$payment->tanggal_pembayaran) {
                                $payment->tanggal_pembayaran = now();
                            }

                            if (
                                $pesananTerkunci->status_pesanan ===
                                'menunggu_pembayaran'
                            ) {
                                $pesananTerkunci->status_pesanan = 'dibayar';
                                $pesananTerkunci->save();
                            }
                        }

                    } elseif ($transactionStatus === 'pending') {

                        $payment->status_pembayaran = 'menunggu';

                    } elseif (in_array($transactionStatus, [
                        'deny',
                        'cancel',
                        'expire',
                        'failure',
                    ], true)) {

                        $payment->status_pembayaran = 'gagal';
                    }
                }

                // Simpan status transaksi Midtrans.
                $payment->transaction_status = $transactionStatus;
                $payment->fraud_status = $fraudStatus;
                $payment->save();

                // Perbarui riwayat transaksi.
                DB::table('midtrans_transaksi')
                    ->where('order_id', $orderId)
                    ->update([
                        'transaction_status' => $transactionStatus,
                        'updated_at' => now(),
                    ]);
            });

            // Ambil ulang status terbaru dari database.
            $pesanan->refresh();
            $pesanan->load('pembayaran');

        } catch (\Throwable $e) {
            Log::warning(
                'Gagal melakukan sinkronisasi status pembayaran Midtrans.',
                [
                    'id_pesanan' => $pesanan->id_pesanan,
                    'order_id' => $pembayaran->midtrans_order_id,
                    'error' => $e->getMessage(),
                ]
            );

            // Jika Midtrans gagal diakses, gunakan status terakhir database.
            $pesanan->refresh();
            $pesanan->load('pembayaran');
        }

        return response()->json([
            'success' => true,
            'status_pesanan' => $pesanan->status_pesanan,
            'status_pembayaran' => $pesanan->pembayaran
                ? $pesanan->pembayaran->status_pembayaran
                : null,
        ]);
    }
}
