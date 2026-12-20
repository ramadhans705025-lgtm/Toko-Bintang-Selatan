<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Toko Bintang Selatan</title>
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
    <main class="auth-page">
        <section class="auth-card">
            <h1 class="auth-title">Toko Bintang Selatan</h1>
            <p class="auth-subtitle">Bantuan lupa password</p>

            <div class="auth-info-box">
                <p class="auth-info-text">
                    Fitur reset password otomatis lewat email belum diaktifkan pada versi demo lokal ini.
                </p>
                <p class="auth-info-text">
                    Jika Anda lupa password, silakan hubungi <strong>Admin Toko Bintang Selatan</strong> secara langsung dengan menyebutkan <strong>username</strong> atau <strong>email</strong> akun yang terdaftar untuk bantuan reset akun.
                </p>
            </div>

            <a href="{{ url('/login') }}" class="auth-submit-btn auth-btn-link">
                Kembali ke Login
            </a>

            <div class="auth-footer">
                <p>
                    Pelanggan baru?
                    <a href="{{ url('/register') }}" class="auth-text-link">Daftar akun</a>
                </p>
                <p class="auth-back-wrap">
                    <a href="{{ url('/pelanggan') }}" class="auth-back-link">Kembali ke Toko</a>
                </p>
            </div>
        </section>
    </main>
</body>
</html>