@extends('layouts.customer')

@section('content')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

    .em-account {
        --blue: #2563eb;
        --blue-dark: #1d4ed8;
        --navy: #0b1b3a;
        --ink: #14213d;
        --text: #3b4a63;
        --muted: #6b7a90;
        --line: #e6ebf3;
        --soft: #eef4ff;
        --sky: #38bdf8;
        --red: #d14343;

        position: relative;
        background:
            radial-gradient(900px 340px at 85% -80px, rgba(37, 99, 235, .10), transparent 70%),
            radial-gradient(700px 300px at 0% 0%, rgba(56, 189, 248, .08), transparent 70%),
            #f4f7fc;
        color: var(--ink);
        padding: 28px 0 48px;
        min-height: 70vh;
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
        font-size: 15px;
        line-height: 1.55;
        -webkit-font-smoothing: antialiased;
    }
    .em-account *, .em-account *::before, .em-account *::after { box-sizing: border-box; }
    .em-account h1, .em-account h2, .em-account p { margin: 0; }
    .em-account a { text-decoration: none; }
    .em-account :focus-visible { outline: 3px solid var(--sky); outline-offset: 3px; }
    .em-account .em-wrap { width: min(960px, calc(100% - 32px)); margin: 0 auto; }

    /* ================= HERO ================= */
    .em-account .em-hero {
        position: relative; overflow: hidden;
        display: flex; align-items: center; gap: 20px;
        padding: 28px 32px; margin-bottom: 18px;
        border-radius: 22px; color: #fff;
        background:
            radial-gradient(circle at 1px 1px, rgba(255,255,255,.10) 1px, transparent 0) 0 0 / 20px 20px,
            linear-gradient(120deg, #0b1b3a 0%, #1e40af 55%, #2563eb 100%);
        box-shadow: 0 24px 48px rgba(30, 64, 175, .26);
    }
    .em-account .em-hero::before,
    .em-account .em-hero::after { content: ""; position: absolute; border-radius: 50%; pointer-events: none; }
    .em-account .em-hero::before { width: 320px; height: 320px; right: -90px; top: -150px; background: rgba(255,255,255,.08); }
    .em-account .em-hero::after  { width: 190px; height: 190px; right: 150px; bottom: -120px; background: rgba(56,189,248,.20); }

    .em-account .em-avatar {
        position: relative; z-index: 1; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center;
        width: 76px; height: 76px; border-radius: 24px;
        background: #fff; color: var(--blue-dark);
        font-size: 32px; font-weight: 800;
        box-shadow: 0 0 0 7px rgba(255,255,255,.18), 0 14px 28px rgba(0,0,0,.25);
    }
    .em-account .em-hero-text { position: relative; z-index: 1; min-width: 0; }
    .em-account .em-hero h1 {
        margin-bottom: 4px; color: #fff;
        font-size: 26px; font-weight: 800; line-height: 1.25; letter-spacing: -.01em;
        overflow-wrap: anywhere;
    }
    .em-account .em-hero p { color: rgba(255,255,255,.80); font-size: 14.5px; overflow-wrap: anywhere; }

    /* ================= KARTU ================= */
    .em-account .em-card {
        overflow: hidden; margin-bottom: 16px;
        border: 1px solid var(--line); border-radius: 20px; background: #fff;
        box-shadow: 0 1px 2px rgba(20,33,61,.04), 0 12px 32px rgba(20,33,61,.06);
    }
    .em-account .em-card-head {
        display: flex; align-items: center; gap: 14px;
        padding: 15px 22px; border-bottom: 1px solid var(--line);
        background: linear-gradient(180deg, #fbfcff 0%, #ffffff 100%);
    }
    .em-account .em-card-head h2 { color: var(--navy); font-size: 16px; font-weight: 800; letter-spacing: -.005em; }

    .em-account .em-ico {
        display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
        width: 38px; height: 38px; border-radius: 12px;
        background: var(--soft); color: var(--blue); font-size: 16px;
    }
    .em-account .em-ico.danger { background: #ffeceb; color: var(--red); }

    .em-account .em-card-body { padding: 20px 22px; }
    .em-account .em-card-body > p { margin-bottom: 14px; color: var(--muted); font-size: 14px; line-height: 1.6; }

    /* ================= DATA PROFIL ================= */
    .em-account .em-fields { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 18px; }
    .em-account .em-field {
        min-width: 0; padding: 14px 16px;
        border: 1px solid var(--line); border-radius: 16px; background: #f8faff;
        transition: border-color .2s ease, background .2s ease;
    }
    .em-account .em-field:hover { border-color: #c9d8f5; background: #f3f7ff; }
    .em-account .em-field small {
        display: flex; align-items: center; gap: 8px; margin-bottom: 6px;
        color: #7d8aa0; font-size: 12.5px; font-weight: 600;
    }
    .em-account .em-field small i {
        display: inline-flex; align-items: center; justify-content: center;
        width: 26px; height: 26px; border-radius: 8px;
        background: #fff; color: var(--blue); font-size: 12px;
        box-shadow: 0 1px 2px rgba(20,33,61,.08);
    }
    .em-account .em-field strong { display: block; color: var(--navy); font-size: 15px; font-weight: 700; overflow-wrap: anywhere; }
    .em-account .em-field strong.empty { color: #9aa6b8; font-weight: 500; }

    /* ================= TOMBOL ================= */
    .em-account .em-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 9px;
        padding: 11px 20px; border: 1.5px solid transparent; border-radius: 12px;
        font: inherit; font-size: 13.5px; font-weight: 700; line-height: 1.2; white-space: nowrap;
        cursor: pointer; transition: transform .2s ease, box-shadow .2s ease, background .2s ease, color .2s ease, border-color .2s ease;
    }
    .em-account .em-btn.primary { background: linear-gradient(120deg, #1d4ed8, #2563eb); color: #fff; box-shadow: 0 10px 20px rgba(37,99,235,.26); }
    .em-account .em-btn.primary:hover { transform: translateY(-2px); box-shadow: 0 14px 26px rgba(37,99,235,.32); color: #fff; }
    .em-account .em-btn.outline { background: #fff; border-color: var(--blue); color: var(--blue); }
    .em-account .em-btn.outline:hover { background: var(--blue); color: #fff; }
    .em-account .em-btn.danger { background: #fff; border-color: #f0b8b4; color: #c23a3a; }
    .em-account .em-btn.danger:hover { background: var(--red); border-color: var(--red); color: #fff; }

    /* ================= PINTASAN ================= */
    .em-account .em-shortcuts { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; margin-bottom: 16px; }
    .em-account .em-shortcut {
        display: flex; align-items: center; gap: 14px; padding: 15px 18px;
        border: 1px solid var(--line); border-radius: 18px; background: #fff;
        color: var(--navy);
        box-shadow: 0 1px 2px rgba(20,33,61,.04), 0 10px 26px rgba(20,33,61,.05);
        transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
    }
    .em-account .em-shortcut:hover {
        border-color: #b4c9f5; color: var(--navy);
        box-shadow: 0 16px 34px rgba(37,99,235,.14);
        transform: translateY(-3px);
    }
    .em-account .em-shortcut .em-ico {
        width: 46px; height: 46px; border-radius: 14px; font-size: 18px;
        background: linear-gradient(135deg, #0b1b3a, #1e40af); color: var(--sky);
    }
    .em-account .em-shortcut b { display: block; font-size: 15px; font-weight: 800; }
    .em-account .em-shortcut span.em-sub { display: block; margin-top: 2px; color: var(--muted); font-size: 12.5px; }
    .em-account .em-shortcut .chev {
        display: inline-flex; align-items: center; justify-content: center;
        width: 30px; height: 30px; margin-left: auto; border-radius: 50%;
        background: var(--soft); color: var(--blue); font-size: 11px;
        transition: background .2s ease, color .2s ease, transform .2s ease;
    }
    .em-account .em-shortcut:hover .chev { background: var(--blue); color: #fff; transform: translateX(3px); }

    /* ================= ALAMAT + KEAMANAN ================= */
    .em-account .em-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .em-account .em-grid .em-card { margin-bottom: 0; display: flex; flex-direction: column; }
    .em-account .em-grid .em-card-body { flex: 1; display: flex; flex-direction: column; align-items: flex-start; }
    .em-account .em-grid .em-card-body > p { flex: 1; }

    /* ================= LOGOUT (di hero) ================= */
    .em-account .em-hero-logout { position: relative; z-index: 1; margin: 0 0 0 auto; align-self: flex-start; }
    .em-account .em-logout-btn {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 10px 18px; border: 1.5px solid #ef4444; border-radius: 11px;
        background: #ef4444; color: #fff;
        font: inherit; font-size: 13px; font-weight: 700; line-height: 1.2;
        box-shadow: 0 8px 18px rgba(239,68,68,.35);
        cursor: pointer;
        transition: background .2s ease, border-color .2s ease, transform .2s ease;
    }
    .em-account .em-logout-btn:hover { background: #dc2626; border-color: #dc2626; transform: translateY(-1px); }

    /* ================= SWEETALERT ================= */
    .em-swal-popup { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; border-radius: 22px; }
    .em-swal-confirm { border-radius: 11px !important; font-weight: 700 !important; }

    /* ================= RESPONSIF ================= */
    @media (max-width: 860px) {
        .em-account .em-fields { grid-template-columns: 1fr; }
    }
    @media (max-width: 760px) {
        .em-account { padding: 16px 0 36px; }
        .em-account .em-hero { flex-direction: column; align-items: flex-start; gap: 14px; padding: 22px 20px; border-radius: 20px; }
        .em-account .em-avatar { width: 62px; height: 62px; border-radius: 20px; font-size: 26px; }
        .em-account .em-hero h1 { font-size: 21px; }
        .em-account .em-grid, .em-account .em-shortcuts { grid-template-columns: 1fr; }
        .em-account .em-card-head { padding: 14px 18px; }
        .em-account .em-card-body { padding: 16px 18px; }
        .em-account .em-hero-logout { margin: 0; align-self: stretch; }
        .em-account .em-logout-btn { width: 100%; justify-content: center; }
        .em-account .em-btn { width: 100%; }
    }
    @media (prefers-reduced-motion: reduce) {
        .em-account * { transition: none !important; }
    }
</style>

<div class="em-account em-account-page">
    <div class="em-wrap">

        {{-- HERO PROFIL --}}
        <header class="em-hero">
            <div class="em-avatar">{{ mb_strtoupper(mb_substr($user->nama, 0, 1)) }}</div>

            <div class="em-hero-text">
                <h1>Halo, {{ $user->nama }}!</h1>
                <p>Kelola informasi akun kamu di sini.</p>
            </div>

            <form method="POST" action="{{ route('logout') }}" id="logout-form" class="em-hero-logout">
                @csrf
                <button type="submit" class="em-logout-btn">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </button>
            </form>
        </header>

        {{-- PROFIL SAYA --}}
        <section class="em-card">
            <div class="em-card-head">
                <span class="em-ico"><i class="fa-solid fa-user"></i></span>
                <div>
                    <h2>Profil Saya</h2>
                </div>
            </div>

            <div class="em-card-body">
                <div class="em-fields">
                    <div class="em-field">
                        <small><i class="fa-solid fa-id-card"></i> Nama lengkap</small>
                        <strong>{{ $user->nama }}</strong>
                    </div>

                    <div class="em-field">
                        <small><i class="fa-solid fa-envelope"></i> Email</small>
                        <strong>{{ $user->email }}</strong>
                    </div>

                    <div class="em-field">
                        <small><i class="fa-solid fa-phone"></i> Nomor telepon</small>
                        @if ($user->no_telp)
                            <strong>{{ $user->no_telp }}</strong>
                        @else
                            <strong class="empty">Belum diisi</strong>
                        @endif
                    </div>
                </div>

                <a href="{{ route('account.edit') }}" class="em-btn primary" wire:navigate>
                    <i class="fa-solid fa-user-pen"></i> Edit Profil
                </a>
            </div>
        </section>

        {{-- PINTASAN --}}
        <div class="em-shortcuts">
            <a href="{{ route('pesanan-saya.index') }}" class="em-shortcut" wire:navigate>
                <span class="em-ico"><i class="fa-solid fa-receipt"></i></span>
                <div>
                    <b>Pesanan Saya</b>
                    <span class="em-sub">Status dan riwayat belanja</span>
                </div>
                <span class="chev"><i class="fa-solid fa-chevron-right"></i></span>
            </a>

            <a href="{{ route('alamat.index') }}" class="em-shortcut" wire:navigate>
                <span class="em-ico"><i class="fa-solid fa-location-dot"></i></span>
                <div>
                    <b>Alamat Pengiriman</b>
                    <span class="em-sub">Alamat tujuan pesanan</span>
                </div>
                <span class="chev"><i class="fa-solid fa-chevron-right"></i></span>
            </a>
        </div>

        <div class="em-grid">

            {{-- ALAMAT PENGIRIMAN --}}
            <section class="em-card">
                <div class="em-card-head">
                    <span class="em-ico"><i class="fa-solid fa-map-location-dot"></i></span>
                    <div>
                        <h2>Alamat Pengiriman</h2>
                    </div>
                </div>

                <div class="em-card-body">
                    <p>Kelola alamat tujuan pengiriman.</p>

                    <a href="{{ route('alamat.index') }}" class="em-btn primary" wire:navigate>
                        <i class="fa-solid fa-map-location-dot"></i> Kelola Alamat
                    </a>
                </div>
            </section>

            {{-- KEAMANAN AKUN --}}
            <section class="em-card">
                <div class="em-card-head">
                    <span class="em-ico"><i class="fa-solid fa-shield-halved"></i></span>
                    <div>
                        <h2>Keamanan Akun</h2>
                    </div>
                </div>

                <div class="em-card-body">
                    <p>Ubah password secara berkala.</p>

                    <a href="{{ route('password.edit') }}" class="em-btn outline" wire:navigate>
                        <i class="fa-solid fa-key"></i> Ganti Password
                    </a>
                </div>
            </section>

        </div>


    </div>
</div>

{{-- DATA NOTIFIKASI: dibaca oleh JavaScript lewat atribut data-* --}}
<div id="flash-data"
     data-success="{{ session('success') }}"
     data-error="{{ session('error') }}"
     data-validation="{{ $errors->first() }}"
     hidden></div>

{{-- SCRIPT PROFIL AKUN --}}
@push('scripts')
<script>
    function initAccountPage() {
        const page = document.querySelector('.em-account-page');

        if (!page || page.dataset.initialized === 'true') {
            return;
        }

        page.dataset.initialized = 'true';

        const flashEl = document.getElementById('flash-data');

        const flash = {
            success: flashEl ? flashEl.dataset.success : '',
            error: flashEl ? flashEl.dataset.error : '',
            validation: flashEl ? flashEl.dataset.validation : ''
        };

        const swalBase = {
            confirmButtonText: 'Oke',
            confirmButtonColor: '#2563eb',
            customClass: {
                popup: 'em-swal-popup',
                confirmButton: 'em-swal-confirm'
            }
        };

        if (flash.success) {
            Swal.fire({
                ...swalBase,
                title: 'Berhasil!',
                text: flash.success,
                icon: 'success'
            });
        } else if (flash.error) {
            Swal.fire({
                ...swalBase,
                title: 'Gagal!',
                text: flash.error,
                icon: 'error'
            });
        } else if (flash.validation) {
            Swal.fire({
                ...swalBase,
                title: 'Periksa Kembali!',
                text: flash.validation,
                icon: 'warning'
            });
        }

        const logoutForm = page.querySelector('#logout-form');

        if (logoutForm) {
            logoutForm.addEventListener('submit', function (event) {
                event.preventDefault();

                Swal.fire({
                    title: 'Yakin ingin logout?',
                    text: 'Kamu akan keluar dari akun ELECTROMART.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Logout',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    reverseButtons: true,
                    customClass: {
                        popup: 'em-swal-popup'
                    }
                }).then(function (result) {
                    if (result.isConfirmed) {
                        logoutForm.submit();
                    }
                });
            });
        }
    }

    initAccountPage();

    if (!window.emAccountNavigationInitialized) {
        window.emAccountNavigationInitialized = true;
        document.addEventListener('livewire:navigated', initAccountPage);
    }
</script>
@endpush
@endsection