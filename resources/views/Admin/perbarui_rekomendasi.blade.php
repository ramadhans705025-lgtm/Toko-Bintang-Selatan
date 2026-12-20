@extends('layouts.admin')

@section('title', 'Perbarui Rekomendasi - Toko Bintang Selatan')

@section('content')
    {{-- 1. Header & Tombol Aksi --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Perbarui Rekomendasi</h1>
            <p style="margin: 4px 0 0; color: #666666; font-size: 14px;">
                Terakhir diperbarui: {{ $terakhirUpdate ? \Carbon\Carbon::parse($terakhirUpdate)->format('d M Y, H:i') : 'Belum pernah diperbarui' }}
            </p>
        </div>

        <form action="{{ url('/admin/rekomendasi/hitung') }}" method="POST">
            @csrf
            <button type="submit" class="btn-primary">
                Perbarui Rekomendasi
            </button>
        </form>
    </div>

    {{-- Notifikasi Sukses / Error --}}
    @if (session('success'))
        <div style="background: #e8f5e9; color: #1b5e20; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px;">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div style="background: #ffebee; color: #b71c1c; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px;">
            {{ session('error') }}
        </div>
    @endif

    {{-- 2. 3 Kartu Ringkasan Bobot SMART --}}
    <div class="cards-row">
        <div class="stat-card">
            <div class="stat-label">C1 — Penjualan (Benefit)</div>
            <div class="stat-value">50% <span style="font-size: 14px; font-weight: normal; color: #666666;">(0,5)</span></div>
        </div>

        <div class="stat-card">
            <div class="stat-label">C2 — Stok (Cost)</div>
            <div class="stat-value">10% <span style="font-size: 14px; font-weight: normal; color: #666666;">(0,1)</span></div>
        </div>

        <div class="stat-card">
            <div class="stat-label">C3 — Harga (Benefit)</div>
            <div class="stat-value">40% <span style="font-size: 14px; font-weight: normal; color: #666666;">(0,4)</span></div>
        </div>
    </div>

    {{-- 3. Tabel Hasil Peringkat Rekomendasi --}}
    <h2 class="section-title">Hasil Peringkat Rekomendasi</h2>
    <table class="data-table" style="margin-bottom: 28px;">
        <thead>
            <tr>
                <th>Peringkat</th>
                <th>Produk</th>
                <th>Penjualan (C1)</th>
                <th>Stok (C2)</th>
                <th>Harga (C3)</th>
                <th>Nilai Akhir (V)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($hasilSmart as $row)
                <tr>
                    <td>{{ $row['peringkat'] ?? '-' }}</td>
                    <td>
                        {{ $row['produk']->nama_produk }}
                        @if (($row['peringkat'] ?? null) === 1)
                            <span style="margin-left: 6px; font-size: 12px; font-weight: 600;">(Rekomendasi Utama)</span>
                        @endif
                    </td>
                    <td>{{ number_format($row['c1'], 0, ',', '.') }}</td>
                    <td>{{ number_format($row['c2'], 0, ',', '.') }}</td>
                    <td>Rp{{ number_format($row['c3'], 0, ',', '.') }}</td>
                    <td>{{ $row['skor'] !== null ? number_format($row['skor'], 4, ',', '.') : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: #666666; padding: 20px;">
                        Belum ada hasil perhitungan. Klik tombol <strong>Perbarui Rekomendasi</strong> untuk menghitung SPK SMART.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- 4. Tabel Detail Nilai Utility --}}
    <h2 class="section-title">Detail Nilai Utility (SMART)</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Produk</th>
                <th>u1 (Penjualan)</th>
                <th>u2 (Stok)</th>
                <th>u3 (Harga)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($hasilSmart as $row)
                <tr>
                    <td>{{ $row['produk']->nama_produk }}</td>
                    <td>{{ $sudahDihitung ? number_format($row['u1'], 4, ',', '.') : '-' }}</td>
                    <td>{{ $sudahDihitung ? number_format($row['u2'], 4, ',', '.') : '-' }}</td>
                    <td>{{ $sudahDihitung ? number_format($row['u3'], 4, ',', '.') : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; color: #666666; padding: 20px;">
                        Detail perhitungan utility akan muncul setelah rekomendasi diperbarui.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection