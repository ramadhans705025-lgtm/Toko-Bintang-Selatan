<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // 1. Jika pengunjung belum login, arahkan ke halaman login sesuai tujuannya
        if (! Auth::check()) {
            $isTransaksi = $request->is('keranjang*')
                || $request->is('checkout*')
                || $request->is('pembayaran*');

            $isAdminPemilik = $request->is('admin', 'admin/*', 'pemilik', 'pemilik/*')
                || (! empty($roles) && ! in_array('pelanggan', $roles, true));

            $loginUrl = $isAdminPemilik ? '/admin/login' : '/login';

            $pesan = $isTransaksi
                ? 'Silakan login terlebih dahulu untuk memesan produk atau memasukkan produk ke keranjang.'
                : 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.';

            if ($request->isMethod('get')) {
                return redirect()->guest($loginUrl)->with('auth_warning', $pesan);
            }

            // Simpan halaman sebelumnya untuk request non-GET (mis. POST tambah keranjang)
            // agar setelah login tidak diarahkan ke rute POST (error 405)
            $previousUrl = url()->previous();
            $previousPath = parse_url($previousUrl, PHP_URL_PATH) ?? '';

            if ($previousUrl && ! in_array($previousPath, ['/login', '/admin/login', '/register'], true)) {
                $request->session()->put('url.intended', $previousUrl);
            }

            return redirect($loginUrl)->with('auth_warning', $pesan);
        }

        $user = Auth::user();

        // 2. Jika role diizinkan, lanjutkan request
        if (empty($roles) || in_array($user->role, $roles, true)) {
            return $next($request);
        }

        // 3. Jika sudah login tapi rolenya tidak sesuai, arahkan kembali ke halaman miliknya
        $redirectTujuan = match ($user->role) {
            'admin' => '/admin',
            'pemilik' => '/pemilik',
            default => '/pelanggan',
        };

        return redirect($redirectTujuan)->with(
            'auth_error',
            'Anda tidak memiliki akses ke halaman tersebut.'
        );
    }
}