<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Pemilik - Toko Bintang Selatan')</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    {{-- Sebelum (salah) --}}
    <link rel="stylesheet" href="{{ assest('css/pemilik.css') }}">

    {{-- Sesudah (benar) --}}
    <link rel="stylesheet" href="{{ asset('css/pemilik.css') }}">
</head>
<body>

    <div class="admin-wrapper">

        {{-- Sidebar Kiri --}}
        <aside class="sidebar">
            <div class="sidebar-brand">
                PEMILIK
            </div>

            <nav class="sidebar-menu">
                <a href="{{ url('/pemilik') }}" class="menu-item {{ request()->is('pemilik') ? 'active' : '' }}">
                    Dashboard
                </a>
                <a href="{{ url('/pemilik/rekap') }}" class="menu-item {{ request()->is('pemilik/rekap*') ? 'active' : '' }}">
                    Rekap Penjualan
                </a>
                <form action="{{ url('/logout') }}" method="POST">
                    @csrf
                    <button type="submit">Keluar</button>
                </form>
            </nav>
        </aside>

        {{-- Area Konten Kanan --}}
        <main class="main-content">
            @if (session('auth_error'))
                <div class="role-alert-error" role="alert">
                    {{ session('auth_error') }}
                </div>
            @endif

            @yield('content')
        </main>

    </div>

</body>
</html>