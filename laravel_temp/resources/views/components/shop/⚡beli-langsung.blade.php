<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;

new class extends Component
{
    public int $idProduk;

    public ?string $pesanError = null;

    public function mount(int $idProduk): void
    {
        $this->idProduk = $idProduk;
    }

    public function beliLangsung($idVarian, $jumlah): void
    {
        $this->pesanError = null;

        $jumlah = filter_var($jumlah, FILTER_VALIDATE_INT);

        if ($jumlah === false || $jumlah < 1) {
            $this->pesanError = 'Jumlah produk tidak valid.';
            return;
        }

        $idVarian = ($idVarian === null || $idVarian === '')
            ? null
            : filter_var($idVarian, FILTER_VALIDATE_INT);

        if ($idVarian === false || ($idVarian !== null && $idVarian < 1)) {
            $this->pesanError = 'Varian produk tidak valid.';
            return;
        }

        $hasil = DB::transaction(function () use ($jumlah, $idVarian) {
            $produk = DB::table('produk')
                ->where('id_produk', $this->idProduk)
                ->where('status_produk', 'aktif')
                ->first();

            if (!$produk) {
                return 'Produk tidak ditemukan atau tidak aktif.';
            }

            $stokUtama = DB::table('stok')
                ->where('id_produk', $this->idProduk)
                ->lockForUpdate()
                ->first();

            if (!$stokUtama) {
                return 'Data stok produk tidak ditemukan.';
            }

            if ($idVarian !== null) {
                $varian = DB::table('varian_produk')
                    ->where('id_varian', $idVarian)
                    ->where('id_produk', $this->idProduk)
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
                $jumlahVarian = DB::table('varian_produk')
                    ->where('id_produk', $this->idProduk)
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

            return null;
        });

        if ($hasil !== null) {
            $this->pesanError = $hasil;
            return;
        }

        session()->put('beli_langsung', [
            'id_produk' => $this->idProduk,
            'id_varian' => $idVarian,
            'jumlah' => $jumlah,
        ]);

        $this->redirectRoute('checkout.index', navigate: true);
    }
};
?>

<div class="dt-buy-livewire">
    <button
        type="button"
        id="tombol-beli-langsung"
        class="dt-btn dt-btn-solid"
        x-on:click="
            $wire.beliLangsung(
                document.getElementById('id-varian')?.value || null,
                document.getElementById('jumlah')?.value || 1
            )
        "
    >
        Beli Sekarang
    </button>

    @if ($pesanError)
        <p class="text-danger mt-2">{{ $pesanError }}</p>
    @endif
</div>
