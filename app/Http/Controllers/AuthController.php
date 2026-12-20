<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectBerdasarkanRole(Auth::user()->role);
        }

        return view('Auth.login_pelanggan');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(
            [
                'username' => ['required', 'string'],
                'password' => ['required', 'string'],
            ],
            [
                'username.required' => 'Username wajib diisi.',
                'password.required' => 'Password wajib diisi.',
            ]
        );

        $username = trim($credentials['username']);

        if (! Auth::attempt(['username' => $username, 'password' => $credentials['password']])) {
            return back()
                ->withInput($request->only('username'))
                ->with('login_error', 'Login gagal. Username atau password salah.');
        }

        $request->session()->regenerate();

        $user = Auth::user();

        if ($user->role === 'pelanggan') {
            return $this->redirectPelangganSetelahAuth($request);
        }

        // Tolak admin/pemilik di halaman login pelanggan
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login')
            ->withInput($request->only('username'))
            ->with('auth_warning', 'Akun Admin dan Pemilik silakan login melalui halaman ini.');
    }

    public function showLoginAdmin()
    {
        if (Auth::check()) {
            return $this->redirectBerdasarkanRole(Auth::user()->role);
        }

        return view('Auth.login_admin_pemilik');
    }

    public function loginAdmin(Request $request)
    {
        $credentials = $request->validate(
            [
                'username' => ['required', 'string'],
                'password' => ['required', 'string'],
            ],
            [
                'username.required' => 'Username wajib diisi.',
                'password.required' => 'Password wajib diisi.',
            ]
        );

        $username = trim($credentials['username']);

        if (! Auth::attempt(['username' => $username, 'password' => $credentials['password']])) {
            return back()
                ->withInput($request->only('username'))
                ->with('login_error', 'Login gagal. Username atau password salah.');
        }

        $request->session()->regenerate();

        $user = Auth::user();

        if (in_array($user->role, ['admin', 'pemilik'], true)) {
            $intended = $request->session()->pull('url.intended');
            $intendedPath = $intended ? (parse_url($intended, PHP_URL_PATH) ?? '') : '';

            if (
                $user->role === 'admin'
                && ($intendedPath === '/admin' || str_starts_with($intendedPath, '/admin/'))
                && $intendedPath !== '/admin/login'
            ) {
                return redirect()->to($intended);
            }

            if (
                $user->role === 'pemilik'
                && ($intendedPath === '/pemilik' || str_starts_with($intendedPath, '/pemilik/'))
            ) {
                return redirect()->to($intended);
            }

            return $this->redirectBerdasarkanRole($user->role);
        }

        // Tolak pelanggan di halaman login admin & pemilik
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')
            ->withInput($request->only('username'))
            ->with('auth_warning', 'Akun pelanggan silakan login melalui halaman ini.');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return $this->redirectBerdasarkanRole(Auth::user()->role);
        }

        return view('Auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:100'],
                'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:50', 'unique:users,username'],
                'email' => ['required', 'string', 'email', 'max:100', 'unique:users,email'],
                'password' => ['required', 'string', 'min:6', 'confirmed'],
            ],
            [
                'name.required' => 'Nama lengkap wajib diisi.',
                'username.required' => 'Username wajib diisi.',
                'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip (-), atau garis bawah (_).',
                'username.min' => 'Username minimal 3 karakter.',
                'username.unique' => 'Username sudah digunakan, silakan pilih yang lain.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email sudah terdaftar.',
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal 6 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
            ]
        );

        $user = User::create([
            'name' => trim($validated['name']),
            'username' => trim($validated['username']),
            'email' => strtolower(trim($validated['email'])),
            'role' => 'pelanggan',
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectPelangganSetelahAuth($request);
    }

    public function lupaPassword()
    {
        return view('Auth.lupa_password');
    }

    public function logout(Request $request)
    {
        $role = Auth::user()?->role;

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $redirectTujuan = in_array($role, ['admin', 'pemilik'], true)
            ? '/admin/login'
            : '/login';

        return redirect($redirectTujuan)->with('auth_success', 'Anda berhasil keluar.');
    }

    private function redirectBerdasarkanRole(?string $role)
    {
        return match ($role) {
            'admin' => redirect('/admin'),
            'pemilik' => redirect('/pemilik'),
            default => redirect('/pelanggan'),
        };
    }

    private function redirectPelangganSetelahAuth(Request $request)
    {
        $intended = $request->session()->pull('url.intended');
        $intendedPath = $intended ? (parse_url($intended, PHP_URL_PATH) ?? '') : '';

        if (
            $intended
            && ! str_starts_with($intendedPath, '/admin')
            && ! str_starts_with($intendedPath, '/pemilik')
        ) {
            return redirect()->to($intended);
        }

        return redirect('/pelanggan');
    }
}