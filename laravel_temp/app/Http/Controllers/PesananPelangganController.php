<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananPelangganController extends Controller
{
    /**
     * Menampilkan semua pesanan milik pelanggan yang login.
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
     * Menampilkan detail pesanan beserta ulasan produk.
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
     * Mengajukan pembatalan pesanan oleh pelanggan.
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

            // Pastikan pesanan milik pelanggan yang login dan kunci datanya.
            $pesanan = Pesanan::where('id_user', Auth::user()->id_user)
                ->where('id_pesanan', $id)
                ->lockForUpdate()
                ->firstOrFail();

            // Status yang masih memungkinkan diajukan pembatalan.
            $statusDiizinkan = [
                'menunggu_pembayaran',
                'dibayar',
                'diproses',
            ];

            if (!in_array($pesanan->status_pesanan, $statusDiizinkan, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan ini tidak dapat diajukan untuk pembatalan.',
                ]);
            }

            // Cek apakah pesanan sudah pernah memiliki permohonan.
            // Termasuk permohonan yang ditolak atau disetujui.
            $pernahMengajukan = DB::table('permohonan_pembatalan')
                ->where('id_pesanan', $pesanan->id_pesanan)
                ->exists();

            if ($pernahMengajukan) {
                throw ValidationException::withMessages([
                    'pembatalan' => 'Permohonan pembatalan pesanan ini sudah pernah diajukan.',
                ]);
            }

            // Simpan permohonan pembatalan.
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
}
