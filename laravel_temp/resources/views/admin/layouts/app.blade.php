<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @livewireStyles
    <title>@yield('title', 'Admin') | ELECTROMART</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/plugins/sweetalert2/sweetalert2.min.css') }}">

    <style>
        :root {
            --navy: #101828;
            --blue: #246bfd;
            --bg: #f5f7fb;
            --text: #182230;
            --muted: #788397;
            --border: #e8edf4;
        }

        * {
            box-sizing: border-box;
        }

        html {
            min-height: 100%;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            color: var(--text);
            background: var(--bg);
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button {
            font: inherit;
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
            width: 250px;
            height: 100vh;
            padding: 25px 16px;
            overflow-x: hidden;
            overflow-y: auto;
            color: #b8c3d5;
            background: var(--navy);
            scrollbar-width: thin;
            scrollbar-color: #394860 var(--navy);
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: #394860;
            border-radius: 10px;
        }

        .brand {
            display: flex;
            flex-shrink: 0;
            align-items: center;
            gap: 12px;
            padding: 0 10px 28px;
            color: #fff;
            font-size: 20px;
            font-weight: 800;
        }

        .brand-icon {
            display: grid;
            flex-shrink: 0;
            place-items: center;
            width: 38px;
            height: 38px;
            color: #fff;
            background: var(--blue);
            border-radius: 12px;
        }

        .brand-name span {
            color: #6da0ff;
        }

        .admin-profile {
            display: flex;
            flex-shrink: 0;
            align-items: center;
            gap: 11px;
            padding: 15px 10px;
            margin-bottom: 15px;
            border-top: 1px solid #ffffff12;
            border-bottom: 1px solid #ffffff12;
        }

        .avatar {
            display: grid;
            flex-shrink: 0;
            place-items: center;
            width: 40px;
            height: 40px;
            color: #a9c7ff;
            background: #263b59;
            border-radius: 13px;
        }

        .admin-name {
            overflow-wrap: anywhere;
            color: #fff;
            font-weight: 700;
        }

        .admin-role {
            margin-top: 4px;
            color: #8795aa;
            font-size: 12px;
        }

        .nav-label {
            padding: 15px 12px 9px;
            color: #718097;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.4px;
        }

        .nav-link {
            display: flex;
            flex-shrink: 0;
            align-items: center;
            gap: 13px;
            padding: 12px 13px;
            margin-bottom: 4px;
            color: #aebbd0;
            font-weight: 600;
            border-radius: 10px;
            transition: background .2s, color .2s;
        }

        .nav-link i {
            flex-shrink: 0;
            width: 19px;
            text-align: center;
        }

        .nav-link:hover {
            color: #fff;
            background: #ffffff0d;
        }

        .nav-link.active {
            color: #fff;
            background: var(--blue);
        }

        .sidebar-bottom {
            padding-top: 15px;
            margin-top: 15px;
            border-top: 1px solid #ffffff12;
        }

        .logout-button {
            display: flex;
            align-items: center;
            gap: 13px;
            width: 100%;
            padding: 12px 13px;
            color: #aebbd0;
            text-align: left;
            background: transparent;
            border: 0;
            border-radius: 10px;
            cursor: pointer;
            transition: background .2s, color .2s;
        }

        .logout-button i {
            flex-shrink: 0;
            width: 19px;
            text-align: center;
        }

        .logout-button:hover {
            color: #ff9a9a;
            background: #ffffff0d;
        }

        /* MAIN CONTENT */
        .main {
            min-height: 100vh;
            margin-left: 250px;
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            min-height: 76px;
            padding: 15px 34px;
            background: #fff;
            border-bottom: 1px solid var(--border);
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .breadcrumb {
            overflow-wrap: anywhere;
            color: var(--muted);
        }

        .breadcrumb strong {
            color: var(--text);
        }

        .topbar-user {
            display: flex;
            flex-shrink: 0;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .topbar-user i {
            color: var(--blue);
        }

        .content {
            width: 100%;
            max-width: 1650px;
            padding: 32px 34px 45px;
            margin: 0 auto;
        }

        /* MOBILE NAVIGATION */
        .mobile-menu {
            display: none;
            place-items: center;
            flex-shrink: 0;
            width: 36px;
            height: 36px;
            color: var(--text);
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 9px;
            cursor: pointer;
        }

        .sidebar-overlay {
            display: none;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform .25s ease;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main {
                margin-left: 0;
            }

            .topbar {
                padding: 14px 16px;
            }

            .content {
                padding: 24px 16px;
            }

            .mobile-menu {
                display: inline-grid;
            }

            .sidebar-overlay {
                position: fixed;
                inset: 0;
                z-index: 90;
                display: none;
                background: #10182880;
            }

            .sidebar-overlay.show {
                display: block;
            }

            .topbar-user {
                font-size: 12px;
            }
        }

        @media (max-width: 420px) {
            .topbar {
                gap: 8px;
            }

            .topbar-user {
                max-width: 125px;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .breadcrumb {
                font-size: 12px;
            }
        }

/* ==========================================
   ELECTROMART - PAGINATION ADMIN
========================================== */

.em-pagination {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding: 20px 23px;
    border-top: 1px solid var(--border);
    background: #fff;
}

.em-pagination-info {
    color: #788397;
    font-size: 13px;
}

.em-pagination-info strong {
    color: #182230;
    font-weight: 700;
}

.em-pagination-nav {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 6px;
}

.em-pagination-nav a {
    text-decoration: none;
}

.em-pagination-nav .page-btn,
.em-pagination-nav .page-number {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    min-width: 38px;
    height: 38px;
    padding: 0 11px;
    border: 1px solid #e8edf4;
    border-radius: 9px;
    background: #fff;
    color: #344054;
    font-size: 13px;
    font-weight: 600;
    transition: all .2s ease;
}

.em-pagination-nav .page-btn:hover,
.em-pagination-nav .page-number:hover {
    border-color: #246bfd;
    color: #246bfd;
    background: #f3f7ff;
}

.em-pagination-nav .page-number.active {
    background: #246bfd;
    border-color: #246bfd;
    color: #fff;
    cursor: default;
}

.em-pagination-nav .page-btn.disabled {
    color: #b8c0cc;
    background: #f8f9fb;
    border-color: #edf0f4;
    cursor: not-allowed;
}

.em-pagination-nav .page-dots {
    padding: 0 4px;
    color: #8792a4;
    font-size: 13px;
}

@media (max-width: 600px) {
    .em-pagination {
        flex-direction: column;
        align-items: flex-start;
        padding: 16px;
    }

    .em-pagination-nav {
        width: 100%;
        justify-content: flex-start;
        gap: 5px;
    }

    .em-pagination-nav .page-btn,
    .em-pagination-nav .page-number {
        min-width: 34px;
        height: 35px;
        padding: 0 8px;
        font-size: 12px;
    }
}

        /* ==========================================
           SWEETALERT2 - ADMIN ELECTROMART
        ========================================== */
        .em-admin-swal-popup {
            border-radius: 18px !important;
            font-family: 'DM Sans', sans-serif !important;
            padding: 28px !important;
        }

        .em-admin-swal-title {
            color: #101828 !important;
            font-size: 21px !important;
            font-weight: 800 !important;
        }

        .em-admin-swal-confirm {
            background: #246bfd !important;
            border-radius: 9px !important;
            padding: 10px 24px !important;
            font-weight: 700 !important;
        }

        .em-admin-swal-cancel {
            border-radius: 9px !important;
            padding: 10px 24px !important;
            font-weight: 700 !important;
        }

        .em-admin-swal-danger {
            background: #dc3545 !important;
            border-radius: 9px !important;
            padding: 10px 24px !important;
            font-weight: 700 !important;
        }

    </style>

    @stack('styles')
</head>

<body>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <aside class="sidebar" id="adminSidebar">
        <a href="{{ route('admin.dashboard') }}" class="brand" wire:navigate>
            <span class="brand-icon">
                <i class="fa-solid fa-laptop"></i>
            </span>

            <span class="brand-name">ELECTRO<span>MART</span></span>
        </a>

        <div class="admin-profile">
            <div class="avatar">
                <i class="fa-solid fa-user-gear"></i>
            </div>

            <div>
                <div class="admin-name">
                    {{ auth()->user()->nama ?? 'Administrator' }}
                </div>
                <div class="admin-role">Administrator</div>
            </div>
        </div>

        <div class="nav-label">MENU UTAMA</div>

        <a
            href="{{ route('admin.dashboard') }}"
            class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-gauge-high"></i>
            <span>Dashboard</span>
        </a>

        <div class="nav-label">MASTER PRODUK</div>

        <a
            href="{{ route('admin.produk.index') }}"
            class="nav-link {{ request()->routeIs('admin.produk.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-box-open"></i>
            <span>Produk</span>
        </a>

        <a
            href="{{ route('admin.kategori.index') }}"
            class="nav-link {{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-layer-group"></i>
            <span>Kategori</span>
        </a>

        <a
            href="{{ route('admin.brand.index') }}"
            class="nav-link {{ request()->routeIs('admin.brand.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-tags"></i>
            <span>Brand</span>
        </a>

        <a
            href="{{ route('admin.stok.index') }}"
            class="nav-link {{ request()->routeIs('admin.stok.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-boxes-stacked"></i>
            <span>Stok</span>
        </a>

        <a
            href="{{ route('admin.ulasan.index') }}"
            class="nav-link {{ request()->routeIs('admin.ulasan.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-star"></i>
            <span>Ulasan Produk</span>
        </a>

        <div class="nav-label">PENGADAAN BARANG</div>

        <a
            href="{{ route('admin.supplier.index') }}"
            class="nav-link {{ request()->routeIs('admin.supplier.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-people-carry-box"></i>
            <span>Supplier</span>
        </a>

        <a
            href="{{ route('admin.supplier-produk.index') }}"
            class="nav-link {{ request()->routeIs('admin.supplier-produk.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-link"></i>
            <span>Supplier Produk</span>
        </a>

        <a
            href="{{ route('admin.pembelian.index') }}"
            class="nav-link {{ request()->routeIs('admin.pembelian.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-cart-flatbed"></i>
            <span>Pembelian</span>
        </a>

        <div class="nav-label">TRANSAKSI PELANGGAN</div>

        <a
            href="{{ route('admin.user.index') }}"
            class="nav-link {{ request()->routeIs('admin.user.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-users"></i>
            <span>User</span>
        </a>

        <a
            href="{{ route('admin.alamat.index') }}"
            class="nav-link {{ request()->routeIs('admin.alamat.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-map-location-dot"></i>
            <span>Alamat Pelanggan</span>
        </a>

        {{-- Keranjang ADMIN, bukan keranjang belanja pelanggan --}}
        <a
            href="{{ route('admin.keranjang.index') }}"
            class="nav-link {{ request()->routeIs('admin.keranjang.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-cart-shopping"></i>
            <span>Keranjang</span>
        </a>

        <a
            href="{{ route('admin.pesanan.index') }}"
            class="nav-link {{ request()->routeIs('admin.pesanan.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-receipt"></i>
            <span>Pesanan</span>
        </a>

        <a
            href="{{ route('admin.pembatalan.index') }}"
            class="nav-link {{ request()->routeIs('admin.pembatalan.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-ban"></i>
            <span>Pembatalan Pesanan</span>
        </a>

        <a
            href="{{ route('admin.pembayaran.index') }}"
            class="nav-link {{ request()->routeIs('admin.pembayaran.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-money-bill-transfer"></i>
            <span>Pembayaran</span>
        </a>

        <a
            href="{{ route('admin.retur.index') }}"
            class="nav-link {{ request()->routeIs('admin.retur.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-arrow-rotate-left"></i>
            <span>Retur Produk</span>
        </a>

        <div class="nav-label">PENGIRIMAN</div>

        <a
            href="{{ route('admin.pengiriman.index') }}"
            class="nav-link {{ request()->routeIs('admin.pengiriman.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-box"></i>
            <span>Pengiriman</span>
        </a>

        <a
            href="{{ route('admin.ekspedisi.index') }}"
            class="nav-link {{ request()->routeIs('admin.ekspedisi.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-truck-fast"></i>
            <span>Ekspedisi</span>
        </a>

        <div class="nav-label">PENGATURAN PEMBAYARAN</div>

        <a
            href="{{ route('admin.bank.index') }}"
            class="nav-link {{ request()->routeIs('admin.bank.*') ? 'active' : '' }}"
            wire:navigate
        >
            <i class="fa-solid fa-building-columns"></i>
            <span>Bank</span>
        </a>

        <div class="sidebar-bottom">
            <form id="adminLogoutForm" action="{{ route('logout') }}" method="POST">
                @csrf

                <button type="submit" class="logout-button">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Keluar dari akun</span>
                </button>
            </form>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button
                    type="button"
                    class="mobile-menu"
                    id="mobileMenu"
                    aria-label="Buka menu"
                    aria-controls="adminSidebar"
                    aria-expanded="false"
                >
                    <i class="fa-solid fa-bars"></i>
                </button>

                <div class="breadcrumb">
                    Admin / <strong>@yield('breadcrumb', 'Dashboard')</strong>
                </div>
            </div>

            <div class="topbar-user">
                <i class="fa-solid fa-circle-user"></i>
                <span>{{ auth()->user()->nama ?? 'Administrator' }}</span>
            </div>
        </header>

        <div class="content">
            @yield('content')
        </div>
    </main>


<script>
(function () {
    function initAdminSidebar() {
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const menu = document.getElementById('mobileMenu');

        if (!sidebar || !overlay || !menu) return;

        // Hindari pemasangan event listener berulang.
        if (sidebar.dataset.initialized === 'true') return;
        sidebar.dataset.initialized = 'true';

        const sidebarScrollKey = 'electromart_admin_sidebar_scroll';

        // Pulihkan posisi scroll sidebar.
        try {
            const savedScroll = sessionStorage.getItem(sidebarScrollKey);

            if (savedScroll !== null) {
                sidebar.scrollTop = Number(savedScroll) || 0;
            }
        } catch (error) {
            // Abaikan jika sessionStorage tidak tersedia.
        }

        // Simpan posisi scroll sidebar.
        sidebar.addEventListener('scroll', function () {
            try {
                sessionStorage.setItem(
                    sidebarScrollKey,
                    String(sidebar.scrollTop)
                );
            } catch (error) {
                // Navigasi tetap berjalan.
            }
        });

        // Fungsi menutup sidebar mobile.
        function closeAdminSidebar() {
            sidebar.classList.remove('open');
            overlay.classList.remove('show');
            menu.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
        }

        // Fungsi membuka atau menutup sidebar.
        function toggleAdminSidebar() {
            const isOpen = sidebar.classList.toggle('open');

            overlay.classList.toggle('show', isOpen);
            menu.setAttribute('aria-expanded', String(isOpen));
            document.body.style.overflow = isOpen ? 'hidden' : '';
        }

        // Tombol menu mobile.
        menu.addEventListener('click', toggleAdminSidebar);

        // Klik overlay menutup sidebar.
        overlay.addEventListener('click', closeAdminSidebar);

        // Navigasi menu sidebar.
        sidebar.querySelectorAll('a.nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                try {
                    sessionStorage.setItem(
                        sidebarScrollKey,
                        String(sidebar.scrollTop)
                    );
                } catch (error) {
                    // Abaikan jika sessionStorage tidak tersedia.
                }

                if (window.innerWidth <= 768) {
                    closeAdminSidebar();
                }
            });
        });

        
            // Listener global hanya dipasang satu kali.
            if (!window.__electromartAdminSidebarGlobalListeners) {

                // Kembali ke tampilan desktop.
                window.addEventListener('resize', function () {
                    if (window.innerWidth > 768) {
                        const currentSidebar = document.getElementById('adminSidebar');
                        const currentOverlay = document.getElementById('sidebarOverlay');
                        const currentMenu = document.getElementById('mobileMenu');

                        if (currentSidebar) {
                            currentSidebar.classList.remove('open');
                        }

                        if (currentOverlay) {
                            currentOverlay.classList.remove('show');
                        }

                        if (currentMenu) {
                            currentMenu.setAttribute('aria-expanded', 'false');
                        }

                        document.body.style.overflow = '';
                    }
                });

                // Tombol Escape menutup sidebar.
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        const currentSidebar = document.getElementById('adminSidebar');
                        const currentOverlay = document.getElementById('sidebarOverlay');
                        const currentMenu = document.getElementById('mobileMenu');

                        if (currentSidebar) {
                            currentSidebar.classList.remove('open');
                        }

                        if (currentOverlay) {
                            currentOverlay.classList.remove('show');
                        }

                        if (currentMenu) {
                            currentMenu.setAttribute('aria-expanded', 'false');
                        }

                        document.body.style.overflow = '';
                    }
                });

                window.__electromartAdminSidebarGlobalListeners = true;
            }

    }

    // Halaman pertama.
    initAdminSidebar();

    // Navigasi SPA Livewire.
    document.addEventListener('livewire:navigated', initAdminSidebar);
})();
</script>


    {{-- SWEETALERT2 LIBRARY --}}
    <script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>

    
    {{-- NOTIFIKASI GLOBAL ADMIN --}}
    <script>
    function showAdminNotification() {
        const swalAdmin = {
            customClass: {
                popup: 'em-admin-swal-popup',
                title: 'em-admin-swal-title',
                confirmButton: 'em-admin-swal-confirm',
                cancelButton: 'em-admin-swal-cancel'
            },
            confirmButtonColor: '#246bfd'
        };

        @if (session('success'))
            Swal.fire({
                ...swalAdmin,
                title: 'Berhasil!',
                text: @json(session('success')),
                icon: 'success',
                confirmButtonText: 'Oke'
            });

        @elseif (session('error'))
            Swal.fire({
                ...swalAdmin,
                title: 'Gagal!',
                text: @json(session('error')),
                icon: 'error',
                confirmButtonText: 'Oke'
            });

        @elseif ($errors->any())
            Swal.fire({
                ...swalAdmin,
                title: 'Periksa Kembali!',
                text: @json($errors->first()),
                icon: 'warning',
                confirmButtonText: 'Oke'
            });
        @endif

  }

    // Halaman pertama.
    showAdminNotification();
    </script>

    @stack('scripts')

        {{-- KONFIRMASI LOGOUT ADMIN --}}
        <script>
        (function () {
            function initAdminLogoutConfirmation() {
                const logoutForm = document.getElementById('adminLogoutForm');

                if (!logoutForm) return;

                // Hindari event listener terpasang berulang.
                if (logoutForm.dataset.initialized === 'true') return;
                logoutForm.dataset.initialized = 'true';

                logoutForm.addEventListener('submit', function (event) {
                    event.preventDefault();

                    Swal.fire({
                        customClass: {
                            popup: 'em-admin-swal-popup',
                            title: 'em-admin-swal-title',
                            confirmButton: 'em-admin-swal-danger',
                            cancelButton: 'em-admin-swal-cancel'
                        },
                        title: 'Konfirmasi Logout',
                        text: 'Apakah kamu yakin ingin keluar dari akun admin?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Keluar',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.isConfirmed) {
                            logoutForm.submit();
                        }
                    });
                });
            }

            // Halaman pertama.
            initAdminLogoutConfirmation();

            // Navigasi SPA Livewire.
            document.addEventListener(
                'livewire:navigated',
                initAdminLogoutConfirmation
            );
        })();
        </script>

    @livewireScripts
</body>
</html>
