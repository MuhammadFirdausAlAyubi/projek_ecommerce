<?php

namespace App\Http\Controllers;

use App\Models\DetailPesanan;
use App\Models\Pesanan;
use App\Models\ReturProduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReturPelangganController extends Controller
{
    /**
     * Menampilkan halaman pengajuan retur.
     */
    public function create(string $id_pesanan)
    {
        $pesanan = Pesanan::with([
            'detailPesanan.produk',
            'detailPesanan.returProduk',
        ])
            ->where('id_pesanan', $id_pesanan)
            ->where('id_user', Auth::user()->id_user)
            ->where('status_pesanan', 'selesai')
            ->firstOrFail();

        return view('customer.retur.create', compact('pesanan'));
    }

    /**
     * Menyimpan pengajuan retur pelanggan.
     */
    public function store(
        Request $request,
        string $id_pesanan
    ) {
        // Validasi data pengajuan retur.
        $validated = $request->validate([
            'id_detail_pesanan' => [
                'required',
                'integer',
            ],
            'jumlah_retur' => [
                'required',
                'integer',
                'min:1',
            ],
            'alasan' => [
                'required',
                'string',
                'min:10',
                'max:5000',
            ],
            'bukti_retur' => [
                'required',
                'array',
                'min:1',
                'max:5',
            ],
            'bukti_retur.*' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp,mp4,mov,webm',
                'max:20480',
            ],
        ], [
            'id_detail_pesanan.required' =>
                'Produk yang ingin diretur wajib dipilih.',

            'jumlah_retur.required' =>
                'Jumlah produk yang diretur wajib diisi.',

            'jumlah_retur.integer' =>
                'Jumlah retur harus berupa angka bulat.',

            'jumlah_retur.min' =>
                'Jumlah retur minimal 1 produk.',

            'alasan.required' =>
                'Alasan retur wajib diisi.',

            'alasan.min' =>
                'Alasan retur minimal 10 karakter.',

            'alasan.max' =>
                'Alasan retur maksimal 5000 karakter.',

            'bukti_retur.required' =>
                'Foto atau video bukti retur wajib diunggah.',

            'bukti_retur.array' =>
                'Bukti retur harus berupa kumpulan file.',

            'bukti_retur.min' =>
                'Minimal unggah satu bukti retur.',

            'bukti_retur.max' =>
                'Maksimal unggah lima file bukti retur.',

            'bukti_retur.*.required' =>
                'Setiap file bukti retur wajib diisi.',

            'bukti_retur.*.file' =>
                'Bukti retur harus berupa file yang valid.',

            'bukti_retur.*.mimes' =>
                'Format bukti harus JPG, JPEG, PNG, WEBP, MP4, MOV, atau WEBM.',

            'bukti_retur.*.max' =>
                'Ukuran setiap file maksimal 20 MB.',
        ]);

        // Menyimpan file bukti retur.
        $buktiPaths = [];

        try {
            foreach ($request->file('bukti_retur') as $file) {
                $path = $file->store(
                    'retur/bukti',
                    'public'
                );

                if (!$path) {
                    throw new \RuntimeException(
                        'Gagal menyimpan file bukti retur.'
                    );
                }

                $buktiPaths[] = $path;
            }

            // Menyimpan pengajuan retur ke database.
            DB::transaction(function () use (
                $id_pesanan,
                $validated,
                $buktiPaths
            ) {
                $detail = DetailPesanan::where(
                    'id_detail_pesanan',
                    $validated['id_detail_pesanan']
                )
                    ->where('id_pesanan', $id_pesanan)
                    ->whereHas('pesanan', function ($query) {
                        $query
                            ->where(
                                'id_user',
                                Auth::user()->id_user
                            )
                            ->where('status_pesanan', 'selesai');
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                // Memastikan produk belum pernah diajukan retur.
                $sudahPernahDiretur = ReturProduk::where(
                    'id_detail_pesanan',
                    $detail->id_detail_pesanan
                )->exists();

                if ($sudahPernahDiretur) {
                    throw ValidationException::withMessages([
                        'id_detail_pesanan' =>
                            'Produk ini sudah pernah diajukan retur dan tidak dapat diajukan kembali.',
                    ]);
                }

                // Memastikan jumlah retur tidak melebihi jumlah pembelian.
                if (
                    (int) $validated['jumlah_retur'] >
                    (int) $detail->jumlah
                ) {
                    throw ValidationException::withMessages([
                        'jumlah_retur' =>
                            'Jumlah retur tidak boleh melebihi jumlah produk yang dibeli.',
                    ]);
                }

                // Membuat data pengajuan retur.
                ReturProduk::create([
                    'id_detail_pesanan' =>
                        $detail->id_detail_pesanan,

                    'tanggal_retur' => now(),

                    'jumlah_retur' =>
                        $validated['jumlah_retur'],

                    'alasan' =>
                        $validated['alasan'],

                    'bukti_retur' =>
                        $buktiPaths,

                    'status_retur' => 'diajukan',

                    'keputusan_admin' => null,
                ]);
            });
        } catch (Throwable $e) {
            // Menghapus file jika proses database gagal.
            Storage::disk('public')->delete($buktiPaths);

            throw $e;
        }

        return redirect()
            ->route('pesanan-saya.show', $id_pesanan)
            ->with(
                'success',
                'Pengajuan retur berhasil dikirim dan menunggu pemeriksaan admin.'
            );
    }
}
