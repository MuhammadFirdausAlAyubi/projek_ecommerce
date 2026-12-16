@extends('layouts.customer')

@section('content')
@include('partials.em-ui')

<div class="container py-5 retur-page" style="max-width: 850px">

    {{-- HEADER --}}
    <div class="em-hero mb-4">
        <h1 class="h2 mb-2">Pengajuan Retur Produk</h1>
        <p class="mb-0">
            Ajukan pengembalian produk dari pesanan ELECTROMART kamu.
        </p>
    </div>

    {{-- INFORMASI PESANAN --}}
    <div class="em-card mb-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-3">
                <span class="em-icon-chip">
                    <i class="fa-solid fa-receipt"></i>
                </span>

                <div>
                    <div class="text-muted small">Nomor Pesanan</div>
                    <h2 class="h5 mb-1">
                        #{{ $pesanan->id_pesanan }}
                    </h2>
                    <div class="small text-muted">
                        Pilih produk yang ingin kamu ajukan untuk retur.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ERROR VALIDASI --}}
    @if ($errors->any())
        <div class="em-alert em-alert-danger mb-4">
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                <strong>Periksa kembali data pengajuan kamu:</strong>

                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- FORM RETUR --}}
    <div class="em-card">
        <div class="card-body p-4">

            <form
                action="{{ route('pesanan-saya.retur.store', $pesanan->id_pesanan) }}"
                method="POST"
                enctype="multipart/form-data"
                class="em-form"
            >
                @csrf

                {{-- PILIH PRODUK --}}
                <div class="em-section-title mb-3">
                    <span class="em-icon-chip">
                        <i class="fa-solid fa-box-open"></i>
                    </span>
                    <h2>Produk yang Diretur</h2>
                </div>

                <div class="retur-product-list mb-4">
                    @forelse ($pesanan->detailPesanan as $detail)
                        @php
                            $jumlahSudahDiretur = $detail->returProduk
                                ->whereIn('status_retur', [
                                    'diajukan',
                                    'disetujui',
                                    'selesai',
                                ])
                                ->sum('jumlah_retur');

                            $sisaJumlah = max(
                                0,
                                (int) $detail->jumlah - (int) $jumlahSudahDiretur
                            );
                        @endphp

                        <label
                            class="retur-product-option {{ $sisaJumlah < 1 ? 'retur-disabled' : '' }}"
                            for="detail-{{ $detail->id_detail_pesanan }}"
                        >
                            <input
                                type="radio"
                                id="detail-{{ $detail->id_detail_pesanan }}"
                                name="id_detail_pesanan"
                                value="{{ $detail->id_detail_pesanan }}"
                                @checked(
                                    (string) old('id_detail_pesanan') ===
                                    (string) $detail->id_detail_pesanan
                                )
                                @disabled($sisaJumlah < 1)
                                required
                            >

                            <div class="retur-product-image">
                                @if ($detail->produk && $detail->produk->gambar)
                                    <img
                                        src="{{ asset('storage/' . $detail->produk->gambar) }}"
                                        alt="{{ $detail->produk->nama_produk }}"
                                    >
                                @else
                                    <i class="fa-solid fa-box"></i>
                                @endif
                            </div>

                            <div class="retur-product-info">
                                <strong>
                                    {{ $detail->produk->nama_produk ?? 'Produk tidak tersedia' }}
                                </strong>

                                <span>
                                    Jumlah dibeli:
                                    {{ $detail->jumlah }}
                                </span>

                                <span>
                                    Sisa yang dapat diretur:
                                    {{ $sisaJumlah }}
                                </span>

                                @if ($sisaJumlah < 1)
                                    <small class="retur-warning">
                                        Produk sudah tidak memiliki sisa jumlah retur.
                                    </small>
                                @endif
                            </div>

                            <span class="retur-radio-indicator">
                                <i class="fa-solid fa-check"></i>
                            </span>
                        </label>
                    @empty
                        <div class="text-muted py-3">
                            Tidak ada detail produk pada pesanan ini.
                        </div>
                    @endforelse
                </div>

                @error('id_detail_pesanan')
                    <div class="retur-field-error">{{ $message }}</div>
                @enderror

                <hr class="my-4">

                {{-- JUMLAH RETUR --}}
                <div class="em-section-title mb-3">
                    <span class="em-icon-chip">
                        <i class="fa-solid fa-calculator"></i>
                    </span>
                    <h2>Jumlah Retur</h2>
                </div>

                <div class="mb-4">
                    <label for="jumlah_retur" class="form-label">
                        Jumlah produk yang ingin diretur
                    </label>

                    <div class="em-ic">
                        <i class="fa-solid fa-hashtag"></i>
                        <input
                            type="number"
                            id="jumlah_retur"
                            name="jumlah_retur"
                            class="form-control"
                            value="{{ old('jumlah_retur', 1) }}"
                            min="1"
                            required
                        >
                    </div>

                    <small class="text-muted d-block mt-2">
                        Jumlah retur tidak boleh melebihi sisa produk yang tersedia.
                    </small>

                    @error('jumlah_retur')
                        <div class="retur-field-error">{{ $message }}</div>
                    @enderror
                </div>

                <hr class="my-4">

                {{-- ALASAN RETUR --}}
                <div class="em-section-title mb-3">
                    <span class="em-icon-chip">
                        <i class="fa-solid fa-comment-dots"></i>
                    </span>
                    <h2>Alasan Pengajuan</h2>
                </div>

                <div class="mb-4">
                    <label for="alasan" class="form-label">
                        Jelaskan alasan retur
                    </label>

                    <textarea
                        id="alasan"
                        name="alasan"
                        class="form-control"
                        rows="5"
                        minlength="10"
                        maxlength="5000"
                        placeholder="Contoh: Produk yang diterima mengalami kerusakan..."
                        required
                    >{{ old('alasan') }}</textarea>

                    <small class="text-muted d-block mt-2">
                        Tuliskan alasan dengan jelas, minimal 10 karakter.
                    </small>

                    @error('alasan')
                        <div class="retur-field-error">{{ $message }}</div>
                    @enderror
                </div>

                <hr class="my-4">

                {{-- BUKTI FOTO DAN VIDEO --}}
                <div class="em-section-title mb-3">
                    <span class="em-icon-chip">
                        <i class="fa-solid fa-camera"></i>
                    </span>
                    <h2>Bukti Foto / Video</h2>
                </div>

                <div class="mb-4">

                    <label for="bukti_retur" class="form-label">
                        Unggah bukti kondisi produk
                    </label>

                    <div class="retur-upload-box">
                        <input
                            type="file"
                            id="bukti_retur"
                            name="bukti_retur[]"
                            class="retur-file-input"
                            accept=".jpg,.jpeg,.png,.webp,.mp4,.mov,.webm,image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"
                            multiple
                            required
                        >

                        <label
                            for="bukti_retur"
                            class="retur-upload-label"
                        >
                            <span class="retur-upload-icon">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                            </span>

                            <strong>Pilih Foto atau Video</strong>

                            <span>
                                Klik untuk memilih file dari perangkat kamu
                            </span>

                            <small>
                                Maksimal 5 file, masing-masing 20 MB
                            </small>
                        </label>
                    </div>

                    <div class="retur-file-info mt-3">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>
                            Format yang didukung: JPG, JPEG, PNG, WEBP,
                            MP4, MOV, dan WEBM.
                        </span>
                    </div>

                    {{-- PREVIEW FILE --}}
                    <div
                        id="returPreviewContainer"
                        class="retur-preview-container mt-3"
                        hidden
                    >
                        <div class="retur-preview-heading">
                            <strong>
                                <i class="fa-solid fa-images me-1"></i>
                                Bukti yang Dipilih
                            </strong>

                            <span id="returFileCount">0 file</span>
                        </div>

                        <div
                            id="returPreviewList"
                            class="retur-preview-list"
                        ></div>
                    </div>

                    @error('bukti_retur')
                        <div class="retur-field-error">{{ $message }}</div>
                    @enderror

                    @error('bukti_retur.*')
                        <div class="retur-field-error">{{ $message }}</div>
                    @enderror
                </div>

                {{-- CATATAN --}}
                <div class="retur-info-note mb-4">
                    <i class="fa-solid fa-circle-info"></i>

                    <div>
                        <strong>Informasi Pengajuan</strong>

                        <p class="mb-0">
                            Setelah dikirim, pengajuan akan diperiksa oleh admin.
                            Pastikan foto atau video menunjukkan kondisi produk
                            yang ingin diretur. Pengajuan belum berarti retur disetujui.
                            Jika disetujui, barang pengganti akan berupa produk
                            dan varian yang sama dengan pesanan awal.
                        </p>
                    </div>
                </div>

                {{-- TOMBOL --}}
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="em-btn-primary">
                        <i class="fa-solid fa-paper-plane"></i>
                        Kirim Pengajuan
                    </button>

                    <a
                        href="{{ route('pesanan-saya.show', $pesanan->id_pesanan) }}"
                        class="em-btn-ghost"
                        wire:navigate
                    >
                        <i class="fa-solid fa-arrow-left"></i>
                        Kembali
                    </a>
                </div>

            </form>
        </div>
    </div>
</div>

<style>
    .retur-page {
        color: var(--em-text, #202124);
    }

    .retur-product-list {
        display: grid;
        gap: 12px;
    }

    .retur-product-option {
        position: relative;
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 16px;
        border: 1px solid var(--em-border, #e5e7eb);
        border-radius: 12px;
        background: var(--em-card-bg, #fff);
        cursor: pointer;
        transition: border-color .2s, background .2s, box-shadow .2s;
    }

    .retur-product-option:hover {
        border-color: var(--em-primary, #2563eb);
    }

    .retur-product-option:has(input:checked) {
        border-color: var(--em-primary, #2563eb);
        background: var(--em-primary-soft, #eff6ff);
        box-shadow: 0 0 0 2px rgba(37, 99, 235, .07);
    }

    .retur-product-option input[type="radio"] {
        width: 17px;
        height: 17px;
        flex-shrink: 0;
        accent-color: var(--em-primary, #2563eb);
    }

    .retur-product-image {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 76px;
        height: 76px;
        flex-shrink: 0;
        overflow: hidden;
        border-radius: 10px;
        background: var(--em-surface, #f3f4f6);
        color: var(--em-muted, #6b7280);
        font-size: 25px;
    }

    .retur-product-image img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .retur-product-info {
        display: flex;
        flex: 1;
        flex-direction: column;
        gap: 5px;
        min-width: 0;
    }

    .retur-product-info strong {
        font-size: 14px;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .retur-product-info span {
        color: var(--em-muted, #6b7280);
        font-size: 12px;
    }

    .retur-product-info .retur-warning {
        color: #b45309;
        font-size: 12px;
    }

    .retur-radio-indicator {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 27px;
        height: 27px;
        flex-shrink: 0;
        border-radius: 50%;
        background: var(--em-primary, #2563eb);
        color: #fff;
        font-size: 12px;
        opacity: 0;
        transform: scale(.8);
        transition: .2s;
    }

    .retur-product-option:has(input:checked) .retur-radio-indicator {
        opacity: 1;
        transform: scale(1);
    }

    .retur-product-option.retur-disabled {
        cursor: not-allowed;
        opacity: .65;
        background: var(--em-surface, #f9fafb);
    }

    /* INFORMASI */
    .retur-info-note {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 16px;
        border: 1px solid var(--em-border, #dbeafe);
        border-radius: 10px;
        background: var(--em-primary-soft, #eff6ff);
        color: var(--em-text, #1e40af);
    }

    .retur-info-note > i {
        margin-top: 3px;
        font-size: 17px;
    }

    .retur-info-note strong {
        display: block;
        margin-bottom: 5px;
        font-size: 13px;
    }

    .retur-info-note p {
        font-size: 13px;
        line-height: 1.7;
    }

    /* UPLOAD */
    .retur-upload-box {
        position: relative;
        border: 2px dashed var(--em-border, #d1d5db);
        border-radius: 13px;
        background: var(--em-surface, #f9fafb);
        transition: .2s;
    }

    .retur-upload-box:hover {
        border-color: var(--em-primary, #2563eb);
        background: var(--em-primary-soft, #eff6ff);
    }

    .retur-file-input {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
    }

    .retur-upload-label {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 30px 15px;
        margin: 0;
        cursor: pointer;
        text-align: center;
    }

    .retur-upload-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 55px;
        height: 55px;
        margin-bottom: 5px;
        border-radius: 14px;
        background: var(--em-primary-soft, #eff6ff);
        color: var(--em-primary, #2563eb);
        font-size: 23px;
    }

    .retur-upload-label strong {
        color: var(--em-text, #202124);
        font-size: 15px;
    }

    .retur-upload-label span:not(.retur-upload-icon) {
        color: var(--em-muted, #6b7280);
        font-size: 13px;
    }

    .retur-upload-label small {
        color: var(--em-muted, #6b7280);
        font-size: 12px;
    }

    .retur-file-info {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        color: var(--em-muted, #6b7280);
        font-size: 12px;
        line-height: 1.6;
    }

    .retur-file-info i {
        margin-top: 3px;
        color: var(--em-primary, #2563eb);
    }

    /* PREVIEW */
    .retur-preview-container {
        padding: 15px;
        border: 1px solid var(--em-border, #e5e7eb);
        border-radius: 12px;
        background: var(--em-card-bg, #fff);
    }

    .retur-preview-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 13px;
        color: var(--em-text, #202124);
        font-size: 13px;
    }

    .retur-preview-heading span {
        color: var(--em-muted, #6b7280);
        font-size: 12px;
    }

    .retur-preview-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(125px, 1fr));
        gap: 12px;
    }

    .retur-preview-item {
        position: relative;
        min-width: 0;
        overflow: hidden;
        border: 1px solid var(--em-border, #e5e7eb);
        border-radius: 10px;
        background: var(--em-surface, #f9fafb);
    }

    .retur-preview-media {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 115px;
        overflow: hidden;
        background: var(--em-surface, #f3f4f6);
    }

    .retur-preview-media img,
    .retur-preview-media video {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .retur-preview-media i {
        color: var(--em-primary, #2563eb);
        font-size: 32px;
    }

    .retur-preview-name {
        display: block;
        padding: 8px;
        overflow: hidden;
        color: var(--em-text, #202124);
        font-size: 11px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .retur-field-error {
        margin-top: 6px;
        color: #dc2626;
        font-size: 13px;
    }

    /* RESPONSIVE */
    @media (max-width: 576px) {
        .retur-product-option {
            gap: 10px;
            padding: 12px;
        }

        .retur-product-image {
            width: 58px;
            height: 58px;
            font-size: 21px;
        }

        .retur-radio-indicator {
            width: 23px;
            height: 23px;
        }

        .retur-page .card-body {
            padding: 20px !important;
        }

        .retur-upload-label {
            padding: 24px 12px;
        }

        .retur-preview-list {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
</style>

<script>
(function () {
    function initReturFilePreview() {
        const input = document.getElementById('bukti_retur');
        const container = document.getElementById('returPreviewContainer');
        const previewList = document.getElementById('returPreviewList');
        const fileCount = document.getElementById('returFileCount');

        if (!input || !container || !previewList || !fileCount) {
            return;
        }

        if (input.dataset.initialized === 'true') {
            return;
        }

        input.dataset.initialized = 'true';

        input.addEventListener('change', function () {
            previewList.innerHTML = '';

            const files = Array.from(input.files || []);

            if (files.length === 0) {
                container.hidden = true;
                return;
            }

            if (files.length > 5) {
                alert('Maksimal pilih lima file bukti retur.');

                input.value = '';
                container.hidden = true;
                return;
            }

            const maxSize = 20 * 1024 * 1024;
            const allowedTypes = [
                'image/jpeg',
                'image/png',
                'image/webp',
                'video/mp4',
                'video/quicktime',
                'video/webm'
            ];

            const invalidFile = files.find(function (file) {
                return !allowedTypes.includes(file.type) ||
                    file.size > maxSize;
            });

            if (invalidFile) {
                alert(
                    'Periksa kembali file yang dipilih. ' +
                    'Format harus JPG, PNG, WEBP, MP4, MOV, atau WEBM ' +
                    'dengan ukuran maksimal 20 MB per file.'
                );

                input.value = '';
                container.hidden = true;
                return;
            }

            fileCount.textContent = files.length + ' file';
            container.hidden = false;

            files.forEach(function (file) {
                const item = document.createElement('div');
                item.className = 'retur-preview-item';

                const media = document.createElement('div');
                media.className = 'retur-preview-media';

                const objectUrl = URL.createObjectURL(file);

                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.src = objectUrl;
                    img.alt = 'Preview bukti retur';

                    media.appendChild(img);
                } else {
                    const video = document.createElement('video');
                    video.src = objectUrl;
                    video.controls = true;
                    video.preload = 'metadata';

                    media.appendChild(video);
                }

                const name = document.createElement('span');
                name.className = 'retur-preview-name';
                name.textContent = file.name;
                name.title = file.name;

                item.appendChild(media);
                item.appendChild(name);

                previewList.appendChild(item);
            });
        });
    }

    initReturFilePreview();

    document.addEventListener(
        'livewire:navigated',
        initReturFilePreview
    );
})();
</script>

@endsection
