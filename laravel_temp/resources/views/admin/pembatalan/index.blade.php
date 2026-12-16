@extends('admin.layouts.app')

@section('title', 'Pembatalan Pesanan')
@section('breadcrumb', 'Pembatalan Pesanan')

@push('styles')
<style>
    .pembatalan-page {
        color: #182230;
    }

    .pembatalan-heading {
        margin-bottom: 24px;
    }

    .pembatalan-heading h2 {
        margin: 0 0 7px;
        font-size: 25px;
        font-weight: 800;
        letter-spacing: -.6px;
        color: #101828;
    }

    .pembatalan-heading p {
        margin: 0;
        color: #788397;
        font-size: 13px;
    }

    /* STATISTIK */
    .pembatalan-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 24px;
    }

    .pembatalan-stat {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 20px;
        background: #fff;
        border: 1px solid #e8edf4;
        border-radius: 14px;
        box-shadow: 0 3px 12px #10182805;
    }

    .stat-label {
        color: #788397;
        font-size: 12px;
        font-weight: 600;
    }

    .stat-value {
        margin-top: 8px;
        color: #101828;
        font-size: 27px;
        font-weight: 800;
    }

    .stat-icon {
        display: grid;
        place-items: center;
        flex-shrink: 0;
        width: 46px;
        height: 46px;
        border-radius: 12px;
        font-size: 18px;
    }

    .stat-blue {
        color: #246bfd;
        background: #edf3ff;
    }

    .stat-orange {
        color: #d97706;
        background: #fff5e5;
    }

    .stat-green {
        color: #159765;
        background: #e8f8f0;
    }

    .stat-red {
        color: #d04444;
        background: #fff0f0;
    }

    /* PANEL */
    .pembatalan-panel {
        overflow: hidden;
        background: #fff;
        border: 1px solid #e8edf4;
        border-radius: 14px;
        box-shadow: 0 3px 12px #10182805;
    }

    .pembatalan-panel-header {
        padding: 22px 24px;
        border-bottom: 1px solid #e8edf4;
    }

    .pembatalan-panel-title {
        margin: 0;
        color: #101828;
        font-size: 16px;
        font-weight: 800;
    }

    .pembatalan-panel-subtitle {
        margin-top: 5px;
        color: #788397;
        font-size: 12px;
    }

    /* FILTER */
    .pembatalan-filters {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        padding: 20px 24px;
        border-bottom: 1px solid #e8edf4;
    }

    .pembatalan-input,
    .pembatalan-select {
        height: 42px;
        min-width: 0;
        padding: 0 13px;
        color: #182230;
        background: #fff;
        border: 1px solid #e1e7f0;
        border-radius: 9px;
        font-family: inherit;
        font-size: 13px;
        outline: none;
        transition: .2s;
    }

    .pembatalan-input {
        flex: 1 1 250px;
    }

    .pembatalan-select {
        flex: 0 1 210px;
    }

    .pembatalan-input:focus,
    .pembatalan-select:focus {
        border-color: #246bfd;
        box-shadow: 0 0 0 3px #246bfd15;
    }

    /* BUTTON */
    .pembatalan-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 40px;
        padding: 0 14px;
        border: 1px solid transparent;
        border-radius: 9px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: .2s;
    }

    .pembatalan-btn-primary {
        color: #fff;
        background: #246bfd;
    }

    .pembatalan-btn-primary:hover {
        color: #fff;
        background: #1558e8;
    }

    .pembatalan-btn-light {
        color: #526075;
        background: #fff;
        border-color: #e1e7f0;
    }

    .pembatalan-btn-light:hover {
        background: #f5f7fb;
    }

    /* TABLE */
    .pembatalan-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .pembatalan-table {
        width: 100%;
        border-collapse: collapse;
        white-space: nowrap;
    }

    .pembatalan-table thead th {
        padding: 14px 18px;
        color: #788397;
        background: #f8faff;
        border-bottom: 1px solid #e8edf4;
        text-align: left;
        text-transform: uppercase;
        letter-spacing: .45px;
        font-size: 11px;
        font-weight: 800;
    }

    .pembatalan-table tbody td {
        padding: 16px 18px;
        border-bottom: 1px solid #edf0f5;
        color: #344054;
        font-size: 13px;
        vertical-align: middle;
    }

    .pembatalan-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .pembatalan-table tbody tr:hover {
        background: #fafcff;
    }

    .pembatalan-id {
        color: #246bfd;
        font-weight: 800;
    }

    .pembatalan-customer {
        color: #182230;
        font-weight: 700;
    }

    .pembatalan-email,
    .pembatalan-date {
        margin-top: 5px;
        color: #788397;
        font-size: 12px;
    }

    /* STATUS */
    .pembatalan-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 800;
    }

    .pembatalan-status::before {
        content: '';
        width: 6px;
        height: 6px;
        flex-shrink: 0;
        border-radius: 50%;
        background: currentColor;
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
        padding: 6px 9px;
        color: #526075;
        background: #f0f2f6;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 700;
        text-transform: capitalize;
    }

    /* ACTION */
    .pembatalan-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        color: #246bfd;
        background: #edf3ff;
        border: 1px solid #dce8ff;
        border-radius: 8px;
        text-decoration: none;
        transition: .2s;
    }

    .pembatalan-action:hover {
        color: #fff;
        background: #246bfd;
        border-color: #246bfd;
    }

    /* EMPTY */
    .pembatalan-empty {
        padding: 55px 20px !important;
        color: #788397 !important;
        text-align: center;
    }

    .pembatalan-empty i {
        display: block;
        margin-bottom: 13px;
        color: #b7c2d3;
        font-size: 30px;
    }

    .pembatalan-empty strong {
        display: block;
        color: #344054;
        font-size: 14px;
    }

    .pembatalan-empty div {
        margin-top: 6px;
        font-size: 12px;
    }

    /* PAGINATION */
    .pembatalan-pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        padding: 18px 24px;
        border-top: 1px solid #e8edf4;
    }

    .pembatalan-pagination nav {
        display: flex;
        justify-content: flex-end;
    }

    .pembatalan-pagination nav > div {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }

    .pembatalan-pagination nav a,
    .pembatalan-pagination nav span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        min-height: 34px;
        padding: 6px 10px;
        color: #526075;
        border: 1px solid #e8edf4;
        border-radius: 8px;
        font-size: 12px;
        text-decoration: none;
    }

    .pembatalan-pagination nav [aria-current="page"] span {
        color: #fff;
        background: #246bfd;
        border-color: #246bfd;
    }

    @media (max-width: 1100px) {
        .pembatalan-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 600px) {
        .pembatalan-heading h2 {
            font-size: 21px;
        }

        .pembatalan-stats {
            gap: 10px;
        }

        .pembatalan-stat {
            padding: 14px;
        }

        .stat-value {
            font-size: 23px;
        }

        .stat-icon {
            width: 38px;
            height: 38px;
        }

        .pembatalan-panel-header,
        .pembatalan-filters {
            padding: 16px;
        }

        .pembatalan-input,
        .pembatalan-select {
            flex: 1 1 100%;
            width: 100%;
        }

        .pembatalan-filters .pembatalan-btn {
            flex: 1;
        }

        .pembatalan-pagination {
            padding: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="pembatalan-page">

    <div class="pembatalan-heading">
        <h2>Permohonan Pembatalan Pesanan</h2>
        <p>
            Pantau dan kelola permohonan pembatalan pesanan pelanggan ELECTROMART.
        </p>
    </div>

    <div class="pembatalan-stats">

        <div class="pembatalan-stat">
            <div>
                <div class="stat-label">Total Permohonan</div>
                <div class="stat-value">{{ $total }}</div>
            </div>
            <div class="stat-icon stat-blue">
                <i class="fa-solid fa-file-lines"></i>
            </div>
        </div>

        <div class="pembatalan-stat">
            <div>
                <div class="stat-label">Menunggu Persetujuan</div>
                <div class="stat-value">{{ $menunggu }}</div>
            </div>
            <div class="stat-icon stat-orange">
                <i class="fa-regular fa-clock"></i>
            </div>
        </div>

        <div class="pembatalan-stat">
            <div>
                <div class="stat-label">Disetujui</div>
                <div class="stat-value">{{ $disetujui }}</div>
            </div>
            <div class="stat-icon stat-green">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <div class="pembatalan-stat">
            <div>
                <div class="stat-label">Ditolak</div>
                <div class="stat-value">{{ $ditolak }}</div>
            </div>
            <div class="stat-icon stat-red">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>
        </div>

    </div>

    <div class="pembatalan-panel">

        <div class="pembatalan-panel-header">
            <h3 class="pembatalan-panel-title">Daftar Permohonan Pembatalan</h3>
            <div class="pembatalan-panel-subtitle">
                Data pengajuan pembatalan pesanan pelanggan.
            </div>
        </div>

        <form
            method="GET"
            action="{{ route('admin.pembatalan.index') }}"
            class="pembatalan-filters"
        >

            <input
                type="text"
                name="search"
                class="pembatalan-input"
                value="{{ request('search') }}"
                placeholder="Cari ID pesanan, nama, atau email..."
            >

            <select name="status" class="pembatalan-select">
                <option value="">Semua Status</option>

                <option value="menunggu"
                    @selected(request('status') === 'menunggu')>
                    Menunggu
                </option>

                <option value="disetujui"
                    @selected(request('status') === 'disetujui')>
                    Disetujui
                </option>

                <option value="ditolak"
                    @selected(request('status') === 'ditolak')>
                    Ditolak
                </option>
            </select>

            <button type="submit" class="pembatalan-btn pembatalan-btn-primary">
                <i class="fa-solid fa-magnifying-glass"></i>
                Cari
            </button>

            <a
                href="{{ route('admin.pembatalan.index') }}"
                class="pembatalan-btn pembatalan-btn-light"
                wire:navigate
            >
                <i class="fa-solid fa-rotate-left"></i>
                Reset
            </a>

        </form>

        <div class="pembatalan-table-wrap">
            <table class="pembatalan-table">

                <thead>
                    <tr>
                        <th>ID Pengajuan</th>
                        <th>Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status Pesanan</th>
                        <th>Status Pengajuan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($permohonan as $item)

                        <tr>
                            <td>
                                <span class="pembatalan-id">
                                    #{{ $item->id_pembatalan }}
                                </span>
                            </td>

                            <td>
                                <span class="pembatalan-id">
                                    #{{ $item->id_pesanan }}
                                </span>
                            </td>

                            <td>
                                <div class="pembatalan-customer">
                                    {{ $item->nama_pelanggan }}
                                </div>

                                <div class="pembatalan-email">
                                    {{ $item->email_pelanggan }}
                                </div>
                            </td>

                            <td>
                                <div class="pembatalan-date">
                                    {{ $item->tanggal_pengajuan
                                        ? \Carbon\Carbon::parse($item->tanggal_pengajuan)->format('d M Y, H:i')
                                        : '-' }}
                                </div>
                            </td>

                            <td>
                                <span class="status-pesanan">
                                    {{ str_replace('_', ' ', $item->status_pesanan) }}
                                </span>
                            </td>

                            <td>
                                <span class="pembatalan-status status-{{ $item->status_pembatalan }}">
                                    {{ ucfirst($item->status_pembatalan) }}
                                </span>
                            </td>

                            <td>
                                <a
                                    href="{{ route('admin.pembatalan.show', $item->id_pembatalan) }}"
                                    class="pembatalan-action"
                                    title="Lihat Detail"
                                    wire:navigate
                                >
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="pembatalan-empty">
                                <i class="fa-regular fa-folder-open"></i>
                                <strong>Belum Ada Permohonan</strong>
                                <div>
                                    Belum terdapat pengajuan pembatalan pesanan dari pelanggan.
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>

        <div class="pembatalan-pagination">
            {{ $permohonan->links('vendor.pagination.admin') }}
        </div>

    </div>

</div>
@endsection
