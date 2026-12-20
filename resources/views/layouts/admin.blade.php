<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin - Toko Bintang Selatan')</title>

    {{-- Memanggil file CSS yang baru kamu buat di public/css/admin.css --}}
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>

    <div class="admin-wrapper">

        {{-- Sidebar Kiri --}}
        <aside class="sidebar">
            <div class="sidebar-brand">
                ADMIN
            </div>

            <nav class="sidebar-menu">
                <a href="{{ url('/admin') }}" class="menu-item {{ request()->is('admin') ? 'active' : '' }}">
                    Dashboard
                </a>
                <a href="{{ url('/admin/produk') }}" class="menu-item {{ request()->is('admin/produk*') ? 'active' : '' }}">
                    Kelola Produk
                </a>
                <a href="{{ url('/admin/pesanan') }}" class="menu-item {{ request()->is('admin/pesanan*') ? 'active' : '' }}">
                    Kelola Pesanan
                </a>
                <a href="{{ url('/admin/rekomendasi') }}" class="menu-item {{ request()->is('admin/rekomendasi*') ? 'active' : '' }}">
                    Perbarui Rekomendasi
                </a>
                <form action="{{ url('/logout') }}" method="POST" class="sidebar-logout-form">
                    @csrf
                    <button type="submit" class="menu-item menu-btn">
                        Keluar
                    </button>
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