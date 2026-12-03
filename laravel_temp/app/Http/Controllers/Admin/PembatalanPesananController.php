<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PembatalanPesananController extends Controller
{
    // Menampilkan daftar permohonan pembatalan
    public function index(Request $request)
    {
        $query = DB::table('permohonan_pembatalan as p')
            ->join('pesanan as ps', 'ps.id_pesanan', '=', 'p.id_pesanan')
            ->join('user as u', 'u.id_user', '=', 'p.id_user')
            ->select(
                'p.*',
                'ps.status_pesanan',
                'ps.total_harga',
                'u.nama as nama_pelanggan',
                'u.email as email_pelanggan'
            );

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('p.id_pembatalan', $search)
                    ->orWhere('p.id_pesanan', $search)
                    ->orWhere('u.nama', 'like', "%{$search}%")
                    ->orWhere('u.email', 'like', "%{$search}%");
            });
        }

        if (in_array($request->status, [
            'menunggu',
            'disetujui',
            'ditolak'
        ], true)) {
            $query->where('p.status_pembatalan', $request->status);
        }

        $permohonan = $query
            ->orderByDesc('p.tanggal_pengajuan')
            ->paginate(10)
            ->withQueryString();

        $total = DB::table('permohonan_pembatalan')->count();

        $menunggu = DB::table('permohonan_pembatalan')
            ->where('status_pembatalan', 'menunggu')
            ->count();

        $disetujui = DB::table('permohonan_pembatalan')
            ->where('status_pembatalan', 'disetujui')
            ->count();

        $ditolak = DB::table('permohonan_pembatalan')
            ->where('status_pembatalan', 'ditolak')
            ->count();

        return view('admin.pembatalan.index', compact(
            'permohonan',
            'total',
            'menunggu',
            'disetujui',
            'ditolak'
        ));
    }

    // Menampilkan detail permohonan
    public function show(string $id)
    {
        $permohonan = DB::table('permohonan_pembatalan as p')
            ->join('pesanan as ps', 'ps.id_pesanan', '=', 'p.id_pesanan')
            ->join('user as u', 'u.id_user', '=', 'p.id_user')
            ->select(
                'p.*',
                'ps.status_pesanan',
                'ps.total_harga',
                'ps.tanggal_pesanan',
                'u.nama as nama_pelanggan',
                'u.email as email_pelanggan'
            )
            ->where('p.id_pembatalan', $id)
            ->first();

        abort_unless($permohonan, 404);

        $pesanan = Pesanan::with([
            'detailPesanan.produk',
            'detailPesanan.varian',
        ])->findOrFail($permohonan->id_pesanan);

        return view('admin.pembatalan.show', compact(
            'permohonan',
            'pesanan'
        ));
    }

    // Menyetujui permohonan dan mengembalikan stok
    public function setujui(string $id)
    {
        DB::transaction(function () use ($id) {

            // Kunci permohonan pembatalan
            $permohonan = DB::table('permohonan_pembatalan')
                ->where('id_pembatalan', $id)
                ->lockForUpdate()
                ->first();

            if (!$permohonan) {
                abort(404);
            }

            if ($permohonan->status_pembatalan !== 'menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan ini sudah pernah diproses.'
                ]);
            }

            // Kunci pesanan
            $pesanan = Pesanan::where(
                'id_pesanan',
                $permohonan->id_pesanan
            )->lockForUpdate()->firstOrFail();

            if (!in_array($pesanan->status_pesanan, [
                'menunggu_pembayaran',
                'dibayar',
                'diproses'
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan tidak dapat dibatalkan karena statusnya sudah berubah.'
                ]);
            }

            // Pastikan stok belum pernah dikembalikan
            if ((int) $pesanan->stok_dikembalikan === 0) {

                // Ambil seluruh detail pesanan
                $details = $pesanan->detailPesanan()
                    ->lockForUpdate()
                    ->get();

                foreach ($details as $detail) {

                    $jumlah = (int) $detail->jumlah;

                    if ($jumlah <= 0) {
                        throw ValidationException::withMessages([
                            'stok' => 'Jumlah produk tidak valid.'
                        ]);
                    }

                    // Kembalikan stok utama produk
                    $stok = DB::table('stok')
                        ->where('id_produk', $detail->id_produk)
                        ->lockForUpdate()
                        ->first();

                    if (!$stok) {
                        throw ValidationException::withMessages([
                            'stok' => 'Data stok produk ID ' .
                                $detail->id_produk .
                                ' tidak ditemukan.'
                        ]);
                    }

                    DB::table('stok')
                        ->where('id_produk', $detail->id_produk)
                        ->increment('jumlah_stok', $jumlah);

                    // Kembalikan stok varian jika menggunakan varian
                    if ($detail->id_varian !== null) {

                        $varian = DB::table('varian_produk')
                            ->where('id_varian', $detail->id_varian)
                            ->where('id_produk', $detail->id_produk)
                            ->lockForUpdate()
                            ->first();

                        if (!$varian) {
                            throw ValidationException::withMessages([
                                'stok' => 'Data varian ID ' .
                                    $detail->id_varian .
                                    ' tidak ditemukan.'
                            ]);
                        }

                        DB::table('varian_produk')
                            ->where('id_varian', $detail->id_varian)
                            ->where('id_produk', $detail->id_produk)
                            ->increment('jumlah_stok', $jumlah);
                    }
                }

                // Tandai stok sudah dikembalikan
                DB::table('pesanan')
                    ->where('id_pesanan', $pesanan->id_pesanan)
                    ->update([
                        'stok_dikembalikan' => 1
                    ]);
            }

            // Ubah status pesanan menjadi dibatalkan
            $pesanan->status_pesanan = 'dibatalkan';
            $pesanan->save();

            // Tandai permohonan sudah disetujui
            DB::table('permohonan_pembatalan')
                ->where('id_pembatalan', $id)
                ->update([
                    'status_pembatalan' => 'disetujui',
                    'id_admin' => Auth::user()->id_user,
                    'alasan_penolakan' => null,
                    'tanggal_diproses' => now(),
                    'updated_at' => now()
                ]);
        });

        return redirect()
            ->route('admin.pembatalan.show', $id)
            ->with(
                'success',
                'Permohonan pembatalan berhasil disetujui dan stok dikembalikan.'
            );
    }

    // Menolak permohonan
    public function tolak(Request $request, string $id)
    {
        $validated = $request->validate([
            'alasan_penolakan' => [
                'required',
                'string',
                'max:1000'
            ]
        ]);

        DB::transaction(function () use ($id, $validated) {

            $permohonan = DB::table('permohonan_pembatalan')
                ->where('id_pembatalan', $id)
                ->lockForUpdate()
                ->first();

            if (!$permohonan) {
                abort(404);
            }

            if ($permohonan->status_pembatalan !== 'menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan ini sudah pernah diproses.'
                ]);
            }

            DB::table('permohonan_pembatalan')
                ->where('id_pembatalan', $id)
                ->update([
                    'status_pembatalan' => 'ditolak',
                    'id_admin' => Auth::user()->id_user,
                    'alasan_penolakan' => $validated['alasan_penolakan'],
                    'tanggal_diproses' => now(),
                    'updated_at' => now()
                ]);
        });

        return redirect()
            ->route('admin.pembatalan.show', $id)
            ->with(
                'success',
                'Permohonan pembatalan berhasil ditolak.'
            );
    }
}
