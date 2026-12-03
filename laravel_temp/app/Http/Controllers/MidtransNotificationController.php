<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MidtransNotificationController extends Controller
{
    /**
     * Menerima notifikasi pembayaran dari Midtrans.
     */
    public function handle(Request $request)
    {
        try {
            // Ambil data notifikasi Midtrans
            $orderId = $request->input('order_id');
            $statusCode = $request->input('status_code');
            $grossAmount = $request->input('gross_amount');
            $signatureKey = $request->input('signature_key');

            $transactionStatus = $request->input('transaction_status');
            $fraudStatus = $request->input('fraud_status');
            $refundStatus = $request->input('refund_status');
            $refundAmount = $request->input('refund_amount');
            $refundId = $request->input('refund_id');

            // Validasi data wajib
            if (
                !$orderId ||
                !$statusCode ||
                !$grossAmount ||
                !$signatureKey ||
                !$transactionStatus
            ) {
                return response()->json([
                    'message' => 'Data notifikasi tidak lengkap.',
                ], 400);
            }

            // Ambil Server Key
            $serverKey = config('midtrans.server_key');

            if (!$serverKey) {
                Log::error(
                    'Midtrans Server Key belum dikonfigurasi.'
                );

                return response()->json([
                    'message' => 'Konfigurasi pembayaran bermasalah.',
                ], 500);
            }

            // Verifikasi signature Midtrans
            $expectedSignature = hash(
                'sha512',
                $orderId . $statusCode . $grossAmount . $serverKey
            );

            if (!hash_equals($expectedSignature, $signatureKey)) {
                Log::warning('Signature Midtrans tidak valid.', [
                    'order_id' => $orderId,
                ]);

                return response()->json([
                    'message' => 'Signature tidak valid.',
                ], 403);
            }

            /*
             * Cari transaksi melalui tabel riwayat terlebih dahulu.
             */
            $riwayat = DB::table('midtrans_transaksi')
                ->where('order_id', $orderId)
                ->first();

            if ($riwayat) {
                $pembayaranAwal = Pembayaran::where(
                    'id_pembayaran',
                    $riwayat->id_pembayaran
                )->first();
            } else {
                // Fallback transaksi lama yang belum tercatat di riwayat
                $pembayaranAwal = Pembayaran::where(
                    'midtrans_order_id',
                    $orderId
                )->first();
            }

            if (!$pembayaranAwal) {
                Log::warning(
                    'Pembayaran Midtrans tidak ditemukan.',
                    [
                        'order_id' => $orderId,
                    ]
                );

                return response()->json([
                    'message' => 'Data pembayaran tidak ditemukan.',
                ], 404);
            }

            // Cocokkan nominal transaksi
            if (
                !is_numeric($grossAmount) ||
                round((float) $grossAmount, 2) !==
                round((float) $pembayaranAwal->nominal, 2)
            ) {
                Log::warning(
                    'Nominal pembayaran Midtrans tidak cocok.',
                    [
                        'order_id' => $orderId,
                        'gross_amount' => $grossAmount,
                        'nominal_database' => $pembayaranAwal->nominal,
                    ]
                );

                return response()->json([
                    'message' => 'Nominal pembayaran tidak cocok.',
                ], 403);
            }

            DB::transaction(function () use (
                $orderId,
                $pembayaranAwal,
                $transactionStatus,
                $fraudStatus,
                $refundStatus,
                $refundAmount,
                $refundId
            ) {

                // Kunci data pembayaran
                $payment = Pembayaran::where(
                    'id_pembayaran',
                    $pembayaranAwal->id_pembayaran
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                // Pastikan nominal masih sesuai
                if (
                    round((float) $payment->nominal, 2) !==
                    round((float) $pembayaranAwal->nominal, 2)
                ) {
                    throw new \RuntimeException(
                        'Nominal pembayaran berubah saat pemrosesan.'
                    );
                }

                // Perbarui riwayat transaksi
                DB::table('midtrans_transaksi')
                    ->where('order_id', $orderId)
                    ->update([
                        'transaction_status' => $transactionStatus,
                        'updated_at' => now(),
                    ]);

                // Periksa apakah transaksi merupakan percobaan terbaru
                $isCurrentAttempt =
                    $payment->midtrans_order_id === $orderId;

                // Periksa transaksi berhasil
                $isSuccessful =
                    $transactionStatus === 'settlement' ||
                    (
                        $transactionStatus === 'capture' &&
                        $fraudStatus === 'accept'
                    );

                /*
                 * TRANSAKSI BERHASIL
                 */
                if ($isSuccessful) {

                    $payment->status_pembayaran = 'berhasil';
                    $payment->transaction_status = $transactionStatus;
                    $payment->fraud_status = $fraudStatus;

                    if (!$payment->tanggal_pembayaran) {
                        $payment->tanggal_pembayaran = now();
                    }

                    // Kunci data pesanan
                    $pesanan = Pesanan::where(
                        'id_pesanan',
                        $payment->id_pesanan
                    )
                        ->lockForUpdate()
                        ->first();

                    if ($pesanan) {

                        /*
                         * Jika pesanan sudah dibatalkan atau stok
                         * sudah dikembalikan, jangan aktifkan kembali.
                         */
                        if (
                            $pesanan->status_pesanan === 'dibatalkan' ||
                            (int) $pesanan->stok_dikembalikan === 1
                        ) {
                            Log::critical(
                                'Pembayaran berhasil masuk untuk pesanan yang sudah dibatalkan atau stoknya dikembalikan.',
                                [
                                    'order_id' => $orderId,
                                    'id_pesanan' => $pesanan->id_pesanan,
                                ]
                            );

                        } elseif (
                            $pesanan->status_pesanan === 'menunggu_pembayaran'
                        ) {
                            $pesanan->status_pesanan = 'dibayar';
                            $pesanan->save();
                        }
                    }
                }

                /*
                 * TRANSAKSI BELUM BERHASIL
                 * Hanya transaksi terbaru yang boleh mengubah
                 * status pembayaran utama.
                 */
                elseif ($isCurrentAttempt) {

                    $payment->transaction_status = $transactionStatus;
                    $payment->fraud_status = $fraudStatus;

                    // Simpan informasi refund jika tersedia
                    if ($refundStatus !== null) {
                        $payment->refund_status = $refundStatus;
                    }

                    if (
                        $refundAmount !== null &&
                        is_numeric($refundAmount)
                    ) {
                        $payment->refund_amount = $refundAmount;
                    }

                    if ($refundId !== null) {
                        $payment->refund_id = $refundId;
                    }

                    // Pembayaran dikembalikan
                    if (in_array($transactionStatus, [
                        'refund',
                        'partial_refund',
                    ], true)) {

                        $payment->status_pembayaran = 'dikembalikan';
                    }

                    // Pembayaran masih menunggu
                    elseif ($transactionStatus === 'pending') {

                        if ($payment->status_pembayaran !== 'berhasil') {
                            $payment->status_pembayaran = 'menunggu';
                        }
                    }

                    // Pembayaran ditolak, dibatalkan, atau kedaluwarsa
                    elseif (in_array($transactionStatus, [
                        'deny',
                        'cancel',
                        'expire',
                        'failure',
                    ], true)) {

                        if ($payment->status_pembayaran !== 'berhasil') {
                            $payment->status_pembayaran = 'gagal';
                        }

                        /*
                         * Pilihan A:
                         * Pesanan tetap menunggu pembayaran.
                         * Stok tidak dikembalikan.
                         * Pelanggan masih bisa mencoba bayar ulang.
                         */
                    }
                }

                // Simpan perubahan pembayaran
                $payment->save();
            });

            Log::info(
                'Notifikasi Midtrans berhasil diproses.',
                [
                    'order_id' => $orderId,
                    'transaction_status' => $transactionStatus,
                ]
            );

            return response()->json([
                'message' => 'Notifikasi berhasil diproses.',
            ], 200);

        } catch (\Throwable $e) {

            Log::error(
                'Gagal memproses notifikasi Midtrans.',
                [
                    'order_id' => $request->input('order_id'),
                    'error' => $e->getMessage(),
                ]
            );

            return response()->json([
                'message' => 'Terjadi kesalahan saat memproses pembayaran.',
            ], 500);
        }
    }
}
