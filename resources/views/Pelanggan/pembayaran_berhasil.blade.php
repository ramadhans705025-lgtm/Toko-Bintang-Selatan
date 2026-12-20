@extends('layouts.pelanggan')

@section('title', 'Pembayaran Berhasil - ' . $pesanan->kode_pesanan)

@section('content')
    <div class="qris-wrap">
        <div class="qris-card qris-success-card">
            <div class="qris-check-icon" aria-hidden="true">&#10003;</div>

            <h1 class="qris-title">Pembayaran Berhasil</h1>

            <p class="qris-success-text">
                Pesanan <strong>{{ $pesanan->kode_pesanan }}</strong> sedang diproses.
            </p>

            <div class="qris-paid-box">
                Total dibayar: <strong>Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</strong>
            </div>

            <a href="{{ url('/pelanggan') }}" class="qris-btn-primary qris-btn-link">
                Kembali ke Beranda
            </a>
        </div>
    </div>
@endsection