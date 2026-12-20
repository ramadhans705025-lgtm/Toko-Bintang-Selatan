<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Toko Bintang Selatan</title>
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
    <main class="auth-page">
        <section class="auth-card">
            <h1 class="auth-title">Toko Bintang Selatan</h1>
            <p class="auth-subtitle">Buat akun pelanggan baru</p>

            @if ($errors->any())
                <div class="auth-alert auth-alert-error" role="alert">
                    @if ($errors->count() === 1)
                        {{ $errors->first() }}
                    @else
                        <ul class="auth-alert-list">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            <form action="{{ url('/register') }}" method="POST" class="auth-form">
                @csrf

                <div class="auth-field">
                    <label for="name" class="auth-label">Nama Lengkap</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="Masukkan nama lengkap"
                        class="auth-input @error('name') auth-input-error @enderror"
                        autocomplete="name"
                        maxlength="100"
                        required
                        autofocus
                    >
                </div>

                <div class="auth-field">
                    <label for="username" class="auth-label">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="{{ old('username') }}"
                        placeholder="Contoh: budi_santoso"
                        class="auth-input @error('username') auth-input-error @enderror"
                        autocomplete="username"
                        minlength="3"
                        maxlength="50"
                        required
                    >
                    <small class="auth-hint">Minimal 3 karakter (huruf, angka, strip, atau garis bawah).</small>
                </div>

                <div class="auth-field">
                    <label for="email" class="auth-label">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="Masukkan email aktif"
                        class="auth-input @error('email') auth-input-error @enderror"
                        autocomplete="email"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="auth-field">
                    <label for="password" class="auth-label">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Minimal 6 karakter"
                        class="auth-input @error('password') auth-input-error @enderror"
                        autocomplete="new-password"
                        minlength="6"
                        required
                    >
                </div>

                <div class="auth-field">
                    <label for="password_confirmation" class="auth-label">Konfirmasi Password</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        placeholder="Ulangi password"
                        class="auth-input @error('password') auth-input-error @enderror"
                        autocomplete="new-password"
                        minlength="6"
                        required
                    >
                </div>

                <button type="submit" class="auth-submit-btn">Daftar</button>
            </form>

            <div class="auth-footer">
                <p>
                    Sudah punya akun?
                    <a href="{{ url('/login') }}" class="auth-text-link">Login</a>
                </p>
                <p class="auth-back-wrap">
                    <a href="{{ url('/pelanggan') }}" class="auth-back-link">Kembali ke Toko</a>
                </p>
            </div>
        </section>
    </main>
</body>
</html>