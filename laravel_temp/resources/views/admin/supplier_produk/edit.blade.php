@extends('admin.layouts.app')

@section('title', 'Edit Supplier Produk')
@section('breadcrumb', 'Edit Supplier Produk')

@push('styles')
<style>
.sp-form-page { color:#182230; }
.sp-form-heading { margin-bottom:24px; }
.sp-form-heading h2 { margin:0 0 7px;font-size:27px;font-weight:800; }
.sp-form-heading p { margin:0;color:#788397;font-size:14px; }
.sp-form-card { padding:28px;background:#fff;border:1px solid #e8edf4;border-radius:17px;box-shadow:0 3px 12px #10182808; }
.sp-form-card-header { display:flex;align-items:center;gap:14px;padding-bottom:22px;margin-bottom:25px;border-bottom:1px solid #edf0f5; }
.sp-form-icon { width:48px;height:48px;display:grid;place-items:center;flex-shrink:0;border-radius:13px;background:#edf3ff;color:#246bfd;font-size:20px; }
.sp-form-card-header h3 { margin:0 0 5px;font-size:18px;font-weight:800; }
.sp-form-card-header p { margin:0;color:#788397;font-size:13px; }
.sp-form-grid { display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px; }
.sp-form-group { min-width:0; }
.sp-form-group.full { grid-column:1/-1; }
.sp-form-label { display:block;margin-bottom:9px;color:#344054;font-size:13px;font-weight:700; }
.sp-form-control { display:block;width:100%;min-height:46px;padding:11px 14px;border:1px solid #d8e0eb;border-radius:9px;outline:none;background:#fff;color:#182230;font-family:inherit;font-size:13px; }
.sp-form-control:focus { border-color:#246bfd;box-shadow:0 0 0 3px #246bfd18; }
.sp-form-hint { display:block;margin-top:7px;color:#98a2b3;font-size:12px; }
.sp-form-error { display:block;margin-top:7px;color:#d92d20;font-size:12px; }
.sp-form-alert { margin-bottom:20px;padding:14px 17px;border:1px solid #fecdca;border-radius:10px;background:#fef3f2;color:#b42318;font-size:13px; }
.sp-form-footer { display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;margin-top:28px;padding-top:22px;border-top:1px solid #edf0f5; }
.sp-form-note { color:#788397;font-size:12px; }
.sp-form-actions { display:flex;gap:10px;flex-wrap:wrap; }
.sp-form-btn { min-height:43px;display:inline-flex;align-items:center;justify-content:center;gap:9px;padding:0 17px;border:1px solid transparent;border-radius:9px;font-family:inherit;font-size:13px;font-weight:700;text-decoration:none;cursor:pointer; }
.sp-form-primary { color:#fff;background:#246bfd; }
.sp-form-primary:hover { color:#fff;background:#1558df; }
.sp-form-secondary { color:#536176;background:#fff;border-color:#d8e0eb; }
.sp-form-secondary:hover { background:#f5f7fb; }
@media(max-width:650px) {
    .sp-form-card { padding:19px; }
    .sp-form-heading h2 { font-size:23px; }
    .sp-form-grid { grid-template-columns:1fr;gap:19px; }
    .sp-form-group.full { grid-column:auto; }
    .sp-form-actions { width:100%; }
    .sp-form-actions .sp-form-btn { flex:1; }
}
</style>
@endpush

@section('content')
<div class="sp-form-page">
    <div class="sp-form-heading">
        <h2>Edit Supplier Produk</h2>
        <p>Perbarui informasi hubungan supplier dan produk.</p>
    </div>

    @if($errors->any())
        <div class="sp-form-alert">
            <strong><i class="fa-solid fa-circle-exclamation"></i> Data belum dapat disimpan.</strong>
            <ul style="margin:8px 0 0;padding-left:22px">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="sp-form-card">
        <div class="sp-form-card-header">
            <div class="sp-form-icon"><i class="fa-solid fa-pen-to-square"></i></div>
            <div>
                <h3>Informasi Supplier Produk</h3>
                <p>Edit hubungan supplier dengan produk yang disediakan.</p>
            </div>
        </div>

        <form id="formEditSupplierProduk"
              action="{{ route('admin.supplier-produk.update', $supplierProduk->id_supplier_produk) }}"
              method="POST"
              novalidate>
            @csrf
            @method('PUT')

            <div class="sp-form-grid">
                <div class="sp-form-group">
                    <label for="id_supplier" class="sp-form-label">Supplier <span style="color:#d92d20">*</span></label>
                    <select id="id_supplier" name="id_supplier" class="sp-form-control" required>
                        <option value="">-- Pilih Supplier --</option>
                        @foreach($supplier as $item)
                            <option value="{{ $item->id_supplier }}"
                                @selected(old('id_supplier', $supplierProduk->id_supplier) == $item->id_supplier)>
                                {{ $item->nama_supplier }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_supplier') <span class="sp-form-error">{{ $message }}</span> @enderror
                </div>

                <div class="sp-form-group">
                    <label for="id_produk" class="sp-form-label">Produk <span style="color:#d92d20">*</span></label>
                    <select id="id_produk" name="id_produk" class="sp-form-control" required>
                        <option value="">-- Pilih Produk --</option>
                        @foreach($produk as $item)
                            <option value="{{ $item->id_produk }}"
                                @selected(old('id_produk', $supplierProduk->id_produk) == $item->id_produk)>
                                {{ $item->nama_produk }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_produk') <span class="sp-form-error">{{ $message }}</span> @enderror
                </div>

                <div class="sp-form-group">
                    <label for="harga_beli" class="sp-form-label">Harga Beli (Rp) <span style="color:#d92d20">*</span></label>
                    <input type="number" id="harga_beli" name="harga_beli"
                           class="sp-form-control" min="0" step="0.01"
                           value="{{ old('harga_beli', $supplierProduk->harga_beli) }}" required>
                    @error('harga_beli') <span class="sp-form-error">{{ $message }}</span> @enderror
                </div>

                <div class="sp-form-group">
                    <label for="waktu_penyediaan" class="sp-form-label">Waktu Penyediaan (Hari) <span style="color:#d92d20">*</span></label>
                    <input type="number" id="waktu_penyediaan" name="waktu_penyediaan"
                           class="sp-form-control" min="0" step="1"
                           value="{{ old('waktu_penyediaan', $supplierProduk->waktu_penyediaan) }}" required>
                    @error('waktu_penyediaan') <span class="sp-form-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="sp-form-footer">
                <div class="sp-form-note">
                    ID Relasi: <strong>#{{ $supplierProduk->id_supplier_produk }}</strong>
                </div>
                <div class="sp-form-actions">
                    <a href="{{ route('admin.supplier-produk.index') }}"
                       wire:navigate
                       class="sp-form-btn sp-form-secondary">
                        <i class="fa-solid fa-arrow-left"></i> Batal
                    </a>
                    <button type="submit" class="sp-form-btn sp-form-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    function initEditSupplierProdukPage() {
        const form = document.getElementById('formEditSupplierProduk');

        if (!form || form.dataset.initialized === 'true') return;

        form.dataset.initialized = 'true';

        form.addEventListener('submit', function (e) {
            const supplier = form.querySelector('[name="id_supplier"]');
            const produk = form.querySelector('[name="id_produk"]');
            const hargaBeli = form.querySelector('[name="harga_beli"]');
            const waktuPenyediaan = form.querySelector('[name="waktu_penyediaan"]');

            let pesan = '';
            let fieldInvalid = null;

            if (!supplier.value) {
                pesan = 'Silakan pilih supplier terlebih dahulu.';
                fieldInvalid = supplier;
            } else if (!produk.value) {
                pesan = 'Silakan pilih produk terlebih dahulu.';
                fieldInvalid = produk;
            } else if (!hargaBeli.value.trim()) {
                pesan = 'Harga beli wajib diisi.';
                fieldInvalid = hargaBeli;
            } else if (!hargaBeli.checkValidity()) {
                pesan = 'Harga beli harus berupa angka yang valid dan tidak boleh negatif.';
                fieldInvalid = hargaBeli;
            } else if (!waktuPenyediaan.value.trim()) {
                pesan = 'Waktu penyediaan wajib diisi.';
                fieldInvalid = waktuPenyediaan;
            } else if (!waktuPenyediaan.checkValidity()) {
                pesan = 'Waktu penyediaan harus berupa bilangan bulat dan tidak boleh negatif.';
                fieldInvalid = waktuPenyediaan;
            }

            if (pesan) {
                e.preventDefault();

                Swal.fire({
                    title: 'Data belum lengkap!',
                    text: pesan,
                    icon: 'warning',
                    confirmButtonText: 'Mengerti',
                    buttonsStyling: true,
                    confirmButtonColor: '#246bfd',
                    customClass: {
                        popup: 'em-admin-swal-popup',
                        title: 'em-admin-swal-title'
                    }
                }).then(() => {
                    if (fieldInvalid) {
                        fieldInvalid.focus();
                    }
                });
            }
        });
    }

    document.addEventListener('DOMContentLoaded', initEditSupplierProdukPage);
    document.addEventListener('livewire:navigated', initEditSupplierProdukPage);
})();
</script>
@endpush
