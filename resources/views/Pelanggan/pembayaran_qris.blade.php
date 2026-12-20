@extends('layouts.pelanggan')

@section('title', 'Pembayaran QRIS - ' . $pesanan->kode_pesanan)

@section('content')
    <div class="qris-wrap">
        <div class="qris-card">
            <h1 class="qris-title">Pembayaran QRIS</h1>

            <div class="qris-box">
                @if (file_exists(public_path('images/qris.png')))
                    <img
                        src="{{ asset('images/qris.png') }}"
                        alt="Kode QRIS Pembayaran"
                        class="qris-image"
                    >
                @else
                    <span class="qris-placeholder-text">Kode QR</span>
                @endif
            </div>

            <p class="qris-instruction">Scan dengan aplikasi pembayaran Anda</p>

            <div class="qris-info">
                <p class="qris-info-line">
                    Kode pesanan: <strong>{{ $pesanan->kode_pesanan }}</strong>
                </p>
                <p class="qris-info-line">
                    Total bayar: <strong>Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</strong>
                </p>
                <p class="qris-status-line">
                    Status:
                    <span class="qris-status-badge">Menunggu pembayaran</span>
                </p>
            </div>

            <form
                action="{{ url('/pembayaran/qris/' . $pesanan->kode_pesanan . '/simulasi') }}"
                method="POST"
                id="formSimulasiQris"
                class="qris-form"
            >
                @csrf
                <button type="submit" class="qris-btn-primary" id="btnSimulasiQris">
                    Simulasi Pembayaran Selesai
                </button>
            </form>

            <p class="qris-demo-note">
                Tombol ini digunakan untuk simulasi demo tugas tanpa transaksi uang asli.
            </p>
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('formSimulasiQris');
            const btn = document.getElementById('btnSimulasiQris');
            let terkirim = false;

            if (form && btn) {
                form.addEventListener('submit', function (e) {
                    if (terkirim) {
                        e.preventDefault();
                        return;
                    }
                    terkirim = true;
                    btn.disabled = true;
                    btn.textContent = 'Memproses...';
                });
            }
        })();
    </script>
@endsection