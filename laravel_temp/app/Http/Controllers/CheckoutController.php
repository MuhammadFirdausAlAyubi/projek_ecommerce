<?php

namespace App\Http\Controllers;

use Midtrans\Config;
use Midtrans\Snap;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use App\Models\Alamat;
use App\Models\Bank;
use App\Models\DetailPesanan;
use App\Models\Ekspedisi;
use App\Models\Keranjang;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    /**
     * Menampilkan halaman checkout.
     */
    public function index()
    {
        $user = Auth::user();

        $keranjang = Keranjang::with([
            'detailKeranjang.produk',
            'detailKeranjang.varian',
        ])
            ->where('id_user', $user->id_user)
            ->where('status_keranjang', 'aktif')
            ->first();

        if (
            !$keranjang ||
            $keranjang->detailKeranjang->isEmpty()
        ) {
            return redirect()
                ->route('keranjang.index')
                ->with('error', 'Keranjang kamu masih kosong.');
        }

        $alamat = Alamat::where('id_user', $user->id_user)
            ->orderByDesc('is_utama')
            ->orderByDesc('id_alamat')
            ->get();

        if ($alamat->isEmpty()) {
            return redirect()
                ->route('account.profile')
                ->with(
                    'error',
                    'Tambahkan alamat pengiriman terlebih dahulu.'
                );
        }

        $bank = Bank::where('status_bank', 'aktif')
            ->orderBy('nama_bank')
            ->get();

        $ekspedisi = Ekspedisi::where(
            'status_ekspedisi',
            'aktif'
        )
            ->orderBy('nama_ekspedisi')
            ->get();

        // Hitung total produk di keranjang
        $total = $keranjang->detailKeranjang->sum(
            function ($detail) {
                if ($detail->id_varian !== null) {
                    $harga = $detail->varian->harga ?? 0;
                } else {
                    $harga = $detail->produk->harga_jual ?? 0;
                }

                $harga = (int) round((float) $harga);

                return $harga * (int) $detail->jumlah;
            }
        );

        return view('customer.checkout', compact(
            'keranjang',
            'alamat',
            'bank',
            'ekspedisi',
            'total'
        ));
    }

    /**
     * Memproses checkout dan menyimpan pesanan.
     */
    public function store(Request $request)
    {
        // 1. Validasi input checkout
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
                'in:midtrans',
            ],
        ], [
            'id_alamat.required' =>
                'Pilih alamat pengiriman terlebih dahulu.',

            'id_ekspedisi.required' =>
                'Pilih ekspedisi pengiriman.',

            'metode_pembayaran.required' =>
                'Pilih metode pembayaran.',

            'metode_pembayaran.in' =>
                'Metode pembayaran tidak valid.',
        ]);

        $user = Auth::user();

        // 2. Pastikan alamat milik pelanggan yang login
        $alamat = Alamat::where('id_alamat', $validated['id_alamat'])
            ->where('id_user', $user->id_user)
            ->firstOrFail();

        // 3. Pastikan ekspedisi masih aktif
        $ekspedisi = Ekspedisi::where(
            'id_ekspedisi',
            $validated['id_ekspedisi']
        )
            ->where('status_ekspedisi', 'aktif')
            ->first();

        if (!$ekspedisi) {
            throw ValidationException::withMessages([
                'id_ekspedisi' =>
                    'Ekspedisi tidak tersedia. Silakan pilih ekspedisi lain.',
            ]);
        }

        $ongkir = (int) round((float) $ekspedisi->ongkir);

        // Metode pembayaran menggunakan Midtrans
        $metode = 'midtrans';

        // 4. Simpan snapshot alamat pengiriman
        $alamatSnapshot = implode(', ', array_filter([
            $alamat->nama_penerima,
            $alamat->no_telp_penerima,
            $alamat->alamat_lengkap,
            $alamat->kecamatan,
            $alamat->kota,
            $alamat->provinsi,
            $alamat->kode_pos,
        ]));

        // 5. Simpan pesanan ke database
        $idPesanan = DB::transaction(function () use (
            $user,
            $alamat,
            $alamatSnapshot,
            $ekspedisi,
            $ongkir,
            $metode
        ) {

            // Ambil keranjang aktif dan kunci datanya
            $keranjang = Keranjang::where('id_user', $user->id_user)
                ->where('status_keranjang', 'aktif')
                ->lockForUpdate()
                ->first();

            if (!$keranjang) {
                throw ValidationException::withMessages([
                    'keranjang' =>
                        'Keranjang aktif tidak ditemukan.',
                ]);
            }

            // Ambil detail keranjang
            $items = $keranjang->detailKeranjang()
                ->with(['produk', 'varian'])
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'keranjang' =>
                        'Keranjang kamu masih kosong.',
                ]);
            }

            $subtotalPesanan = 0;
            $rincian = [];

            // Periksa produk, harga, dan stok
            foreach ($items as $item) {

                $produk = $item->produk;
                $jumlahBeli = (int) $item->jumlah;
                $idVarian = $item->id_varian;

                if (!$produk || $produk->status_produk !== 'aktif') {
                    throw ValidationException::withMessages([
                        'keranjang' =>
                            'Ada produk yang sudah tidak tersedia.',
                    ]);
                }

                if ($jumlahBeli < 1) {
                    throw ValidationException::withMessages([
                        'keranjang' =>
                            'Jumlah pembelian produk tidak valid.',
                    ]);
                }

                // Kunci stok utama produk
                $stok = DB::table('stok')
                    ->where('id_produk', $produk->id_produk)
                    ->lockForUpdate()
                    ->first();

                if (!$stok) {
                    throw ValidationException::withMessages([
                        'keranjang' =>
                            'Data stok produk ' . $produk->nama_produk
                            . ' tidak ditemukan.',
                    ]);
                }

                // Periksa apakah produk memiliki varian
                $memilikiVarian = DB::table('varian_produk')
                    ->where('id_produk', $produk->id_produk)
                    ->exists();

                /*
                 * Jika memiliki varian, stok utama harus sama
                 * dengan total seluruh stok varian.
                 */
                if ($memilikiVarian) {

                    $totalStokVarian = (int) DB::table('varian_produk')
                        ->where('id_produk', $produk->id_produk)
                        ->sum('jumlah_stok');

                    if ((int) $stok->jumlah_stok !== $totalStokVarian) {
                        throw ValidationException::withMessages([
                            'keranjang' =>
                                'Stok utama dan total stok varian produk '
                                . $produk->nama_produk
                                . ' tidak sesuai. Silakan hubungi admin.',
                        ]);
                    }

                    // Produk dengan varian wajib memilih varian
                    if ($idVarian === null) {
                        throw ValidationException::withMessages([
                            'keranjang' =>
                                'Pilih varian untuk produk '
                                . $produk->nama_produk . '.',
                        ]);
                    }
                }

                // Periksa stok utama
                if ((int) $stok->jumlah_stok < $jumlahBeli) {
                    throw ValidationException::withMessages([
                        'keranjang' =>
                            'Stok utama ' . $produk->nama_produk
                            . ' tidak mencukupi.',
                    ]);
                }

                // Jika produk menggunakan varian
                if ($idVarian !== null) {

                    $varian = DB::table('varian_produk')
                        ->where('id_varian', $idVarian)
                        ->where('id_produk', $produk->id_produk)
                        ->where('status_varian', 1)
                        ->lockForUpdate()
                        ->first();

                    if (!$varian) {
                        throw ValidationException::withMessages([
                            'keranjang' =>
                                'Varian produk ' . $produk->nama_produk
                                . ' sudah tidak tersedia.',
                        ]);
                    }

                    if ($varian->harga === null) {
                        throw ValidationException::withMessages([
                            'keranjang' =>
                                'Harga varian ' . $varian->nama_varian
                                . ' belum diatur.',
                        ]);
                    }

                    if ((int) $varian->jumlah_stok < $jumlahBeli) {
                        throw ValidationException::withMessages([
                            'keranjang' =>
                                'Stok varian ' . $varian->nama_varian
                                . ' tidak mencukupi.',
                        ]);
                    }

                    $harga = (float) $varian->harga;

                } else {
                    // Produk tanpa varian
                    $harga = (float) $produk->harga_jual;
                }

                // Bulatkan harga satuan menjadi rupiah bulat
                $harga = (int) round($harga);

                // Hitung subtotal
                $subtotal = $harga * $jumlahBeli;

                // Simpan rincian pesanan
                $rincian[] = [
                    'id_produk' => $produk->id_produk,
                    'id_varian' => $idVarian,
                    'jumlah' => $jumlahBeli,
                    'harga_satuan' => $harga,
                    'subtotal' => $subtotal,
                ];

                // Tambahkan subtotal ke total pesanan
                $subtotalPesanan += $subtotal;
            }

            // Hitung total produk + ongkir
            $totalAkhir = (int) ($subtotalPesanan + $ongkir);

            // Buat pesanan
            $pesanan = new Pesanan();
            $pesanan->id_user = $user->id_user;
            $pesanan->id_alamat = $alamat->id_alamat;
            $pesanan->alamat_pengiriman_snapshot = $alamatSnapshot;
            $pesanan->tanggal_pesanan = now();
            $pesanan->total_harga = $totalAkhir;
            $pesanan->ongkir = $ongkir;
            $pesanan->status_pesanan = 'menunggu_pembayaran';

            $pesanan->save();

            // Simpan detail produk pesanan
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
             * Semua proses berada dalam satu transaksi database.
             */
            foreach ($rincian as $detail) {

                $jumlahBeli = $detail['jumlah'];

                // Kurangi stok utama produk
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
                        'keranjang' =>
                            'Stok produk berubah atau tidak mencukupi.',
                    ]);
                }

                // Jika menggunakan varian, kurangi stok varian
                if ($detail['id_varian'] !== null) {

                    $stokVarianBerhasilDikurangi = DB::table('varian_produk')
                        ->where('id_varian', $detail['id_varian'])
                        ->where('id_produk', $detail['id_produk'])
                        ->where('status_varian', 1)
                        ->where('jumlah_stok', '>=', $jumlahBeli)
                        ->decrement('jumlah_stok', $jumlahBeli);

                    if ($stokVarianBerhasilDikurangi !== 1) {
                        throw ValidationException::withMessages([
                            'keranjang' =>
                                'Stok varian berubah atau tidak mencukupi.',
                        ]);
                    }
                }
            }

            // Simpan pembayaran dengan metode Midtrans
            Pembayaran::create([
                'id_pesanan' => $pesanan->id_pesanan,
                'id_bank' => null,
                'metode_pembayaran' => $metode,
                'tanggal_pembayaran' => null,
                'nominal' => $totalAkhir,
                'status_pembayaran' => 'menunggu',
            ]);

            // Simpan data pengiriman
            DB::table('pengiriman')->insert([
                'id_pesanan' => $pesanan->id_pesanan,
                'id_ekspedisi' => $ekspedisi->id_ekspedisi,
                'no_resi' => null,
                'tanggal_pengiriman' => null,
                'tanggal_diterima' => null,
                'status_pengiriman' => 'menunggu',
            ]);

            // Tandai keranjang sudah checkout
            $keranjang->update([
                'status_keranjang' => 'checkout',
            ]);

            return $pesanan->id_pesanan;
        });

        // 6. Setelah transaksi database selesai, buat pembayaran Midtrans
        try {

            if (!config('midtrans.server_key')) {
                throw new \RuntimeException(
                    'MIDTRANS_SERVER_KEY belum diatur.'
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

            $params = [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $nominal,
                ],
            ];

            // Minta Snap Token ke Midtrans
            $snap = Snap::createTransaction($params);

            // Simpan riwayat dan perbarui pembayaran utama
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

            // Arahkan pelanggan ke halaman pembayaran Midtrans
            return redirect()->away($snap->redirect_url);

        } catch (\Throwable $e) {

            Log::error('Gagal membuat transaksi Midtrans', [
                'id_pesanan' => $idPesanan,
                'pesan' => $e->getMessage(),
            ]);

            // Tandai pembayaran gagal agar dapat dicoba ulang
            Pembayaran::where('id_pesanan', $idPesanan)
                ->where('status_pembayaran', 'menunggu')
                ->update([
                    'status_pembayaran' => 'gagal',
                    'transaction_status' => 'failure',
                ]);

            return redirect()
                ->route('pesanan-saya.show', $idPesanan)
                ->with(
                    'error',
                    'Pesanan #' . $idPesanan
                    . ' sudah dibuat, tetapi pembayaran gagal dibuka. '
                    . 'Silakan gunakan tombol Coba Bayar Lagi pada detail pesanan.'
                );
        }
    }
}
