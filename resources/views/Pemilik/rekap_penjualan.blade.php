@extends('layouts.pemilik')

@section('title', 'Rekap Penjualan - Pemilik Toko Bintang Selatan')

@section('content')
    @php
        $namaBulanId = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];

        $formatPeriode = function ($periode) use ($namaBulanId) {
            if ($periode && preg_match('/^(\d{4})-(\d{2})$/', $periode, $m)) {
                return ($namaBulanId[$m[2]] ?? $m[2]) . ' ' . $m[1];
            }

            return $periode ?: 'Tanpa Tanggal';
        };

        $labelPeriodeAktif = $bulan ? $formatPeriode($bulan) : 'Semua Periode';
    @endphp

    <h1 class="page-title">Rekap Penjualan</h1>
    <p class="pemilik-page-subtitle">
        Periode: <strong>{{ $labelPeriodeAktif }}</strong> (hanya menghitung pesanan berstatus <strong>Selesai</strong>)
    </p>

    <form action="{{ url('/pemilik/rekap') }}" method="GET" class="rekap-filter-form">
        <label for="bulan" class="rekap-filter-label">Filter Bulan:</label>
        <input
            type="month"
            id="bulan"
            name="bulan"
            value="{{ $bulan ?? '' }}"
            class="rekap-filter-input"
        >
        <button type="submit" class="pemilik-primary-btn pemilik-btn-sm">
            Tampilkan
        </button>
        @if ($bulan)
            <a href="{{ url('/pemilik/rekap') }}" class="pemilik-secondary-btn pemilik-btn-sm">
                Reset (Semua Bulan)
            </a>
        @endif
    </form>

    <div class="cards-row">
        <div class="stat-card">
            <p class="stat-label">Total Transaksi Selesai</p>
            <p class="stat-value">{{ number_format((int) ($totalTransaksi ?? 0), 0, ',', '.') }} transaksi</p>
        </div>

        <div class="stat-card">
            <p class="stat-label">Total Barang Terjual</p>
            <p class="stat-value">{{ number_format((int) ($totalQty ?? 0), 0, ',', '.') }} pcs</p>
        </div>

        <div class="stat-card">
            <p class="stat-label">Total Omzet</p>
            <p class="stat-value">Rp{{ number_format((float) ($totalOmzet ?? 0), 0, ',', '.') }}</p>
        </div>
    </div>

    <h2 class="section-title">Ringkasan Penjualan per Produk</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 60px;">No</th>
                <th>Nama Produk</th>
                <th class="text-right" style="width: 170px;">Jumlah Terjual</th>
                <th class="text-right" style="width: 210px;">Total Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekapProduk as $item)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ $item->nama_produk }}</td>
                    <td class="text-right">{{ number_format((int) $item->total_qty, 0, ',', '.') }} pcs</td>
                    <td class="text-right">Rp{{ number_format((float) $item->total_pendapatan, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="rekap-empty-cell">
                        Belum ada data penjualan selesai pada periode {{ $labelPeriodeAktif }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($rekapProduk->isNotEmpty())
            <tfoot>
                <tr class="rekap-total-row">
                    <td colspan="2" class="text-right">Total</td>
                    <td class="text-right">{{ number_format((int) $rekapProduk->sum('total_qty'), 0, ',', '.') }} pcs</td>
                    <td class="text-right">Rp{{ number_format((float) $rekapProduk->sum('total_pendapatan'), 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <h2 class="section-title">Ringkasan Penjualan per Bulan</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 60px;">No</th>
                <th>Periode</th>
                <th class="text-right" style="width: 170px;">Jumlah Transaksi</th>
                <th class="text-right" style="width: 160px;">Barang Terjual</th>
                <th class="text-right" style="width: 210px;">Total Omzet</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekapBulanan as $row)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>
                        @if (preg_match('/^\d{4}-\d{2}$/', $row->periode))
                            <a href="{{ url('/pemilik/rekap?bulan=' . $row->periode) }}" class="rekap-periode-link">
                                {{ $formatPeriode($row->periode) }}
                            </a>
                        @else
                            {{ $formatPeriode($row->periode) }}
                        @endif
                    </td>
                    <td class="text-right">{{ number_format((int) $row->jumlah_transaksi, 0, ',', '.') }} transaksi</td>
                    <td class="text-right">{{ number_format((int) $row->total_qty, 0, ',', '.') }} pcs</td>
                    <td class="text-right">Rp{{ number_format((float) $row->total_omzet, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="rekap-empty-cell">
                        Belum ada ringkasan penjualan bulanan pada periode {{ $labelPeriodeAktif }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection