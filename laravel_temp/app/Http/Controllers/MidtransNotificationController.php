<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MidtransNotificationController extends Controller
{
    /**
     * Menerima notifikasi pembayaran dan refund dari Midtrans.
     */
    public function handle(Request $request)
    {
        try {
            $orderId = $request->input('order_id');
            $statusCode = $request->input('status_code');
            $grossAmount = $request->input('gross_amount');
            $signatureKey = $request->input('signature_key');

            $transactionStatus = $request->input('transaction_status');
            $fraudStatus = $request->input('fraud_status');

            $refundStatus = $request->input('refund_status');
            $refundAmount = $request->input('refund_amount');
            $refundId = $request->input('refund_id');

            // 1. Validasi data notifikasi.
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

            // 2. Validasi signature menggunakan Signature Secret Key.
            $signatureSecretKey = config('midtrans.signature_key');

            if (!$signatureSecretKey) {
                Log::error(
                    'Midtrans Signature Secret Key belum dikonfigurasi.'
                );

                return response()->json([
                    'message' => 'Konfigurasi Signature Secret Key bermasalah.',
                ], 500);
            }

            $expectedSignature = hash(
                'sha512',
                $orderId . $statusCode . $grossAmount . $signatureSecretKey
            );

            if (!hash_equals($expectedSignature, $signatureKey)) {
                Log::warning('Signature Midtrans tidak valid.', [
                    'order_id' => $orderId,
                ]);

                return response()->json([
                    'message' => 'Signature tidak valid.',
                ], 403);
            }

            // 3. Cari riwayat transaksi.
            $riwayat = DB::table('midtrans_transaksi')
                ->where('order_id', $orderId)
                ->first();

            if ($riwayat) {
                $pembayaranAwal = Pembayaran::where(
                    'id_pembayaran',
                    $riwayat->id_pembayaran
                )->first();
            } else {
                $pembayaranAwal = Pembayaran::where(
                    'midtrans_order_id',
                    $orderId
                )->first();
            }

            if (!$pembayaranAwal) {
                Log::warning('Pembayaran Midtrans tidak ditemukan.', [
                    'order_id' => $orderId,
                ]);

                return response()->json([
                    'message' => 'Data pembayaran tidak ditemukan.',
                ], 404);
            }

            // 4. Validasi nominal transaksi.
            if (
                !is_numeric($grossAmount) ||
                round((float) $grossAmount, 2) !==
                round((float) $pembayaranAwal->nominal, 2)
            ) {
                Log::warning('Nominal pembayaran tidak cocok.', [
                    'order_id' => $orderId,
                    'gross_amount' => $grossAmount,
                    'nominal_database' => $pembayaranAwal->nominal,
                ]);

                return response()->json([
                    'message' => 'Nominal pembayaran tidak cocok.',
                ], 403);
            }

            $notifikasiDiabaikan = false;

            DB::transaction(function () use (
                $orderId,
                $pembayaranAwal,
                $transactionStatus,
                $fraudStatus,
                $refundStatus,
                $refundAmount,
                $refundId,
                &$notifikasiDiabaikan
            ) {
                // 5. Kunci pembayaran.
                $payment = Pembayaran::where(
                    'id_pembayaran',
                    $pembayaranAwal->id_pembayaran
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                // Kunci riwayat transaksi.
                $riwayat = DB::table('midtrans_transaksi')
                    ->where('order_id', $orderId)
                    ->lockForUpdate()
                    ->first();

                $currentStatus = $riwayat
                    ? $riwayat->transaction_status
                    : $payment->transaction_status;

                /*
                 * 6. CEGAH NOTIFIKASI LAMA MENIMPA STATUS TERBARU.
                 */
                $statusTidakBolehTurun = [
                    'settlement' => [
                        'pending',
                        'capture',
                        'authorize',
                        'deny',
                        'cancel',
                        'expire',
                        'failure',
                    ],

                    'capture' => [
                        'pending',
                        'authorize',
                        'deny',
                        'cancel',
                        'expire',
                        'failure',
                    ],

                    'partial_refund' => [
                        'pending',
                        'capture',
                        'settlement',
                        'authorize',
                        'deny',
                        'cancel',
                        'expire',
                        'failure',
                    ],

                    'refund' => [
                        'pending',
                        'capture',
                        'settlement',
                        'partial_refund',
                        'authorize',
                        'deny',
                        'cancel',
                        'expire',
                        'failure',
                    ],
                ];

                if (
                    isset($statusTidakBolehTurun[$currentStatus]) &&
                    in_array(
                        $transactionStatus,
                        $statusTidakBolehTurun[$currentStatus],
                        true
                    )
                ) {
                    $notifikasiDiabaikan = true;

                    Log::warning('Notifikasi Midtrans lama diabaikan.', [
                        'order_id' => $orderId,
                        'status_database' => $currentStatus,
                        'status_masuk' => $transactionStatus,
                    ]);

                    return;
                }

                // 7. Perbarui riwayat transaksi.
                if ($riwayat) {
                    DB::table('midtrans_transaksi')
                        ->where('order_id', $orderId)
                        ->update([
                            'transaction_status' => $transactionStatus,
                            'updated_at' => now(),
                        ]);
                }

                $isCurrentAttempt =
                    $payment->midtrans_order_id === $orderId;

                $isSuccessful =
                    $transactionStatus === 'settlement' ||
                    (
                        $transactionStatus === 'capture' &&
                        $fraudStatus === 'accept'
                    );

                /*
                 * 8. TRANSAKSI BERHASIL.
                 */
                if ($isSuccessful) {
                    $pesanan = Pesanan::where(
                        'id_pesanan',
                        $payment->id_pesanan
                    )
                        ->lockForUpdate()
                        ->first();

                    if (
                        $pesanan &&
                        (
                            $pesanan->status_pesanan === 'dibatalkan' ||
                            (int) $pesanan->stok_dikembalikan === 1
                        )
                    ) {
                        Log::critical(
                            'Pembayaran berhasil masuk untuk pesanan yang sudah dibatalkan.',
                            [
                                'order_id' => $orderId,
                                'id_pesanan' => $pesanan->id_pesanan,
                            ]
                        );
                    } else {
                        $payment->status_pembayaran = 'berhasil';

                        if ($isCurrentAttempt) {
                            $payment->transaction_status = $transactionStatus;
                            $payment->fraud_status = $fraudStatus;
                        }

                        if (!$payment->tanggal_pembayaran) {
                            $payment->tanggal_pembayaran = now();
                        }

                        if (
                            $pesanan &&
                            $pesanan->status_pesanan === 'menunggu_pembayaran'
                        ) {
                            $pesanan->status_pesanan = 'dibayar';
                            $pesanan->save();
                        }
                    }
                }

                /*
                 * 9. REFUND PENUH.
                 */
                elseif ($transactionStatus === 'refund') {
                    $payment->transaction_status = 'refund';

                    if (
                        $refundAmount !== null &&
                        is_numeric($refundAmount) &&
                        (float) $refundAmount >=
                        (float) $payment->nominal
                    ) {
                        $payment->refund_status = 'success';
                        $payment->refund_amount = $refundAmount;
                        $payment->status_pembayaran = 'dikembalikan';

                        if ($refundId !== null) {
                            $payment->refund_id = $refundId;
                        }

                        Log::info('Refund penuh dikonfirmasi.', [
                            'order_id' => $orderId,
                            'refund_id' => $refundId,
                            'refund_amount' => $refundAmount,
                        ]);
                    } else {
                        Log::warning(
                            'Refund diterima tetapi nominal belum terverifikasi.',
                            [
                                'order_id' => $orderId,
                                'refund_amount' => $refundAmount,
                                'nominal_pembayaran' => $payment->nominal,
                            ]
                        );
                    }
                }

                /*
                 * 10. REFUND SEBAGIAN.
                 */
                elseif ($transactionStatus === 'partial_refund') {
                    $payment->transaction_status = 'partial_refund';
                    $payment->refund_status = 'partial';

                    if (
                        $refundAmount !== null &&
                        is_numeric($refundAmount)
                    ) {
                        $payment->refund_amount = $refundAmount;
                    }

                    if ($refundId !== null) {
                        $payment->refund_id = $refundId;
                    }
                }

                /*
                 * 11. TRANSAKSI PENDING / GAGAL.
                 */
                elseif ($isCurrentAttempt) {
                    $payment->transaction_status = $transactionStatus;
                    $payment->fraud_status = $fraudStatus;

                    if ($transactionStatus === 'pending') {
                        if ($payment->status_pembayaran !== 'berhasil') {
                            $payment->status_pembayaran = 'menunggu';
                        }
                    } elseif (in_array($transactionStatus, [
                        'deny',
                        'cancel',
                        'expire',
                        'failure',
                    ], true)) {
                        if ($payment->status_pembayaran !== 'berhasil') {
                            $payment->status_pembayaran = 'gagal';
                        }
                    }
                }

                // Simpan refund_status tambahan jika tersedia.
                if (
                    $refundStatus !== null &&
                    $transactionStatus !== 'refund' &&
                    $transactionStatus !== 'partial_refund'
                ) {
                    $payment->refund_status = $refundStatus;
                }

                $payment->save();
            });

            if ($notifikasiDiabaikan) {
                return response()->json([
                    'message' => 'Notifikasi lama diabaikan.',
                ], 200);
            }

            Log::info('Notifikasi Midtrans berhasil diproses.', [
                'order_id' => $orderId,
                'transaction_status' => $transactionStatus,
                'refund_status' => $refundStatus,
                'refund_amount' => $refundAmount,
            ]);

            return response()->json([
                'message' => 'Notifikasi berhasil diproses.',
            ], 200);

        } catch (\Throwable $e) {
            Log::error('Gagal memproses notifikasi Midtrans.', [
                'order_id' => $request->input('order_id'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Terjadi kesalahan saat memproses notifikasi.',
            ], 500);
        }
    }
}
