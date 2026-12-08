<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    // MENAMPILKAN LOGIN
    public function showLogin()
    {
        return view('auth.login');
    }

    // MEMPROSES LOGIN DENGAN EMAIL
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials)) {
            return back()
                ->withInput($request->only('email'))
                ->with('auth_alert', [
                    'icon' => 'error',
                    'title' => 'Login Gagal!',
                    'text' => 'Email atau password yang kamu masukkan salah.',
                    'confirmButtonText' => 'Oke',
                    'confirmButtonColor' => '#155eef',
                ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();

        // ADMIN MASUK KE DASHBOARD ADMIN
        if ($user->role === 'admin') {
            return redirect()
                ->route('admin.dashboard')
                ->with('success', 'Login admin berhasil!');
        }

        // PELANGGAN MASUK KE HALAMAN AKUN
        if ($user->role === 'pelanggan') {
            return redirect()
                ->route('account.profile')
                ->with('auth_alert', [
                    'icon' => 'success',
                    'title' => 'Login Berhasil!',
                    'text' => 'Selamat datang kembali di ELECTROMART.',
                    'confirmButtonText' => 'Oke',
                    'confirmButtonColor' => '#155eef',
                ]);
        }

        // LOGOUT JIKA ROLE TIDAK VALID
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('auth_alert', [
                'icon' => 'error',
                'title' => 'Login Gagal!',
                'text' => 'Role akun tidak valid.',
                'confirmButtonText' => 'Oke',
                'confirmButtonColor' => '#155eef',
            ]);
    }

    // MENAMPILKAN REGISTRASI
    public function showRegister()
    {
        return view('auth.register');
    }

    // MEMPROSES REGISTRASI
    public function register(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make(
            $request->all(),
            [
                'nama' => ['required', 'string', 'max:100'],
                'email' => [
                    'required',
                    'email',
                    'max:100',
                    Rule::unique('user', 'email'),
                ],
                'no_telp' => ['nullable', 'string', 'max:20'],
                'password' => [
                    'required',
                    'confirmed',
                    Password::min(8),
                ],
            ],
            [
                'nama.required' => 'Nama lengkap wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email sudah terdaftar.',
                'password.required' => 'Password wajib diisi.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
                'password.min' => 'Password minimal 8 karakter.',
            ]
        );

        if ($validator->fails()) {
            return back()
                ->withInput($request->except([
                    'password',
                    'password_confirmation',
                ]))
                ->with('auth_alert', [
                    'icon' => 'error',
                    'title' => 'Registrasi Gagal!',
                    'text' => $validator->errors()->first(),
                    'confirmButtonText' => 'Oke',
                    'confirmButtonColor' => '#155eef',
                ]);
        }

        $validated = $validator->validated();

        // MEMBUAT AKUN PELANGGAN
        User::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'no_telp' => $validated['no_telp'] ?? null,
            'password' => $validated['password'],
            'role' => 'pelanggan',
        ]);

        // KEMBALI KE HALAMAN REGISTRASI TANPA LOGIN OTOMATIS
        return redirect()
            ->route('register')
            ->with('auth_alert', [
                'icon' => 'success',
                'title' => 'Registrasi Berhasil!',
                'text' => 'Akun kamu berhasil dibuat. Silakan login untuk melanjutkan.',
                'confirmButtonText' => 'Oke',
                'confirmButtonColor' => '#155eef',
            ]);
    }

    // MENAMPILKAN PROFIL
    public function profile()
    {
        return view('auth.profil', [
            'user' => Auth::user(),
        ]);
    }

    // MENAMPILKAN FORM EDIT PROFIL
    public function editProfile()
    {
        return view('auth.edit-profil', [
            'user' => Auth::user(),
        ]);
    }

    // MENYIMPAN EDIT PROFIL
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                Rule::unique('user', 'email')->ignore(
                    $user->id_user,
                    'id_user'
                ),
            ],
            'no_telp' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update($validated);

        return redirect()
            ->route('account.profile')
            ->with('auth_alert', [
                'icon' => 'success',
                'title' => 'Berhasil!',
                'text' => 'Profil kamu berhasil diperbarui.',
                'confirmButtonText' => 'Oke',
                'confirmButtonColor' => '#155eef',
            ]);
    }

    // MENAMPILKAN FORM GANTI PASSWORD
    public function showChangePassword()
    {
        return view('auth.ganti-password');
    }

    // MEMVERIFIKASI PASSWORD LAMA DAN MENYIMPAN PASSWORD BARU

public function changePassword(Request $request)
{
    $validator = \Illuminate\Support\Facades\Validator::make(
        $request->all(),
        [
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8),
            ],
        ],
        [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]
    );

    // VALIDASI INPUT GAGAL
    if ($validator->fails()) {
        return back()
            ->with('auth_alert', [
                'icon' => 'warning',
                'title' => 'Periksa Kembali!',
                'text' => $validator->errors()->first(),
                'confirmButtonText' => 'Oke',
                'confirmButtonColor' => '#155eef',
            ]);
    }

    $validated = $validator->validated();

    $user = Auth::user();

    // MEMERIKSA PASSWORD LAMA
    if (!Hash::check($validated['current_password'], $user->password)) {
        return back()
            ->with('auth_alert', [
                'icon' => 'error',
                'title' => 'Gagal Mengubah Password!',
                'text' => 'Password saat ini yang kamu masukkan salah.',
                'confirmButtonText' => 'Oke',
                'confirmButtonColor' => '#155eef',
            ]);
    }

    // MENYIMPAN PASSWORD BARU
    $user->password = $validated['password'];
    $user->save();

    return redirect()
        ->route('account.profile')
        ->with('auth_alert', [
            'icon' => 'success',
            'title' => 'Password Berhasil Diubah!',
            'text' => 'Password akun kamu berhasil diperbarui.',
            'confirmButtonText' => 'Oke',
            'confirmButtonColor' => '#155eef',
        ]);
}

    // LOGOUT
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Kamu berhasil logout.');
    }
}
