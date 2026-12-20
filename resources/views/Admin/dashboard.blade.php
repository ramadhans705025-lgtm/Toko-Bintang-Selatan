@extends('layouts.admin')

@section('title', 'Dashboard Admin - Toko Bintang Selatan')

@section('content')
    <h1 class="page-title">Dashboard Admin</h1>

    {{-- 3 Kartu Ringkasan --}}
    <div class="cards-row">
        <div class="stat-card">
            <div class="stat-label">Total Produk</div>
            <div class="stat-value">{{ $totalProduk }}</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Total Stok</div>
            <div class="stat-value">{{ $totalStok }}</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Pesanan Menunggu</div>
            <div class="stat-value">{{ $pesananMenunggu }}</div>
        </div>
    </div>

    {{-- Tabel Pesanan Terbaru --}}
    <h2 class="section-title">Pesanan Terbaru</h2>

    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Pelanggan</th>
                <th>Total</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($pesananTerbaru as $item)
        <tr>
            <td>{{ $item->kode_pesanan }}</td>
            <td>{{ $item->nama_pelanggan }}</td>
            <td>Rp{{ number_format($item->total_harga, 0, ',', '.') }}</td>
            <td>{{ $item->status }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="4" style="text-align: center; color: #666666; padding: 20px;">
                Belum ada pesanan aktif.
            </td>
        </tr>
    @endforelse
</tbody>
    </table>
@endsection