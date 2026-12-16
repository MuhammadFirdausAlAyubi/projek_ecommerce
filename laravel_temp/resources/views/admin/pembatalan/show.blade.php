@extends('admin.layouts.app')

@section('title', 'Detail Pembatalan Pesanan')
@section('breadcrumb', 'Detail Pembatalan Pesanan')

@push('styles')
<style>
    .pembatalan-detail-page {
        color: #172033;
    }

    .detail-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 28px;
    }

    .detail-heading h2 {
        margin: 0 0 7px;
        color: #101828;
        font-size: 26px;
        font-weight: 800;
        letter-spacing: -.5px;
    }

    .detail-heading p {
        margin: 0;
        color: #8290a8;
        font-size: 14px;
    }

    .btn-kembali {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        padding: 12px 17px;
        color: #526075;
        background: #fff;
        border: 1px solid #e1e7f0;
        border-radius: 11px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        transition: .2s;
    }

    .btn-kembali:hover {
        color: #246bfd;
        background: #f5f8ff;
        border-color: #cbdcff;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px;
        margin-bottom: 24px;
    }

    .detail-card {
        overflow: hidden;
        background: #fff;
        border: 1px solid #e6ebf3;
        border-radius: 17px;
        box-shadow: 0 3px 12px rgba(16, 24, 40, .025);
    }

    .detail-card-header {
        padding: 22px 26px;
        border-bottom: 1px solid #e9edf4;
    }

    .detail-card-header h3 {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 0;
        color: #172033;
        font-size: 16px;
        font-weight: 800;
    }

    .detail-card-header h3 i {
        color: #246bfd;
        font-size: 17px;
    }

    .detail-card-header p {
        margin: 7px 0 0;
        color: #8491aa;
        font-size: 13px;
    }

    .detail-card-body {
        padding: 24px 26px;
    }

    .detail-info-row {
        display: grid;
        grid-template-columns: 40% 60%;
        align-items: start;
        gap: 10px;
        padding: 15px 0;
        border-bottom: 1px solid #edf0f5;
    }

    .detail-info-row:last-child {
        border-bottom: none;
    }

    .detail-info-label {
        color: #8290a8;
        font-size: 13px;
        line-height: 1.6;
    }

    .detail-info-value {
        color: #172033;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .detail-reason {
        display: grid;
        grid-template-columns: 40% 60%;
        gap: 10px;
        padding: 15px 0;
        border-bottom: 1px solid #edf0f5;
    }

    .detail-reason:last-child {
        border-bottom: none;
    }

    .detail-reason-content {
        color: #172033;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 800;
    }

    .status-badge::before {
        content: '';
        width: 6px;
        height: 6px;
        background: currentColor;
        border-radius: 50%;
    }

    .status-menunggu {
        color: #b77912;
        background: #fff5d9;
    }

    .status-disetujui {
        color: #13865c;
        background: #e8f8f0;
    }

    .status-ditolak {
        color: #d04444;
        background: #fff0f0;
    }

    .status-pesanan {
        display: inline-block;
        padding: 7px 11px;
        color: #526075;
        background: #f0f2f6;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 700;
        text-transform: capitalize;
    }

    /* TABEL PRODUK */

    .produk-card {
        margin-bottom: 24px;
    }

    .produk-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .produk-table {
        width: 100%;
        border-collapse: collapse;
        white-space: nowrap;
    }

    .produk-table thead th {
        padding: 17px 21px;
        color: #8290a8;
        background: #f8faff;
        border-bottom: 1px solid #e9edf4;
        text-align: left;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .4px;
    }

    .produk-table tbody td {
        padding: 19px 21px;
        color: #344054;
        border-bottom: 1px solid #edf0f5;
        font-size: 13px;
        vertical-align: middle;
    }

    .produk-table tbody tr:last-child td {
        border-bottom: none;
    }

    .produk-table tbody tr:hover {
        background: #fafcff;
    }

    .produk-nama {
        color: #172033;
        font-weight: 700;
    }

    .produk-varian {
        margin-top: 5px;
        color: #8491aa;
        font-size: 11px;
        white-space: normal;
    }

    .produk-subtotal {
        color: #172033;
        font-weight: 800;
    }

    .produk-empty {
        padding: 35px !important;
        color: #8290a8 !important;
        text-align: center;
    }

    .produk-total {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 30px;
        padding: 22px 27px;
        border-top: 1px solid #edf0f5;
    }

    .produk-total-label {
        color: #8290a8;
        font-size: 13px;
        font-weight: 600;
    }

    .produk-total-value {
        color: #246bfd;
        font-size: 22px;
        font-weight: 800;
    }

    /* KEPUTUSAN ADMIN */

    .keputusan-card {
        margin-bottom: 24px;
    }

    .keputusan-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px;
        padding: 25px 26px;
    }

    .keputusan-box {
        display: flex;
        flex-direction: column;
        min-width: 0;
        padding: 22px;
        background: #f9faff;
        border: 1px solid #e5ebf5;
        border-radius: 14px;
    }

    .keputusan-box h4 {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 0 11px;
        color: #172033;
        font-size: 15px;
        font-weight: 800;
    }

    .keputusan-box h4 i {
        font-size: 16px;
    }

    .keputusan-box p {
        margin: 0 0 20px;
        color: #8290a8;
        font-size: 13px;
        line-height: 1.8;
    }

    .btn-detail {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 46px;
        padding: 0 18px;
        border: none;
        border-radius: 11px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        transition: .2s;
    }

    .btn-setujui {
        align-self: flex-start;
        color: #fff;
        background: #246bfd;
    }

    .btn-setujui:hover {
        color: #fff;
        background: #1558e8;
    }

    .btn-tolak {
        align-self: flex-end;
        color: #fff;
        background: #e84141;
    }

    .btn-tolak:hover {
        color: #fff;
        background: #c92f2f;
    }

    .form-label {
        display: block;
        margin-bottom: 9px;
        color: #526075;
        font-size: 12px;
        font-weight: 700;
    }

    .form-textarea {
        display: block;
        width: 100%;
        min-height: 135px;
        padding: 13px 14px;
        color: #344054;
        background: #fff;
        border: 1px solid #dfe6f0;
        border-radius: 10px;
        outline: none;
        resize: vertical;
        font-family: inherit;
        font-size: 13px;
        line-height: 1.6;
        transition: .2s;
    }

    .form-textarea:focus {
        border-color: #246bfd;
        box-shadow: 0 0 0 3px rgba(36, 107, 253, .08);
    }

    .form-hint {
        display: block;
        margin-top: 9px;
        color: #91a0b8;
        font-size: 11px;
    }

    .form-error {
        margin-top: 7px;
        color: #d04444;
        font-size: 12px;
    }

    .alert-detail {
        padding: 14px 17px;
        margin-bottom: 20px;
        border-radius: 10px;
        font-size: 13px;
        line-height: 1.6;
    }

    .alert-success {
        color: #13865c;
        background: #e8f8f0;
        border: 1px solid #c8eedb;
    }

    .alert-danger {
        color: #d04444;
        background: #fff0f0;
        border: 1px solid #f7d0d0;
    }

    .alert-warning {
        color: #a56c0d;
        background: #fff8e8;
        border: 1px solid #f5e4b8;
    }

    .status-selesai {
        padding: 22px 26px;
    }

    .status-selesai p {
        margin: 0;
        color: #8290a8;
        font-size: 13px;
        line-height: 1.7;
    }

    @media(max-width: 1000px) {
        .detail-grid {
            grid-template-columns: 1fr;
        }
    }

    @media(max-width: 700px) {
        .detail-heading {
            align-items: flex-start;
            flex-direction: column;
        }

        .detail-heading h2 {
            font-size: 22px;
        }

        .keputusan-grid {
            grid-template-columns: 1fr;
            padding: 17px;
        }

        .detail-card-header,
        .detail-card-body {
            padding: 18px;
        }

        .detail-info-row,
        .detail-reason {
            grid-template-columns: 1fr;
            gap: 5px;
        }

        .produk-total {
            gap: 12px;
            flex-wrap: wrap;
        }

        .produk-total-value {
            font-size: 19px;
        }
    }
</style>
@endpush

@section('content')

@php
    $statusPembatalan = $permohonan->status_pembatalan;

    $labelStatus = [
        'menunggu' => 'Menunggu',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ][$statusPembatalan] ?? ucfirst($statusPembatalan);

    $statusPesanan = str_replace(
        '_',
        ' ',
        $permohonan->status_pesanan ?? '-'
    );
@endphp

<div class="pembatalan-detail-page">

    {{-- JUDUL HALAMAN --}}

    <div class="detail-heading">
        <div>
            <h2>Detail Pembatalan Pesanan</h2>
            <p>Periksa informasi permohonan dan rincian pesanan pelanggan.</p>
        </div>

        <a href="{{ route('admin.pembatalan.index') }}"
           class="btn-kembali" wire:navigate>
            <i class="fa-solid fa-arrow-left"></i>
            Kembali
        </a>
    </div>

    {{-- NOTIFIKASI --}}

    @if(session('success'))
        <div class="alert-detail alert-success">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert-detail alert-danger">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert-detail alert-danger">
            <strong>Terjadi kesalahan:</strong>
            <ul style="margin:8px 0 0;padding-left:20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- INFORMASI PERMOHONAN DAN PELANGGAN --}}

    <div class="detail-grid">

        {{-- INFORMASI PERMOHONAN --}}

        <section class="detail-card">

            <div class="detail-card-header">
                <h3>
                    <i class="fa-solid fa-file-circle-exclamation"></i>
                    Informasi Permohonan
                </h3>
                <p>Data pengajuan pembatalan dari pelanggan.</p>
            </div>

            <div class="detail-card-body">

                <div class="detail-info-row">
                    <div class="detail-info-label">ID Pengajuan</div>
                    <div class="detail-info-value">
                        #{{ $permohonan->id_pembatalan }}
                    </div>
                </div>

                <div class="detail-info-row">
                    <div class="detail-info-label">ID Pesanan</div>
                    <div class="detail-info-value">
                        #{{ $permohonan->id_pesanan }}
                    </div>
                </div>

                <div class="detail-info-row">
                    <div class="detail-info-label">Tanggal Pengajuan</div>
                    <div class="detail-info-value">
                        {{ $permohonan->tanggal_pengajuan
                            ? \Carbon\Carbon::parse($permohonan->tanggal_pengajuan)->format('d M Y, H:i')
                            : '-' }}
                    </div>
                </div>

                <div class="detail-reason">
                    <div class="detail-info-label">Alasan</div>
                    <div class="detail-reason-content">
                        {{ $permohonan->alasan ?? '-' }}
                    </div>
                </div>

                <div class="detail-reason">
                    <div class="detail-info-label">Keterangan</div>
                    <div class="detail-reason-content">
                        {{ $permohonan->keterangan ?: '-' }}
                    </div>
                </div>

                <div class="detail-info-row">
                    <div class="detail-info-label">Status Pengajuan</div>
                    <div class="detail-info-value">
                        <span class="status-badge status-{{ $statusPembatalan }}">
                            {{ $labelStatus }}
                        </span>
                    </div>
                </div>

                @if($statusPembatalan !== 'menunggu')
                    <div class="detail-info-row">
                        <div class="detail-info-label">Tanggal Diproses</div>
                        <div class="detail-info-value">
                            {{ $permohonan->tanggal_diproses
                                ? \Carbon\Carbon::parse($permohonan->tanggal_diproses)->format('d M Y, H:i')
                                : '-' }}
                        </div>
                    </div>
                @endif

                @if($statusPembatalan === 'ditolak')
                    <div class="detail-reason">
                        <div class="detail-info-label">Alasan Penolakan</div>
                        <div class="detail-reason-content">
                            {{ $permohonan->alasan_penolakan ?? '-' }}
                        </div>
                    </div>
                @endif

            </div>
        </section>

        {{-- INFORMASI PELANGGAN --}}

        <section class="detail-card">

            <div class="detail-card-header">
                <h3>
                    <i class="fa-solid fa-user"></i>
                    Informasi Pelanggan
                </h3>
                <p>Identitas pelanggan dan status pesanan.</p>
            </div>

            <div class="detail-card-body">

                <div class="detail-info-row">
                    <div class="detail-info-label">Nama Pelanggan</div>
                    <div class="detail-info-value">
                        {{ $permohonan->nama_pelanggan ?? '-' }}
                    </div>
                </div>

                <div class="detail-info-row">
                    <div class="detail-info-label">Email</div>
                    <div class="detail-info-value">
                        {{ $permohonan->email_pelanggan ?? '-' }}
                    </div>
                </div>

                <div class="detail-info-row">
                    <div class="detail-info-label">Tanggal Pesanan</div>
                    <div class="detail-info-value">
                        {{ $permohonan->tanggal_pesanan
                            ? \Carbon\Carbon::parse($permohonan->tanggal_pesanan)->format('d M Y, H:i')
                            : '-' }}
                    </div>
                </div>

                <div class="detail-info-row">
                    <div class="detail-info-label">Status Pesanan</div>
                    <div class="detail-info-value">
                        <span class="status-pesanan">
                            {{ ucfirst($statusPesanan) }}
                        </span>
                    </div>
                </div>

                <div class="detail-info-row">
                    <div class="detail-info-label">Total Pesanan</div>
                    <div class="detail-info-value" style="color:#246bfd;">
                        Rp {{ number_format((float)$permohonan->total_harga, 0, ',', '.') }}
                    </div>
                </div>

            </div>
        </section>

    </div>

    {{-- INFORMASI PEMBAYARAN DAN REFUND --}}

    <section class="detail-card produk-card">

        <div class="detail-card-header">
            <h3>
                <i class="fa-solid fa-money-bill-transfer"></i>
                Informasi Pembayaran dan Refund
            </h3>
            <p>Informasi transaksi pembayaran dan pengembalian dana pelanggan.</p>
        </div>

        <div class="detail-card-body">

            <div class="detail-info-row">
                <div class="detail-info-label">Metode Pembayaran</div>
                <div class="detail-info-value">
                    {{ $pembayaran->metode_pembayaran ?? '-' }}
                </div>
            </div>

            <div class="detail-info-row">
                <div class="detail-info-label">Nominal Pembayaran</div>
                <div class="detail-info-value" style="color:#246bfd;">
                    Rp {{ number_format((float) ($pembayaran->nominal ?? 0), 0, ',', '.') }}
                </div>
            </div>

            <div class="detail-info-row">
                <div class="detail-info-label">Status Pembayaran</div>
                <div class="detail-info-value">
                    {{ $pembayaran->status_pembayaran ?? '-' }}
                </div>
            </div>

            <div class="detail-info-row">
                <div class="detail-info-label">Status Refund</div>
                <div class="detail-info-value">
                    @php
                        $statusRefund = $pembayaran->refund_status ?? 'tidak_ada';
                    @endphp

                    @if($statusRefund === 'manual_pending' || $statusRefund === 'pending')
                        <span class="status-badge status-menunggu">
                            Menunggu Pengembalian Dana
                        </span>
                    @elseif($statusRefund === 'success')
                        <span class="status-badge status-disetujui">
                            Refund Berhasil
                        </span>
                    @elseif($statusRefund === 'failed')
                        <span class="status-badge status-ditolak">
                            Refund Gagal
                        </span>
                    @else
                        {{ ucfirst(str_replace('_', ' ', $statusRefund)) }}
                    @endif
                </div>
            </div>

            @if($pembayaran && $pembayaran->refund_amount)
                <div class="detail-info-row">
                    <div class="detail-info-label">Nominal Refund</div>
                    <div class="detail-info-value">
                        Rp {{ number_format((float) $pembayaran->refund_amount, 0, ',', '.') }}
                    </div>
                </div>
            @endif

            @if($pembayaran && $pembayaran->refund_id)
                <div class="detail-info-row">
                    <div class="detail-info-label">Nomor Referensi Refund</div>
                    <div class="detail-info-value">
                        {{ $pembayaran->refund_id }}
                    </div>
                </div>
            @endif

        </div>

        {{-- FORM KONFIRMASI REFUND MANUAL --}}

        @if(
            $statusPembatalan === 'disetujui' &&
            $pembayaran &&
            $pembayaran->refund_status === 'manual_pending'
        )

            <div class="detail-card-body" style="border-top:1px solid #edf0f5;">

                <div class="alert-detail alert-warning">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    Pesanan telah dibatalkan. Silakan lakukan transfer
                    pengembalian dana kepada pelanggan terlebih dahulu.
                    Setelah transfer berhasil, masukkan nomor referensi transaksi.
                </div>

                <form
                    action="{{ route('admin.pembatalan.refund', $permohonan->id_pembatalan) }}"
                    method="POST"
                    class="form-konfirmasi-refund"
                >
                    @csrf
                    @method('PUT')

                    <label for="refund_id" class="form-label">
                        Nomor Referensi Transfer Bank
                    </label>

                    <input
                        type="text"
                        name="refund_id"
                        id="refund_id"
                        class="form-textarea"
                        style="min-height:46px;resize:none;"
                        maxlength="255"
                        value="{{ old('refund_id') }}"
                        placeholder="Masukkan nomor referensi transfer"
                        required
                    >

                    @error('refund_id')
                        <div class="form-error">
                            {{ $message }}
                        </div>
                    @enderror

                    <small class="form-hint">
                        Masukkan nomor referensi transaksi bank sebagai bukti
                        pengembalian dana.
                    </small>

                    <button
                        type="submit"
                        class="btn-detail btn-setujui"
                        style="margin-top:20px;"
                    >
                        <i class="fa-solid fa-check-circle"></i>
                        Konfirmasi Refund Berhasil
                    </button>

                </form>

            </div>

        @elseif($pembayaran && $pembayaran->refund_status === 'success')

            <div class="detail-card-body">
                <div class="alert-detail alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    Pengembalian dana telah dikonfirmasi berhasil.
                </div>
            </div>

        @endif

    </section>

    {{-- RINCIAN PRODUK --}}

    <section class="detail-card produk-card">

        <div class="detail-card-header">
            <h3>
                <i class="fa-solid fa-box-open"></i>
                Rincian Produk Pesanan
            </h3>
            <p>Daftar produk yang termasuk dalam pesanan ini.</p>
        </div>

        <div class="produk-table-wrap">
            <table class="produk-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Produk</th>
                        <th>Jumlah</th>
                        <th>Harga Satuan</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($pesanan->detailPesanan as $index => $detail)

                        <tr>
                            <td>{{ $index + 1 }}</td>

                            <td>
                                <div class="produk-nama">
                                    {{ $detail->produk->nama_produk ?? 'Produk tidak tersedia' }}
                                </div>

                                @if($detail->id_varian)
                                    <div class="produk-varian">
                                        @if($detail->varian)
                                            {{ $detail->varian->nama_varian }}

                                            @if($detail->varian->warna)
                                                · {{ $detail->varian->warna }}
                                            @endif

                                            @if($detail->varian->kapasitas)
                                                · {{ $detail->varian->kapasitas }}
                                            @endif
                                        @else
                                            Varian tidak tersedia
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td>{{ number_format((int)$detail->jumlah, 0, ',', '.') }}</td>

                            <td>
                                Rp {{ number_format((float)$detail->harga_satuan, 0, ',', '.') }}
                            </td>

                            <td class="produk-subtotal">
                                Rp {{ number_format((float)$detail->subtotal, 0, ',', '.') }}
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="produk-empty">
                                <i class="fa-regular fa-folder-open"></i>
                                Tidak ada rincian produk dalam pesanan ini.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>

        <div class="produk-total">
            <span class="produk-total-label">Total Pesanan</span>

            <strong class="produk-total-value">
                Rp {{ number_format((float)$permohonan->total_harga, 0, ',', '.') }}
            </strong>
        </div>

    </section>

    {{-- KEPUTUSAN ADMIN --}}

    <section class="detail-card keputusan-card">

        <div class="detail-card-header">
            <h3>
                <i class="fa-solid fa-gavel"></i>
                Keputusan Admin
            </h3>
            <p>Tentukan apakah permohonan pembatalan dapat disetujui.</p>
        </div>

        @if($statusPembatalan === 'menunggu')

            <div class="keputusan-grid">

                {{-- SETUJUI PEMBATALAN --}}

                <div class="keputusan-box">

                    <h4>
                        <i class="fa-solid fa-circle-check"
                           style="color:#159765;"></i>
                        Setujui Pembatalan
                    </h4>

                    <p>
                        Permohonan akan disetujui. Status pesanan berubah
                        menjadi dibatalkan dan stok produk dikembalikan.
                    </p>

                    <form
                        action="{{ route('admin.pembatalan.setujui', $permohonan->id_pembatalan) }}"
                        method="POST"
                        class="form-setujui-pembatalan"
                    >
                        @csrf
                        @method('PUT')

                        <button type="submit" class="btn-detail btn-setujui">
                            <i class="fa-solid fa-check"></i>
                            Setujui Pembatalan
                        </button>
                    </form>

                </div>

                {{-- TOLAK PEMBATALAN --}}

                <div class="keputusan-box">

                    <h4>
                        <i class="fa-solid fa-circle-xmark"
                           style="color:#e84141;"></i>
                        Tolak Pembatalan
                    </h4>

                    <p>
                        Jika pesanan tidak dapat dibatalkan, berikan
                        alasan penolakan kepada pelanggan.
                    </p>

                    <form
                        action="{{ route('admin.pembatalan.tolak', $permohonan->id_pembatalan) }}"
                        method="POST"
                        class="form-tolak-pembatalan"
                    >
                        @csrf
                        @method('PUT')

                        <label for="alasan_penolakan" class="form-label">
                            Alasan Penolakan
                        </label>

                        <textarea
                            name="alasan_penolakan"
                            id="alasan_penolakan"
                            class="form-textarea"
                            maxlength="1000"
                            required
                            placeholder="Tuliskan alasan penolakan..."
                        >{{ old('alasan_penolakan') }}</textarea>

                        @error('alasan_penolakan')
                            <div class="form-error">
                                {{ $message }}
                            </div>
                        @enderror

                        <small class="form-hint">
                            Alasan ini akan ditampilkan kepada pelanggan pada halaman detail pesanan.
                        </small>

                        <button type="submit"
                                class="btn-detail btn-tolak"
                                style="margin-top:20px;">
                            <i class="fa-solid fa-xmark"></i>
                            Tolak Pembatalan
                        </button>

                    </form>

                </div>

            </div>

        @elseif($statusPembatalan === 'disetujui')

            <div class="status-selesai">
                <div class="alert-detail alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    Permohonan pembatalan telah disetujui.
                </div>

                <p>
                    Pesanan telah dibatalkan dan stok produk beserta
                    varian yang dibeli telah dikembalikan.
                </p>
            </div>

        @elseif($statusPembatalan === 'ditolak')

            <div class="status-selesai">
                <div class="alert-detail alert-danger">
                    <i class="fa-solid fa-circle-xmark"></i>
                    Permohonan pembatalan telah ditolak.
                </div>

                <p>
                    Pesanan tidak dibatalkan dan stok produk tidak
                    dikembalikan. Alasan penolakan telah disimpan
                    untuk ditampilkan kepada pelanggan.
                </p>
            </div>

        @endif

    </section>

</div>

@push('scripts')
<script>

(function () {
    function initPembatalanDetailPage() {
        const popupClass = {
            popup: 'em-admin-swal-popup',
            title: 'em-admin-swal-title'
        };

        // KONFIRMASI REFUND
        const formRefund = document.querySelector('.form-konfirmasi-refund');

        if (formRefund && formRefund.dataset.initialized !== 'true') {
            formRefund.dataset.initialized = 'true';

            formRefund.addEventListener('submit', function (e) {
                e.preventDefault();

                const refundId = formRefund.querySelector('[name="refund_id"]');

                if (!refundId || !refundId.value.trim()) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Nomor referensi wajib diisi',
                        text: 'Masukkan nomor referensi transfer sebelum mengonfirmasi refund.',
                        confirmButtonText: 'Mengerti',
                        confirmButtonColor: '#246bfd',
                        buttonsStyling: true,
                        customClass: popupClass
                    }).then(() => {
                        if (refundId) refundId.focus();
                    });

                    return;
                }

                Swal.fire({
                    title: 'Konfirmasi refund berhasil?',
                    text: 'Pastikan dana benar-benar sudah ditransfer kepada pelanggan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Konfirmasi',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#246bfd',
                    cancelButtonColor: '#6c757d',
                    buttonsStyling: true,
                    reverseButtons: true,
                    customClass: popupClass
                }).then((result) => {
                    if (result.isConfirmed) {
                        HTMLFormElement.prototype.submit.call(formRefund);
                    }
                });
            });
        }

        // KONFIRMASI SETUJUI PEMBATALAN
        const formSetujui = document.querySelector('.form-setujui-pembatalan');

        if (formSetujui && formSetujui.dataset.initialized !== 'true') {
            formSetujui.dataset.initialized = 'true';

            formSetujui.addEventListener('submit', function (e) {
                e.preventDefault();

                Swal.fire({
                    title: 'Yakin ingin menyetujui pembatalan?',
                    text: 'Status pesanan akan berubah menjadi dibatalkan dan stok produk akan dikembalikan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Setujui',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#246bfd',
                    cancelButtonColor: '#6c757d',
                    buttonsStyling: true,
                    reverseButtons: true,
                    customClass: popupClass
                }).then((result) => {
                    if (result.isConfirmed) {
                        HTMLFormElement.prototype.submit.call(formSetujui);
                    }
                });
            });
        }

        // KONFIRMASI TOLAK PEMBATALAN
        const formTolak = document.querySelector('.form-tolak-pembatalan');

        if (formTolak && formTolak.dataset.initialized !== 'true') {
            formTolak.dataset.initialized = 'true';

            formTolak.addEventListener('submit', function (e) {
                e.preventDefault();

                const alasan = formTolak.querySelector('[name="alasan_penolakan"]');

                if (!alasan || !alasan.value.trim()) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Alasan penolakan wajib diisi',
                        text: 'Tuliskan alasan penolakan sebelum mengirim keputusan.',
                        confirmButtonText: 'Mengerti',
                        confirmButtonColor: '#246bfd',
                        buttonsStyling: true,
                        customClass: popupClass
                    }).then(() => {
                        if (alasan) alasan.focus();
                    });

                    return;
                }

                Swal.fire({
                    title: 'Yakin ingin menolak pembatalan?',
                    text: 'Alasan penolakan akan disimpan dan ditampilkan kepada pelanggan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Tolak',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    buttonsStyling: true,
                    reverseButtons: true,
                    customClass: popupClass
                }).then((result) => {
                    if (result.isConfirmed) {
                        HTMLFormElement.prototype.submit.call(formTolak);
                    }
                });
            });
        }
    }

    if (!window.__pembatalanDetailPageListenersRegistered) {
    document.addEventListener('DOMContentLoaded', initPembatalanDetailPage);
    document.addEventListener('livewire:navigated', initPembatalanDetailPage);

    window.__pembatalanDetailPageListenersRegistered = true;
    }   
})();

</script>
@endpush

@endsection