@extends('layouts.customer')

@section('content')

<style>
    .login-wrapper {
        min-height: auto;
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 35px 15px 50px;
        background: #f5f7fb;
    }

    .login-card {
        width: 100%;
        max-width: 460px;
        padding: 38px;
        background: #fff;
        border: 1px solid #e8edf4;
        border-radius: 18px;
        box-shadow: 0 8px 30px rgba(16, 24, 40, 0.08);
    }

    .login-heading {
        text-align: center;
        margin-bottom: 30px;
    }

    .login-heading h2 {
        color: #182230;
        font-family: inherit;
        font-size: 24px;
        font-weight: 700;
        margin: 0;
    }

    .login-heading p {
        margin: 8px 0 0;
        color: #788397;
        font-size: 13px;
    }

    .login-form-group {
        margin-bottom: 21px;
    }

    .login-form-group label {
        display: block;
        margin-bottom: 8px;
        color: #344054;
        font-size: 13px;
        font-weight: 700;
    }

    .login-form-group label .optional {
        color: #788397;
        font-weight: 400;
    }

    .login-input {
        width: 100%;
        height: 48px;
        padding: 0 14px;
        border: 1px solid #dce3ed;
        border-radius: 10px;
        outline: none;
        font-size: 14px;
        color: #182230;
        background: #fff;
        transition: .2s;
    }

    .login-input:focus {
        border-color: #246bfd;
        box-shadow: 0 0 0 3px rgba(36, 107, 253, 0.12);
    }

    .login-password-wrapper {
        position: relative;
    }

    .login-password-wrapper .login-input {
        padding-right: 48px;
    }

    .toggle-password {
        position: absolute;
        top: 50%;
        right: 14px;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: #788397;
        cursor: pointer;
        padding: 5px;
        font-size: 16px;
    }

    .toggle-password:hover {
        color: #246bfd;
    }

    .login-button {
        width: 100%;
        height: 48px;
        border: none;
        border-radius: 10px;
        background: #246bfd;
        color: #fff;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        transition: .2s;
    }

    .login-button:hover {
        background: #1558e8;
        box-shadow: 0 5px 15px rgba(36, 107, 253, 0.2);
    }

    .login-register {
        margin-top: 25px;
        text-align: center;
        color: #788397;
        font-size: 13px;
    }

    .login-register a {
        color: #246bfd;
        font-weight: 700;
        text-decoration: none;
        margin-left: 3px;
    }

    .login-register a:hover {
        color: #1558e8;
        text-decoration: underline;
    }

    .login-error {
        color: #dc3545;
        font-size: 12px;
        margin-top: 6px;
    }

    @media (max-width: 576px) {
        .login-wrapper {
            padding: 30px 15px;
        }

        .login-card {
            padding: 28px 22px;
        }

        .login-heading h2 {
            font-size: 23px;
        }
    }
</style>

<div class="login-wrapper">
    <div class="login-card">

        <div class="login-heading">
            <h2>DAFTAR ELECTROMART</h2>
            <p>Daftar sebagai pelanggan ELECTROMART.</p>
        </div>

        <form method="POST" action="{{ route('register.process') }}">
            @csrf

            <div class="login-form-group">
                <label for="nama">Nama lengkap</label>
                <input
                    id="nama"
                    name="nama"
                    type="text"
                    class="login-input"
                    value="{{ old('nama') }}"
                    maxlength="100"
                    autocomplete="name"
                    placeholder="Masukkan nama lengkap kamu"
                    required
                >

                @error('nama')
                    <div class="login-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="login-form-group">
                <label for="email">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    class="login-input"
                    value="{{ old('email') }}"
                    maxlength="100"
                    autocomplete="email"
                    placeholder="Masukkan email kamu"
                    required
                >

                @error('email')
                    <div class="login-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="login-form-group">
                <label for="no_telp">
                    Nomor telepon <span class="optional">(opsional)</span>
                </label>
                <input
                    id="no_telp"
                    name="no_telp"
                    type="text"
                    class="login-input"
                    value="{{ old('no_telp') }}"
                    maxlength="20"
                    autocomplete="tel"
                    placeholder="Contoh: 08123456789"
                >

                @error('no_telp')
                    <div class="login-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="login-form-group">
                <label for="password">Password</label>

                <div class="login-password-wrapper">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        class="login-input"
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        data-target="password"
                        aria-label="Tampilkan password"
                        title="Tampilkan password"
                    >
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>

                @error('password')
                    <div class="login-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="login-form-group">
                <label for="password_confirmation">Konfirmasi password</label>

                <div class="login-password-wrapper">
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        class="login-input"
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Ulangi password kamu"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        data-target="password_confirmation"
                        aria-label="Tampilkan password"
                        title="Tampilkan password"
                    >
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <button class="login-button" type="submit">
                <i class="fa-solid fa-user-plus me-2"></i>
                Daftar
            </button>
        </form>

        <div class="login-register">
            Sudah punya akun?
            <a href="{{ route('login') }}" wire:navigate>Masuk</a>
        </div>

    </div>
</div>
<script>
(function () {
    function initRegisterPage() {
        document.querySelectorAll('.toggle-password').forEach(function (btn) {
            // Cegah event listener terpasang berulang
            if (btn.dataset.initialized === 'true') return;

            btn.dataset.initialized = 'true';

            btn.addEventListener('click', function () {
                const input = document.getElementById(btn.dataset.target);
                const icon = btn.querySelector('i');

                if (!input || !icon) return;

                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';

                icon.classList.toggle('fa-eye', !isPassword);
                icon.classList.toggle('fa-eye-slash', isPassword);

                const label = isPassword
                    ? 'Sembunyikan password'
                    : 'Tampilkan password';

                btn.setAttribute('aria-label', label);
                btn.setAttribute('title', label);
            });
        });
    }

    document.addEventListener('DOMContentLoaded', initRegisterPage);
    document.addEventListener('livewire:navigated', initRegisterPage);
})();
</script>
@endsection