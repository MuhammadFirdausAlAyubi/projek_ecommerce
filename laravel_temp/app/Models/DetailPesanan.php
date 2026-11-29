<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPesanan extends Model
{
    protected $table = 'detail_pesanan';
    protected $primaryKey = 'id_detail_pesanan';
    public $timestamps = false;

    protected $fillable = [
    'id_pesanan',
    'id_produk',
    'id_varian',
    'jumlah',
    'harga_satuan',
    'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'id_produk', 'id_produk');
    }
    public function varian(): BelongsTo
    {
        return $this->belongsTo(
            VarianProduk::class,
            'id_varian',
            'id_varian'
        );
    }
        public function returProduk(): HasMany
    {
        return $this->hasMany(
            ReturProduk::class,
            'id_detail_pesanan',
            'id_detail_pesanan'
        );
    }

    public function ulasanProduk(): HasMany
    {
        return $this->hasMany(
            UlasanProduk::class,
            'id_detail_pesanan',
            'id_detail_pesanan'
        );
    }
}