<?php

namespace App\Http\Controllers;

use App\Models\Alamat;
use App\Models\Bank;
use App\Models\DetailPesanan;
use App\Models\DetailKeranjang;
use App\Models\Ekspedisi;
use App\Models\Keranjang;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class CheckoutController extends Controller
{
    /**
     * Menampilkan halaman checkout.
     */
    public function index()
    {
        $user = Auth::user();

        // Periksa apakah checkout berasal dari tombol Beli Sekarang.
        $beliLangsung = session('beli_langsung');

        if ($beliLangsung) {
            $produk = Produk::where(
                'id_produk',
                $beliLangsung['id_produk']
            )
                ->where('status_produk', 'aktif')
                ->first();

            if (!$produk || (int) $beliLangsung['jumlah'] < 1) {
                session()->forget('beli_langsung');

                return redirect()
                    ->route('keranjang.index')
                    ->with('error', 'Produk yang dipilih tidak tersedia.');
            }

            $varian = null;

            if ($beliLangsung['id_varian'] !== null) {
                $varian = DB::table('varian_produk')
                    ->where('id_varian', $beliLangsung['id_varian'])
                    ->where('id_produk', $produk->id_produk)
                    ->where('status_varian', 1)
                    ->first();

                if (!$varian || $varian->harga === null) {
                    session()->forget('beli_langsung');

                    return redirect()
                        ->route('keranjang.index')
                        ->with('error', 'Varian produk sudah tidak tersedia.');
                }
            }

            // Buat detail keranjang sementara tanpa menyimpan ke database.
            $detail = new DetailKeranjang();
            $detail->id_produk = $produk->id_produk;
            $detail->id_varian = $beliLangsung['id_varian'];
            $detail->jumlah = (int) $beliLangsung['jumlah'];

            $detail->setRelation('produk', $produk);
            $detail->setRelation('varian', $varian);

            // Buat keranjang sementara untuk kebutuhan tampilan Blade.
            $keranjang = new Keranjang();
            $keranjang->setRelation(
                'detailKeranjang',
                collect([$detail])
            );

        } else {
            // Checkout biasa dari keranjang.
            $keranjang = Keranjang::with([
                'detailKeranjang.produk',
                'detailKeranjang.varian',
            ])
                ->where('id_user', $user->id_user)
                ->where('status_keranjang', 'aktif')
                ->first();

            if (!$keranjang || $keranjang->detailKeranjang->isEmpty()) {
                return redirect()
                    ->route('keranjang.index')
                    ->with('error', 'Keranjang kamu masih kosong.');
            }
        }

        $alamat = Alamat::where('id_user', $user->id_user)
            ->orderByDesc('is_utama')
            ->orderByDesc('id_alamat')
            ->get();

        if ($alamat->isEmpty()) {
            return redirect()
                ->route('account.profile')
                ->with('error', 'Tambahkan alamat pengiriman terlebih dahulu.');
        }

        $bank = Bank::where('status_bank', 'aktif')
            ->orderBy('nama_bank')
            ->get();

        $ekspedisi = Ekspedisi::where('status_ekspedisi', 'aktif')
            ->orderBy('nama_ekspedisi')
            ->get();

        $total = $keranjang->detailKeranjang->sum(function ($detail) {
            $harga = $detail->id_varian !== null
                ? ($detail->varian->harga ?? 0)
                : ($detail->produk->harga_jual ?? 0);

            return (int) round((float) $harga) * (int) $detail->jumlah;
        });

        return view('customer.checkout', compact(
            'keranjang',
            'alamat',
            'bank',
            'ekspedisi',
            'total'
        ));
    }

    /**
     * Memproses checkout COD atau Midtrans.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_alamat' => [
                'required',
                'integer',
                'exists:alamat,id_alamat',
            ],
            'id_ekspedisi' => [
                'required',
                'integer',
                'exists:ekspedisi,id_ekspedisi',
            ],
            'metode_pembayaran' => [
                'required',
                'in:midtrans,cod',
            ],
        ], [
            'id_alamat.required' => 'Pilih alamat pengiriman terlebih dahulu.',
            'id_ekspedisi.required' => 'Pilih ekspedisi pengiriman.',
            'metode_pembayaran.required' => 'Pilih metode pembayaran.',
            'metode_pembayaran.in' => 'Metode pembayaran tidak valid.',
        ]);

        $user = Auth::user();
        $metode = $validated['metode_pembayaran'];

        // Ambil data Beli Sekarang jika tersedia.
        $beliLangsung = session('beli_langsung');

        // Pastikan alamat benar-benar milik pelanggan yang login.
        $alamat = Alamat::where('id_alamat', $validated['id_alamat'])
            ->where('id_user', $user->id_user)
            ->firstOrFail();

        // Pastikan ekspedisi masih aktif.
        $ekspedisi = Ekspedisi::where(
            'id_ekspedisi',
            $validated['id_ekspedisi']
        )
            ->where('status_ekspedisi', 'aktif')
            ->first();

        if (!$ekspedisi) {
            throw ValidationException::withMessages([
                'id_ekspedisi' => 'Ekspedisi tidak tersedia. Silakan pilih ekspedisi lain.',
            ]);
        }

        $ongkir = (int) round((float) $ekspedisi->ongkir);

        // Simpan snapshot alamat.
        $alamatSnapshot = implode(', ', array_filter([
            $alamat->nama_penerima,
            $alamat->no_telp_penerima,
            $alamat->alamat_lengkap,
            $alamat->kecamatan,
            $alamat->kota,
            $alamat->provinsi,
            $alamat->kode_pos,
        ]));

        /*
         * Buat pesanan, detail, pembayaran, pengiriman,
         * dan kurangi stok dalam satu transaksi database.
         */
        $idPesanan = DB::transaction(function () use (
            $user,
            $alamat,
            $alamatSnapshot,
            $ekspedisi,
            $ongkir,
            $metode,
            $beliLangsung
        ) {
            // Kunci baris user agar checkout bersamaan tidak mendapat nomor sama.
            DB::table('user')
                ->where('id_user', $user->id_user)
                ->lockForUpdate()
                ->first();

            // Ambil nomor pesanan berikutnya khusus untuk user ini.
            $nomorPesanan = (int) Pesanan::where('id_user', $user->id_user)
                ->max('nomor_pesanan') + 1;

            if ($beliLangsung) {
                // Ambil hanya produk yang dipilih melalui Beli Sekarang.
                $produk = Produk::where(
                    'id_produk',
                    $beliLangsung['id_produk']
                )
                    ->where('status_produk', 'aktif')
                    ->lockForUpdate()
                    ->first();

                if (!$produk) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Produk yang dipilih sudah tidak tersedia.',
                    ]);
                }

                if ((int) $beliLangsung['jumlah'] < 1) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Jumlah pembelian produk tidak valid.',
                    ]);
                }

                $varian = null;

                if ($beliLangsung['id_varian'] !== null) {
                    $varian = DB::table('varian_produk')
                        ->where('id_varian', $beliLangsung['id_varian'])
                        ->where('id_produk', $produk->id_produk)
                        ->where('status_varian', 1)
                        ->lockForUpdate()
                        ->first();

                    if (!$varian || $varian->harga === null) {
                        throw ValidationException::withMessages([
                            'keranjang' => 'Varian produk sudah tidak tersedia.',
                        ]);
                    }
                }

                // Detail sementara, tidak disimpan ke tabel keranjang.
                $detail = new DetailKeranjang();
                $detail->id_produk = $produk->id_produk;
                $detail->id_varian = $beliLangsung['id_varian'];
                $detail->jumlah = (int) $beliLangsung['jumlah'];

                $detail->setRelation('produk', $produk);
                $detail->setRelation('varian', $varian);

                $items = collect([$detail]);
                $keranjang = null;

            } else {
                // Checkout biasa tetap menggunakan seluruh isi keranjang.
                $keranjang = Keranjang::where('id_user', $user->id_user)
                    ->where('status_keranjang', 'aktif')
                    ->lockForUpdate()
                    ->first();

                if (!$keranjang) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Keranjang aktif tidak ditemukan.',
                    ]);
                }

                $items = $keranjang->detailKeranjang()
                    ->with(['produk', 'varian'])
                    ->lockForUpdate()
                    ->get();

                if ($items->isEmpty()) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Keranjang kamu masih kosong.',
                    ]);
                }
            }

            $subtotalPesanan = 0;
            $rincian = [];

            // Validasi produk, harga, dan stok.
            foreach ($items as $item) {
                $produk = $item->produk;
                $jumlahBeli = (int) $item->jumlah;
                $idVarian = $item->id_varian;

                if (!$produk || $produk->status_produk !== 'aktif') {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Ada produk yang sudah tidak tersedia.',
                    ]);
                }

                if ($jumlahBeli < 1) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Jumlah pembelian produk tidak valid.',
                    ]);
                }

                // Kunci stok utama produk.
                $stok = DB::table('stok')
                    ->where('id_produk', $produk->id_produk)
                    ->lockForUpdate()
                    ->first();

                if (!$stok) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Data stok produk ' . $produk->nama_produk . ' tidak ditemukan.',
                    ]);
                }

                // Periksa apakah produk memiliki varian.
                $memilikiVarian = DB::table('varian_produk')
                    ->where('id_produk', $produk->id_produk)
                    ->exists();

                /*
                 * Aturan stok:
                 * stok utama = total seluruh stok varian.
                 */
                if ($memilikiVarian) {
                    $totalStokVarian = (int) DB::table('varian_produk')
                        ->where('id_produk', $produk->id_produk)
                        ->sum('jumlah_stok');

                    if ((int) $stok->jumlah_stok !== $totalStokVarian) {
                        throw ValidationException::withMessages([
                            'keranjang' => 'Stok utama dan total stok varian produk '
                                . $produk->nama_produk
                                . ' tidak sesuai. Silakan hubungi admin.',
                        ]);
                    }

                    if ($idVarian === null) {
                        throw ValidationException::withMessages([
                            'keranjang' => 'Pilih varian untuk produk '
                                . $produk->nama_produk . '.',
                        ]);
                    }
                } elseif ($idVarian !== null) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Varian produk ' . $produk->nama_produk
                            . ' tidak valid.',
                    ]);
                }

                if ((int) $stok->jumlah_stok < $jumlahBeli) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Stok utama ' . $produk->nama_produk
                            . ' tidak mencukupi.',
                    ]);
                }

                // Tentukan harga berdasarkan varian atau produk.
                if ($idVarian !== null) {
                    $varian = DB::table('varian_produk')
                        ->where('id_varian', $idVarian)
                        ->where('id_produk', $produk->id_produk)
                        ->where('status_varian', 1)
                        ->lockForUpdate()
                        ->first();

                    if (!$varian) {
                        throw ValidationException::withMessages([
                            'keranjang' => 'Varian produk '
                                . $produk->nama_produk
                                . ' sudah tidak tersedia.',
                        ]);
                    }

                    if ($varian->harga === null) {
                        throw ValidationException::withMessages([
                            'keranjang' => 'Harga varian '
                                . $varian->nama_varian
                                . ' belum diatur.',
                        ]);
                    }

                    if ((int) $varian->jumlah_stok < $jumlahBeli) {
                        throw ValidationException::withMessages([
                            'keranjang' => 'Stok varian '
                                . $varian->nama_varian
                                . ' tidak mencukupi.',
                        ]);
                    }

                    $harga = (float) $varian->harga;
                } else {
                    $harga = (float) $produk->harga_jual;
                }

                $harga = (int) round($harga);
                $subtotal = $harga * $jumlahBeli;

                $rincian[] = [
                    'id_produk' => $produk->id_produk,
                    'id_varian' => $idVarian,
                    'jumlah' => $jumlahBeli,
                    'harga_satuan' => $harga,
                    'subtotal' => $subtotal,
                ];

                $subtotalPesanan += $subtotal;
            }

            $totalAkhir = (int) ($subtotalPesanan + $ongkir);

            // Buat pesanan.
            $pesanan = new Pesanan();
            $pesanan->id_user = $user->id_user;
            $pesanan->nomor_pesanan = $nomorPesanan;
            $pesanan->id_alamat = $alamat->id_alamat;
            $pesanan->alamat_pengiriman_snapshot = $alamatSnapshot;
            $pesanan->tanggal_pesanan = now();
            $pesanan->total_harga = $totalAkhir;
            $pesanan->ongkir = $ongkir;

            // COD langsung masuk proses pesanan.
            $pesanan->status_pesanan = $metode === 'cod'
                ? 'diproses'
                : 'menunggu_pembayaran';

            $pesanan->save();

            // Simpan detail pesanan.
            foreach ($rincian as $detail) {
                DetailPesanan::create([
                    'id_pesanan' => $pesanan->id_pesanan,
                    'id_produk' => $detail['id_produk'],
                    'id_varian' => $detail['id_varian'],
                    'jumlah' => $detail['jumlah'],
                    'harga_satuan' => $detail['harga_satuan'],
                    'subtotal' => $detail['subtotal'],
                ]);
            }

            /*
             * Kurangi stok utama dan stok varian.
             * Stok utama merupakan total stok seluruh varian.
             */
            foreach ($rincian as $detail) {
                $jumlahBeli = (int) $detail['jumlah'];

                $stokBerhasilDikurangi = DB::table('stok')
                    ->where('id_produk', $detail['id_produk'])
                    ->where('jumlah_stok', '>=', $jumlahBeli)
                    ->decrement(
                        'jumlah_stok',
                        $jumlahBeli,
                        ['update_at' => now()]
                    );

                if ($stokBerhasilDikurangi !== 1) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Stok produk berubah atau tidak mencukupi.',
                    ]);
                }

                if ($detail['id_varian'] !== null) {
                    $stokVarianBerhasilDikurangi = DB::table('varian_produk')
                        ->where('id_varian', $detail['id_varian'])
                        ->where('id_produk', $detail['id_produk'])
                        ->where('status_varian', 1)
                        ->where('jumlah_stok', '>=', $jumlahBeli)
                        ->decrement('jumlah_stok', $jumlahBeli);

                    if ($stokVarianBerhasilDikurangi !== 1) {
                        throw ValidationException::withMessages([
                            'keranjang' => 'Stok varian berubah atau tidak mencukupi.',
                        ]);
                    }
                }
            }

            // Simpan pembayaran sesuai metode yang dipilih.
            Pembayaran::create([
                'id_pesanan' => $pesanan->id_pesanan,
                'id_bank' => null,
                'metode_pembayaran' => $metode,
                'tanggal_pembayaran' => null,
                'nominal' => $totalAkhir,
                'status_pembayaran' => 'menunggu',
            ]);

            // Simpan data pengiriman.
            DB::table('pengiriman')->insert([
                'id_pesanan' => $pesanan->id_pesanan,
                'id_ekspedisi' => $ekspedisi->id_ekspedisi,
                'no_resi' => null,
                'tanggal_pengiriman' => null,
                'tanggal_diterima' => null,
                'status_pengiriman' => 'menunggu',
            ]);

            // Hanya checkout biasa yang mengubah status keranjang.
            if (!$beliLangsung && $keranjang) {
                $keranjang->update([
                    'status_keranjang' => 'checkout',
                ]);
            }

            return $pesanan->id_pesanan;
        });

        // Hapus session Beli Sekarang setelah pesanan berhasil dibuat.
        if ($beliLangsung) {
            session()->forget('beli_langsung');
        }

        /*
         * COD selesai sampai di sini.
         * Tidak memanggil Midtrans dan tidak membuat Snap Token.
         */
        if ($metode === 'cod') {
            return response()->json([
                'success' => true,
                'metode_pembayaran' => 'cod',
                'id_pesanan' => $idPesanan,
                'redirect_url' => route('pesanan-saya.show', $idPesanan),
                'message' => 'Pesanan COD berhasil dibuat.',
            ]);
        }

        /*
         * Untuk Midtrans, buat Snap Token.
         * Frontend menggunakan token untuk membuka popup Snap.
         */
        try {
            if (!config('midtrans.server_key')) {
                throw new \RuntimeException(
                    'MIDTRANS_SERVER_KEY belum diatur.'
                );
            }

            if (!config('midtrans.client_key')) {
                throw new \RuntimeException(
                    'MIDTRANS_CLIENT_KEY belum diatur.'
                );
            }

            Config::$serverKey = config('midtrans.server_key');
            Config::$isProduction = (bool) config('midtrans.is_production');
            Config::$isSanitized = true;
            Config::$is3ds = true;

            $pembayaran = Pembayaran::where(
                'id_pesanan',
                $idPesanan
            )->firstOrFail();

            $orderId = 'EM-' . $idPesanan . '-'
                . Str::upper(Str::random(8));

            $nominal = (int) round((float) $pembayaran->nominal);

            if ($nominal <= 0) {
                throw new \RuntimeException(
                    'Nominal pembayaran tidak valid.'
                );
            }

            // Parameter transaksi Midtrans.
            $params = [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $nominal,
                ],
                'callbacks' => [
                    'finish' => route('pesanan-saya.show', $idPesanan),
                ],
            ];

            $snap = Snap::createTransaction($params);

            if (empty($snap->token) || empty($snap->redirect_url)) {
                throw new \RuntimeException(
                    'Midtrans tidak mengembalikan Snap Token atau URL pembayaran.'
                );
            }

            // Simpan transaksi utama dan riwayat Midtrans.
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

                DB::table('pembayaran')
                    ->where('id_pembayaran', $pembayaran->id_pembayaran)
                    ->update([
                        'midtrans_order_id' => $orderId,
                        'snap_token' => $snap->token,
                        'snap_redirect_url' => $snap->redirect_url,
                        'transaction_status' => 'pending',
                        'fraud_status' => null,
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
                'id_pesanan' => $idPesanan,
                'snap_token' => $snap->token,
                'client_key' => config('midtrans.client_key'),
                'is_production' => (bool) config('midtrans.is_production'),
                'redirect_url' => route('pesanan-saya.show', $idPesanan),
                'message' => 'Transaksi Midtrans berhasil dibuat.',
            ]);

        } catch (\Throwable $e) {
            Log::error('Gagal membuat transaksi Midtrans.', [
                'id_pesanan' => $idPesanan,
                'pesan' => $e->getMessage(),
            ]);

            Pembayaran::where('id_pesanan', $idPesanan)
                ->where('status_pembayaran', 'menunggu')
                ->update([
                    'status_pembayaran' => 'gagal',
                    'transaction_status' => 'failure',
                ]);

            return response()->json([
                'success' => false,
                'id_pesanan' => $idPesanan,
                'message' => 'Pesanan sudah dibuat, tetapi pembayaran Midtrans gagal disiapkan. Silakan coba bayar lagi dari detail pesanan.',
                'redirect_url' => route('pesanan-saya.show', $idPesanan),
            ], 500);
        }
    }
}
