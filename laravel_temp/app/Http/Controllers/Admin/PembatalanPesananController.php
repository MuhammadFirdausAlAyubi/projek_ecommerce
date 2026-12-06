<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Midtrans\Config;
use Midtrans\Transaction;

class PembatalanPesananController extends Controller
{
    private function initMidtrans(): void
    {
        $serverKey = config('midtrans.server_key');

        if (empty($serverKey)) {
            throw ValidationException::withMessages([
                'pembayaran' => 'Midtrans Server Key belum dikonfigurasi.',
            ]);
        }

        Config::$serverKey = $serverKey;
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    /**
     * Daftar permohonan pembatalan.
     */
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
            'ditolak',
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

    /**
     * Detail permohonan.
     */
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

        $pembayaran = Pembayaran::where(
            'id_pesanan',
            $pesanan->id_pesanan
        )->first();

        return view('admin.pembatalan.show', compact(
            'permohonan',
            'pesanan',
            'pembayaran'
        ));
    }

    /**
     * Menyetujui pembatalan pesanan.
     */
    public function setujui(string $id)
    {
        $pesanRefund = 'Tidak diperlukan pengembalian dana.';

        try {
            DB::transaction(function () use ($id, &$pesanRefund) {

                $permohonan = DB::table('permohonan_pembatalan')
                    ->where('id_pembatalan', $id)
                    ->lockForUpdate()
                    ->first();

                if (!$permohonan) {
                    abort(404);
                }

                if ($permohonan->status_pembatalan !== 'menunggu') {
                    throw ValidationException::withMessages([
                        'status' => 'Permohonan ini sudah pernah diproses.',
                    ]);
                }

                $pesanan = Pesanan::where(
                    'id_pesanan',
                    $permohonan->id_pesanan
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!in_array($pesanan->status_pesanan, [
                    'menunggu_pembayaran',
                    'dibayar',
                    'diproses',
                ], true)) {
                    throw ValidationException::withMessages([
                        'status' => 'Status pesanan tidak dapat dibatalkan.',
                    ]);
                }

                $payment = Pembayaran::where(
                    'id_pesanan',
                    $pesanan->id_pesanan
                )
                    ->lockForUpdate()
                    ->first();

                $jenisRefund = 'tidak_ada';

                if ($payment) {

                    // Cegah refund ganda.
                    if (in_array($payment->refund_status, [
                        'pending',
                        'manual_pending',
                        'success',
                        'partial',
                    ], true)) {
                        throw ValidationException::withMessages([
                            'refund' => 'Refund sudah pernah diajukan atau sedang diproses.',
                        ]);
                    }

                    /*
                     * PEMBAYARAN MIDTRANS
                     */
                    if ($payment->metode_pembayaran === 'midtrans') {

                        if (empty($payment->midtrans_order_id)) {
                            throw ValidationException::withMessages([
                                'pembayaran' => 'Midtrans Order ID tidak ditemukan.',
                            ]);
                        }

                        $statusMidtrans = null;
                        $statusApiBerhasil = false;

                        /*
                         * PERIKSA STATUS MIDTRANS
                         */
                        try {
                            $this->initMidtrans();

                            $statusMidtrans = Transaction::status(
                                $payment->midtrans_order_id
                            );

                            $statusApiBerhasil = true;

                        } catch (\Throwable $e) {

                            Log::error('Gagal mengambil status Midtrans.', [
                                'order_id' => $payment->midtrans_order_id,
                                'error' => $e->getMessage(),
                            ]);
                        }

                        /*
                         * AMBIL STATUS TRANSAKSI
                         *
                         * Jika API berhasil, gunakan status terbaru
                         * dari Midtrans.
                         *
                         * Jika API gagal, gunakan status lokal yang
                         * sebelumnya disimpan oleh webhook.
                         */
                        if ($statusApiBerhasil) {

                            $transactionStatus =
                                $statusMidtrans->transaction_status ?? null;

                            $fraudStatus =
                                $statusMidtrans->fraud_status ?? null;

                            $paymentType =
                                $statusMidtrans->payment_type ?? null;

                        } else {

                            $transactionStatus =
                                $payment->transaction_status;

                            $fraudStatus =
                                $payment->fraud_status;

                            $paymentType = null;
                        }

                        $transaksiBerhasil =
                            $transactionStatus === 'settlement' ||
                            (
                                $transactionStatus === 'capture' &&
                                $fraudStatus === 'accept'
                            );

                        /*
                         * TRANSAKSI SUDAH DIBAYAR
                         */
                        if ($transaksiBerhasil) {

                            /*
                             * API BERHASIL:
                             * Tentukan refund otomatis atau manual
                             * berdasarkan payment_type dari Midtrans.
                             */
                            if ($statusApiBerhasil) {

                                $metodeOtomatis = config(
                                    'midtrans.refund_auto_payment_types',
                                    []
                                );

                                if (in_array(
                                    $paymentType,
                                    $metodeOtomatis,
                                    true
                                )) {

                                    /*
                                     * REFUND OTOMATIS
                                     */
                                    $refundKey = 'cancel-' . $id;

                                    try {

                                        $response = Transaction::refund(
                                            $payment->midtrans_order_id,
                                            [
                                                'refund_key' => $refundKey,
                                                'amount' => (int) round(
                                                    (float) $payment->nominal
                                                ),
                                                'reason' => 'Pembatalan pesanan ELECTROMART',
                                            ]
                                        );

                                        // Diterima Midtrans, belum berarti
                                        // dana sudah benar-benar kembali.
                                        $payment->refund_status = 'pending';
                                        $payment->refund_amount = $payment->nominal;

                                        if (!empty($response->refund_id)) {
                                            $payment->refund_id = $response->refund_id;
                                        }

                                        $jenisRefund = 'otomatis';

                                        $pesanRefund =
                                            'Permintaan refund otomatis diterima Midtrans dan menunggu konfirmasi.';

                                        Log::info('Refund otomatis dikirim.', [
                                            'order_id' => $payment->midtrans_order_id,
                                            'payment_type' => $paymentType,
                                            'refund_key' => $refundKey,
                                            'response' => json_encode($response),
                                        ]);

                                    } catch (\Throwable $e) {

                                        Log::error('Refund otomatis gagal.', [
                                            'order_id' => $payment->midtrans_order_id,
                                            'payment_type' => $paymentType,
                                            'refund_key' => $refundKey,
                                            'error' => $e->getMessage(),
                                        ]);

                                        throw ValidationException::withMessages([
                                            'refund' => 'Midtrans gagal menerima refund. Pesanan belum dibatalkan.',
                                        ]);
                                    }

                                } else {

                                    /*
                                     * REFUND MANUAL
                                     *
                                     * Contoh: BCA VA, Mandiri VA,
                                     * BNI VA, BRI VA, Permata VA,
                                     * atau metode yang tidak mendukung
                                     * Refund API.
                                     */
                                    $payment->refund_status = 'manual_pending';
                                    $payment->refund_amount = $payment->nominal;

                                    $jenisRefund = 'manual';

                                    $pesanRefund =
                                        'Metode pembayaran tidak mendukung refund otomatis. Silakan kembalikan dana secara manual kepada pelanggan.';

                                    Log::info('Pembayaran masuk refund manual.', [
                                        'order_id' => $payment->midtrans_order_id,
                                        'payment_type' => $paymentType,
                                    ]);
                                }

                            } else {

                                /*
                                 * API MIDTRANS GAGAL, TETAPI WEBHOOK
                                 * SUDAH MENYIMPAN STATUS PEMBAYARAN BERHASIL.
                                 *
                                 * Demi keamanan, jangan jalankan refund
                                 * otomatis tanpa mengetahui payment_type.
                                 * Masukkan ke refund manual.
                                 */
                                $payment->refund_status = 'manual_pending';
                                $payment->refund_amount = $payment->nominal;

                                $jenisRefund = 'manual';

                                $pesanRefund =
                                    'Status pembayaran berhasil berdasarkan data lokal. Refund masuk proses manual karena status Midtrans tidak dapat diakses.';

                                Log::warning('Refund manual karena API Midtrans tidak dapat diakses.', [
                                    'order_id' => $payment->midtrans_order_id,
                                    'transaction_status' => $transactionStatus,
                                    'fraud_status' => $fraudStatus,
                                ]);
                            }

                            $payment->transaction_status = $transactionStatus;
                            $payment->fraud_status = $fraudStatus;
                            $payment->save();
                        }

                        /*
                         * TRANSAKSI PENDING
                         */
                        elseif ($transactionStatus === 'pending') {

                            if (!$statusApiBerhasil) {
                                throw ValidationException::withMessages([
                                    'pembayaran' => 'Transaksi masih pending berdasarkan data lokal dan status Midtrans tidak dapat diverifikasi. Pembatalan belum diproses.',
                                ]);
                            }

                            try {

                                Transaction::cancel(
                                    $payment->midtrans_order_id
                                );

                                $payment->transaction_status = 'cancel';
                                $payment->save();

                                $pesanRefund =
                                    'Transaksi pending berhasil dibatalkan di Midtrans. Tidak diperlukan refund.';

                            } catch (\Throwable $e) {

                                Log::error('Gagal membatalkan transaksi pending.', [
                                    'order_id' => $payment->midtrans_order_id,
                                    'error' => $e->getMessage(),
                                ]);

                                throw ValidationException::withMessages([
                                    'pembayaran' => 'Midtrans gagal membatalkan transaksi pending. Pembatalan belum diproses.',
                                ]);
                            }
                        }

                        /*
                         * TRANSAKSI GAGAL / EXPIRE / CANCEL
                         */
                        elseif (in_array($transactionStatus, [
                            'deny',
                            'cancel',
                            'expire',
                            'failure',
                        ], true)) {

                            $payment->transaction_status = $transactionStatus;
                            $payment->save();

                            $pesanRefund =
                                'Transaksi belum berhasil dibayar. Tidak diperlukan refund.';
                        }

                        else {

                            throw ValidationException::withMessages([
                                'pembayaran' => 'Status transaksi Midtrans belum dapat dipastikan. Pembatalan belum diproses.',
                            ]);
                        }
                    }

                    /*
                     * PEMBAYARAN NON-MIDTRANS
                     */
                    elseif ($payment->status_pembayaran === 'berhasil') {

                        $payment->refund_status = 'manual_pending';
                        $payment->refund_amount = $payment->nominal;
                        $payment->save();

                        $jenisRefund = 'manual';

                        $pesanRefund =
                            'Silakan kembalikan dana secara manual kepada pelanggan, lalu konfirmasi refund.';
                    }
                }

                /*
                 * PENGEMBALIAN STOK
                 */
                if ((int) $pesanan->stok_dikembalikan === 0) {

                    $details = $pesanan->detailPesanan()
                        ->lockForUpdate()
                        ->get();

                    foreach ($details as $detail) {

                        $jumlah = (int) $detail->jumlah;

                        if ($jumlah < 1) {
                            throw ValidationException::withMessages([
                                'stok' => 'Jumlah produk tidak valid.',
                            ]);
                        }

                        // Kembalikan stok utama.
                        $stok = DB::table('stok')
                            ->where('id_produk', $detail->id_produk)
                            ->lockForUpdate()
                            ->first();

                        if (!$stok) {
                            throw ValidationException::withMessages([
                                'stok' => 'Data stok produk tidak ditemukan.',
                            ]);
                        }

                        DB::table('stok')
                            ->where('id_produk', $detail->id_produk)
                            ->increment('jumlah_stok', $jumlah);

                        // Kembalikan stok varian jika ada.
                        if ($detail->id_varian !== null) {

                            $varian = DB::table('varian_produk')
                                ->where('id_varian', $detail->id_varian)
                                ->where('id_produk', $detail->id_produk)
                                ->lockForUpdate()
                                ->first();

                            if (!$varian) {
                                throw ValidationException::withMessages([
                                    'stok' => 'Data stok varian tidak ditemukan.',
                                ]);
                            }

                            DB::table('varian_produk')
                                ->where('id_varian', $detail->id_varian)
                                ->where('id_produk', $detail->id_produk)
                                ->increment('jumlah_stok', $jumlah);
                        }
                    }

                    $pesanan->stok_dikembalikan = 1;
                }

                /*
                 * SIMPAN STATUS PESANAN
                 */
                $pesanan->status_pesanan = 'dibatalkan';
                $pesanan->save();

                /*
                 * SIMPAN PERMOHONAN
                 */
                DB::table('permohonan_pembatalan')
                    ->where('id_pembatalan', $id)
                    ->update([
                        'status_pembatalan' => 'disetujui',
                        'id_admin' => Auth::user()->id_user,
                        'alasan_penolakan' => null,
                        'tanggal_diproses' => now(),
                        'updated_at' => now(),
                    ]);

                Log::info('Pembatalan berhasil diproses.', [
                    'id_pembatalan' => $id,
                    'id_pesanan' => $pesanan->id_pesanan,
                    'jenis_refund' => $jenisRefund,
                ]);

            }, 1);

        } catch (ValidationException $e) {
            throw $e;

        } catch (\Throwable $e) {

            Log::error('Kesalahan pembatalan pesanan.', [
                'id_pembatalan' => $id,
                'error' => $e->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'pembatalan' => 'Pembatalan gagal diproses. Periksa log Laravel dan status transaksi Midtrans.',
            ]);
        }

        return redirect()
            ->route('admin.pembatalan.show', $id)
            ->with('success', $pesanRefund);
    }

    /**
     * Konfirmasi refund manual.
     */
    public function konfirmasiRefund(Request $request, string $id)
    {
        $validated = $request->validate([
            'refund_id' => [
                'required',
                'string',
                'max:100',
            ],
        ]);

        DB::transaction(function () use ($id, $validated) {

            $permohonan = DB::table('permohonan_pembatalan')
                ->where('id_pembatalan', $id)
                ->lockForUpdate()
                ->first();

            if (!$permohonan) {
                abort(404);
            }

            if ($permohonan->status_pembatalan !== 'disetujui') {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan belum disetujui.',
                ]);
            }

            $pesanan = Pesanan::where(
                'id_pesanan',
                $permohonan->id_pesanan
            )
                ->lockForUpdate()
                ->firstOrFail();

            if ($pesanan->status_pesanan !== 'dibatalkan') {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan belum dibatalkan.',
                ]);
            }

            $payment = Pembayaran::where(
                'id_pesanan',
                $pesanan->id_pesanan
            )
                ->lockForUpdate()
                ->first();

            if (
                !$payment ||
                $payment->refund_status !== 'manual_pending'
            ) {
                throw ValidationException::withMessages([
                    'refund' => 'Tidak ada refund manual yang menunggu konfirmasi.',
                ]);
            }

            $payment->refund_status = 'success';
            $payment->refund_amount = $payment->nominal;
            $payment->refund_id = $validated['refund_id'];
            $payment->status_pembayaran = 'dikembalikan';
            $payment->save();
        });

        return redirect()
            ->route('admin.pembatalan.show', $id)
            ->with('success', 'Refund manual berhasil dikonfirmasi.');
    }

    /**
     * Menolak permohonan pembatalan.
     */
    public function tolak(Request $request, string $id)
    {
        $validated = $request->validate([
            'alasan_penolakan' => [
                'required',
                'string',
                'max:1000',
            ],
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
                    'status' => 'Permohonan sudah pernah diproses.',
                ]);
            }

            DB::table('permohonan_pembatalan')
                ->where('id_pembatalan', $id)
                ->update([
                    'status_pembatalan' => 'ditolak',
                    'id_admin' => Auth::user()->id_user,
                    'alasan_penolakan' => $validated['alasan_penolakan'],
                    'tanggal_diproses' => now(),
                    'updated_at' => now(),
                ]);
        });

        return redirect()
            ->route('admin.pembatalan.show', $id)
            ->with('success', 'Permohonan pembatalan berhasil ditolak.');
    }
}
