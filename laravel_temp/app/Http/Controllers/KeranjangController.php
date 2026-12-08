<?php

namespace App\Http\Controllers;

use App\Models\Keranjang;
use App\Models\DetailKeranjang;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KeranjangController extends Controller
{
    // Mengambil atau membuat keranjang aktif milik user
    private function keranjangAktif()
    {
        return Keranjang::firstOrCreate(
            [
                'id_user' => Auth::id(),
                'status_keranjang' => 'aktif',
            ],
            [
                'tanggal_dibuat' => now(),
            ]
        );
    }

    // Menampilkan isi keranjang
    public function index()
    {
        // Membersihkan data Beli Sekarang saat kembali ke keranjang
        session()->forget('beli_langsung');

        $keranjang = $this->keranjangAktif();

        $keranjang->load([
            'detailKeranjang.produk.stok',
            'detailKeranjang.varian',
        ]);

        $total = $keranjang->detailKeranjang->sum(function ($detail) {
            if ($detail->id_varian !== null) {
                // Produk dengan varian harus memakai harga varian
                if (!$detail->varian || $detail->varian->harga === null) {
                    return 0;
                }

                $harga = (float) $detail->varian->harga;
            } else {
                // Produk tanpa varian memakai harga produk utama
                $harga = (float) $detail->produk->harga_jual;
            }

            return (int) $detail->jumlah * $harga;
        });

        return view('customer.keranjang', compact(
            'keranjang',
            'total'
        ));
    }

    // Menambahkan produk ke keranjang atau Beli Sekarang
    public function tambah(Request $request, $id_produk)
    {
        $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
            'id_varian' => ['nullable', 'integer'],
        ]);

        $jumlah = (int) $request->input('jumlah', 1);
        $idVarian = $request->input('id_varian');

        // Menentukan apakah tombol yang digunakan adalah Beli Sekarang
        $beliLangsung = $request->boolean('beli_langsung');

        $hasil = DB::transaction(function () use (
            $id_produk,
            $jumlah,
            $idVarian,
            $beliLangsung
        ) {
            $produk = Produk::where('id_produk', $id_produk)
                ->where('status_produk', 'aktif')
                ->first();

            if (!$produk) {
                return 'Produk tidak ditemukan atau tidak aktif.';
            }

            // Kunci stok utama agar pemeriksaan stok tidak bentrok
            // dengan transaksi lain yang sedang berlangsung.
            $stokUtama = DB::table('stok')
                ->where('id_produk', $id_produk)
                ->lockForUpdate()
                ->first();

            if (!$stokUtama) {
                return 'Data stok produk tidak ditemukan.';
            }

            $varian = null;

            // Jika produk memiliki varian
            if ($idVarian !== null) {
                $varian = DB::table('varian_produk')
                    ->where('id_varian', $idVarian)
                    ->where('id_produk', $id_produk)
                    ->where('status_varian', 1)
                    ->lockForUpdate()
                    ->first();

                if (!$varian) {
                    return 'Varian produk tidak ditemukan atau tidak aktif.';
                }

                if ($varian->harga === null) {
                    return 'Harga varian belum diatur oleh admin.';
                }

                if ($jumlah > $varian->jumlah_stok) {
                    return 'Jumlah melebihi stok varian yang tersedia (' .
                        $varian->jumlah_stok . ').';
                }

                if ($jumlah > $stokUtama->jumlah_stok) {
                    return 'Jumlah melebihi stok utama yang tersedia (' .
                        $stokUtama->jumlah_stok . ').';
                }
            } else {
                // Produk tanpa varian
                $jumlahVarian = DB::table('varian_produk')
                    ->where('id_produk', $id_produk)
                    ->where('status_varian', 1)
                    ->count();

                if ($jumlahVarian > 0) {
                    return 'Silakan pilih varian produk terlebih dahulu.';
                }

                if ($jumlah > $stokUtama->jumlah_stok) {
                    return 'Jumlah melebihi stok yang tersedia (' .
                        $stokUtama->jumlah_stok . ').';
                }
            }

            // Jika Beli Sekarang, jangan masukkan produk ke keranjang
            if ($beliLangsung) {
                return null;
            }

            $keranjang = $this->keranjangAktif();

            $detail = DetailKeranjang::where(
                'id_keranjang',
                $keranjang->id_keranjang
            )
                ->where('id_produk', $id_produk)
                ->where('id_varian', $idVarian)
                ->lockForUpdate()
                ->first();

            $jumlahBaru = $jumlah + ($detail->jumlah ?? 0);

            // Hitung jumlah semua varian dari produk yang sama
            // agar tidak melebihi stok utama produk.
            $totalJumlahProduk = DetailKeranjang::where(
                'id_keranjang',
                $keranjang->id_keranjang
            )
                ->where('id_produk', $id_produk)
                ->sum('jumlah');

            $totalJumlahProduk = (int) $totalJumlahProduk + $jumlah;

            if ($totalJumlahProduk > $stokUtama->jumlah_stok) {
                return 'Total jumlah seluruh varian melebihi stok utama yang tersedia (' .
                    $stokUtama->jumlah_stok . ').';
            }

            // Periksa stok varian yang dipilih
            if (
                $idVarian !== null &&
                $jumlahBaru > $varian->jumlah_stok
            ) {
                return 'Jumlah melebihi stok varian yang tersedia (' .
                    $varian->jumlah_stok . ').';
            }

            if ($detail) {
                $detail->update([
                    'jumlah' => $jumlahBaru,
                ]);
            } else {
                DetailKeranjang::create([
                    'id_keranjang' => $keranjang->id_keranjang,
                    'id_produk' => $produk->id_produk,
                    'id_varian' => $idVarian,
                    'jumlah' => $jumlah,
                    'tanggal_ditambahkan' => now(),
                ]);
            }

            return null;
        });

       if ($hasil !== null) {
            return back()
                ->with('auth_alert', [
                    'icon' => 'error',
                    'title' => 'Gagal Menambahkan Produk!',
                    'text' => $hasil,
                    'confirmButtonText' => 'Oke',
                    'confirmButtonColor' => '#155eef',
                ]);
        }

        if ($beliLangsung) {
            session()->put('beli_langsung', [
                'id_produk' => (int) $id_produk,
                'id_varian' => $idVarian !== null ? (int) $idVarian : null,
                'jumlah' => $jumlah,
            ]);

            return redirect()->route('checkout.index');
        }

        // Jika tombol Tambah ke Keranjang diklik
        return redirect()
            ->route('keranjang.index')
            ->with('auth_alert', [
                'icon' => 'success',
                'title' => 'Berhasil!',
                'text' => 'Produk berhasil ditambahkan ke keranjang.',
                'confirmButtonText' => 'Oke',
                'confirmButtonColor' => '#155eef',
            ]);
    }

    // Mengubah jumlah produk
    public function update(Request $request, $id_detail_keranjang)
    {
        $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $keranjang = $this->keranjangAktif();

        $hasil = DB::transaction(function () use (
            $request,
            $keranjang,
            $id_detail_keranjang
        ) {
            $detail = DetailKeranjang::where(
                'id_keranjang',
                $keranjang->id_keranjang
            )->where(
                'id_detail_keranjang',
                $id_detail_keranjang
            )->lockForUpdate()->firstOrFail();

            $jumlah = (int) $request->jumlah;

            $stokUtama = DB::table('stok')
                ->where('id_produk', $detail->id_produk)
                ->lockForUpdate()
                ->first();

            if (!$stokUtama) {
                return 'Data stok produk tidak ditemukan.';
            }

            // Hitung jumlah produk lain dalam keranjang,
            // termasuk varian lain dari produk yang sama.
            $totalVarianLain = DetailKeranjang::where(
                'id_keranjang',
                $keranjang->id_keranjang
            )
                ->where('id_produk', $detail->id_produk)
                ->where(
                    'id_detail_keranjang',
                    '!=',
                    $id_detail_keranjang
                )
                ->sum('jumlah');

            $totalKeseluruhan = (int) $totalVarianLain + $jumlah;

            if ($totalKeseluruhan > $stokUtama->jumlah_stok) {
                return 'Total jumlah seluruh varian melebihi stok utama yang tersedia (' .
                    $stokUtama->jumlah_stok . ').';
            }

            // Jika produk menggunakan varian
            if ($detail->id_varian !== null) {
                $varian = DB::table('varian_produk')
                    ->where('id_varian', $detail->id_varian)
                    ->where('id_produk', $detail->id_produk)
                    ->where('status_varian', 1)
                    ->lockForUpdate()
                    ->first();

                if (!$varian) {
                    return 'Varian produk tidak ditemukan atau tidak aktif.';
                }

                if ($varian->harga === null) {
                    return 'Harga varian belum diatur oleh admin.';
                }

                if ($jumlah > $varian->jumlah_stok) {
                    return 'Jumlah melebihi stok varian yang tersedia (' .
                        $varian->jumlah_stok . ').';
                }
            }

            $detail->update([
                'jumlah' => $jumlah,
            ]);

            return null;
        });

        if ($hasil !== null) {
            return back()
                ->with('auth_alert', [
                    'icon' => 'error',
                    'title' => 'Stok Tidak Mencukupi!',
                    'text' => $hasil,
                    'confirmButtonText' => 'Oke',
                    'confirmButtonColor' => '#155eef',
                ]);
        }
        return redirect()
            ->route('keranjang.index')
            ->with('auth_alert', [
                'icon' => 'success',
                'title' => 'Berhasil!',
                'text' => 'Jumlah produk berhasil diperbarui.',
                'confirmButtonText' => 'Oke',
                'confirmButtonColor' => '#155eef',
            ]);
    }

    // Menghapus produk dari keranjang
    public function hapus($id_detail_keranjang)
    {
        $keranjang = $this->keranjangAktif();

        $detail = DetailKeranjang::where(
            'id_keranjang',
            $keranjang->id_keranjang
        )->where(
            'id_detail_keranjang',
            $id_detail_keranjang
        )->firstOrFail();

        $detail->delete();

        return redirect()
            ->route('keranjang.index')
            ->with('auth_alert', [
                'icon' => 'success',
                'title' => 'Berhasil!',
                'text' => 'Produk berhasil dihapus dari keranjang.',
                'confirmButtonText' => 'Oke',
                'confirmButtonColor' => '#155eef',
            ]);
    }
}
