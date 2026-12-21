@extends('layouts.pemilik')

@section('title', 'Dashboard Pemilik - Toko Bintang Selatan')

@section('content')
    <h1 class="page-title">Dashboard Pemilik</h1>

    <div class="cards-row">
        <div class="stat-card">
            <p class="stat-label">Penjualan {{ $namaBulan }}</p>
            <p class="stat-value">Rp{{ number_format($totalPenjualan, 0, ',', '.') }}</p>
        </div>

        <div class="stat-card">
            <p class="stat-label">Barang Terjual</p>
            <p class="stat-value">{{ number_format($totalBarangTerjual, 0, ',', '.') }} pcs</p>
        </div>
    </div>

    <section class="pemilik-shortcut-card">
        <p class="pemilik-shortcut-text">
            Ringkasan penjualan per produk, periode {{ $rentangTanggal }}
        </p>
        <a href="{{ url('/pemilik/rekap?bulan=' . $periodeParam) }}" class="pemilik-primary-btn">
            Lihat Rekap Penjualan
        </a>
    </section>
@endsection