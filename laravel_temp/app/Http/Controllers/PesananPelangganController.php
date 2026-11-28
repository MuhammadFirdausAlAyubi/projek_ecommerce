<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PesananPelangganController extends Controller
{
    /**
     * Menampilkan semua pesanan milik pelanggan yang login.
     */
    public function index()
    {
        $pesanan = Pesanan::with([
            'detailPesanan.produk.ulasanProduk',
            'detailPesanan.returProduk',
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
            'detailPesanan.returProduk',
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
        $request->validate([
            'alasan' => 'required|string|max:255',
            'keterangan' => 'nullable|string|max:1000',
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.max' => 'Alasan maksimal 255 karakter.',
            'keterangan.max' => 'Keterangan maksimal 1000 karakter.',
        ]);

        // Pastikan pesanan milik pelanggan yang login.
        $pesanan = Pesanan::where('id_user', Auth::user()->id_user)
            ->where('id_pesanan', $id)
            ->firstOrFail();

        // Status yang masih memungkinkan diajukan pembatalan.
        $statusDiizinkan = [
            'menunggu_pembayaran',
            'dibayar',
            'diproses',
        ];

        if (!in_array($pesanan->status_pesanan, $statusDiizinkan)) {
            return back()->with(
                'error',
                'Pesanan ini tidak dapat diajukan untuk pembatalan.'
            );
        }

        // Cek apakah masih ada permohonan yang menunggu.
        $permohonanAktif = DB::table('permohonan_pembatalan')
            ->where('id_pesanan', $pesanan->id_pesanan)
            ->where('status_pembatalan', 'menunggu')
            ->exists();

        if ($permohonanAktif) {
            return back()->with(
                'error',
                'Permohonan pembatalan pesanan ini sudah diajukan dan sedang menunggu persetujuan admin.'
            );
        }

        // Simpan permohonan pembatalan.
        DB::table('permohonan_pembatalan')->insert([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_user' => Auth::user()->id_user,
            'alasan' => $request->alasan,
            'keterangan' => $request->keterangan,
            'status_pembatalan' => 'menunggu',
            'tanggal_pengajuan' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with(
            'success',
            'Permohonan pembatalan berhasil dikirim. Silakan menunggu persetujuan admin.'
        );
    }
}