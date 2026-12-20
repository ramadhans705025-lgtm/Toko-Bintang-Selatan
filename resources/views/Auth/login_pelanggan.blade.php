<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Toko Bintang Selatan</title>
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
    <main class="auth-page">
        <section class="auth-card">
            <h1 class="auth-title">Toko Bintang Selatan</h1>
            <p class="auth-subtitle">Masuk ke akun Anda</p>

            @if (session('login_error'))
                <div class="auth-alert auth-alert-error" role="alert">
                    {{ session('login_error') }}
                </div>
            @endif

            @if (session('auth_warning'))
                <div class="auth-alert auth-alert-warning" role="alert">
                    {{ session('auth_warning') }}
                </div>
            @endif

            @if (session('auth_success'))
                <div class="auth-alert auth-alert-success" role="status">
                    {{ session('auth_success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="auth-alert auth-alert-error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ url('/login') }}" method="POST" class="auth-form">
                @csrf

                <div class="auth-field">
                    <label for="username" class="auth-label">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="{{ old('username') }}"
                        placeholder="Masukkan username"
                        class="auth-input"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="auth-field">
                    <label for="password" class="auth-label">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        class="auth-input"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="auth-forgot-wrap">
                    <a href="{{ url('/lupa-password') }}" class="auth-forgot-link">Lupa password?</a>
                </div>

                <button type="submit" class="auth-submit-btn">Login</button>
            </form>

            <div class="auth-footer">
                <p>
                    Belum punya akun?
                    <a href="{{ url('/register') }}" class="auth-text-link">Daftar</a>
                </p>
                <p class="auth-back-wrap">
                    <a href="{{ url('/pelanggan') }}" class="auth-back-link">Kembali ke Toko</a>
                </p>
            </div>
        </section>
    </main>
</body>
</html>