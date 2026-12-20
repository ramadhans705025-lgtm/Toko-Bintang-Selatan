@extends('layouts.admin')

@section('title', 'Data Penjualan - Toko Bintang Selatan')

@section('content')
    {{-- Baris Judul & Tombol Navigasi --}}
    <div class="page-header">
        <h1 class="page-title">Data Penjualan</h1>

        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <a href="{{ url('/admin/pesanan/rekap' . ($bulan ? '?bulan=' . $bulan : '')) }}" class="btn-primary" style="text-decoration: none;">Rekap</a>
            <a href="{{ url('/admin/pesanan') }}" class="btn-outline" style="text-decoration: none;">Kembali</a>
        </div>
    </div>

    {{-- Filter Bulan --}}
    <form action="{{ url('/admin/pesanan/penjualan') }}" method="GET" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 18px;">
        <label for="bulan" style="font-weight: 600; color: #222222;">Filter Bulan:</label>
        <input type="month" id="bulan" name="bulan" value="{{ $bulan }}" class="form-control" style="width: 200px;">
        <button type="submit" class="btn-primary" style="cursor: pointer;">Tampilkan</button>
        @if ($bulan)
            <a href="{{ url('/admin/pesanan/penjualan') }}" class="btn-outline" style="text-decoration: none;">Reset</a>
        @endif
    </form>

    {{-- Ringkasan Singkat --}}
    <div style="display: flex; flex-wrap: wrap; gap: 16px; margin-bottom: 20px;">
        <div style="flex: 1; min-width: 200px; background-color: #ffffff; border: 1.5px solid #cccccc; border-radius: 8px; padding: 14px 18px;">
            <div style="font-size: 13px; color: #666666; margin-bottom: 4px;">Transaksi Selesai</div>
            <div style="font-size: 22px; font-weight: 700; color: #162d50;">{{ $totalTransaksi }}</div>
        </div>

        <div style="flex: 1; min-width: 200px; background-color: #ffffff; border: 1.5px solid #cccccc; border-radius: 8px; padding: 14px 18px;">
            <div style="font-size: 13px; color: #666666; margin-bottom: 4px;">Total Omzet</div>
            <div style="font-size: 22px; font-weight: 700; color: #162d50;">Rp{{ number_format($totalOmzet, 0, ',', '.') }}</div>
        </div>
    </div>

    {{-- Tabel Riwayat Penjualan Selesai --}}
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Qty</th>
                <th>Total</th>
                <th>Keterangan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($penjualan as $item)
                <tr>
                    <td>{{ $item->kode_pesanan }}</td>
                    <td>{{ $item->tanggal_pesanan ? $item->tanggal_pesanan->format('d M Y') : '-' }}</td>
                    <td>{{ $item->nama_pelanggan }}</td>
                    <td>{{ $item->total_qty ?? 0 }}</td>
                    <td>Rp{{ number_format($item->total_harga, 0, ',', '.') }}</td>
                    <td>
                        @if ($item->is_archived)
                            <span style="display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; background-color: #f3f4f6; color: #4b5563; border: 1px solid #d1d5db;">
                                Diarsipkan
                            </span>
                        @else
                            <span style="display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; background-color: #eafaf1; color: #1e8449; border: 1px solid #a9dfbf;">
                                Aktif
                            </span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ url('/admin/pesanan/' . $item->id) }}" class="action-edit">Detail</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: #666666; padding: 24px;">
                        Belum ada data penjualan yang selesai pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection