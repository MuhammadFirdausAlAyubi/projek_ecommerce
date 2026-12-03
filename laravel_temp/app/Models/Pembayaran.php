<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    public $timestamps = false;

    protected $fillable = [
        // Relasi dan informasi pembayaran
        'id_pesanan',
        'id_bank',
        'metode_pembayaran',
        'tanggal_pembayaran',
        'nominal',
        'status_pembayaran',

        // Integrasi Midtrans Snap
        'midtrans_order_id',
        'snap_token',
        'snap_redirect_url',

        // Status transaksi Midtrans
        'transaction_status',
        'fraud_status',

        // Informasi pengembalian dana (refund)
        'refund_status',
        'refund_amount',
        'refund_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pembayaran' => 'datetime',
            'nominal' => 'decimal:2',
            'refund_amount' => 'decimal:2',
        ];
    }

    /**
     * Relasi ke tabel pesanan
     */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(
            Pesanan::class,
            'id_pesanan',
            'id_pesanan'
        );
    }

    /**
     * Relasi ke tabel bank
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(
            Bank::class,
            'id_bank',
            'id_bank'
        );
    }
}
