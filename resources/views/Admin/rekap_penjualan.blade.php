@extends('layouts.admin')

@section('title', 'Rekap Penjualan - Toko Bintang Selatan')

@section('content')
    @php
        $namaBulan = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April', '05' => 'Mei', '06' => 'Juni',
            '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
        ];

        $formatPeriode = function ($ym) use ($namaBulan) {
            if (!$ym || !preg_match('/^\d{4}-\d{2}$/', $ym)) {
                return $ym ?: 'Tanpa Tanggal';
            }
            [$thn, $bln] = explode('-', $ym);
            return ($namaBulan[$bln] ?? $bln) . ' ' . $thn;
        };
    @endphp

    <style>
        .print-only {
            display: none;
        }

        .summary-cards {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 22px;
        }

        .summary-card {
            flex: 1;
            min-width: 180px;
            background-color: #ffffff;
            border: 1.5px solid #cccccc;
            border-radius: 8px;
            padding: 14px 18px;
        }

        .summary-label {
            font-size: 13px;
            color: #666666;
            margin-bottom: 4px;
        }

        .summary-value {
            font-size: 22px;
            font-weight: 700;
            color: #162d50;
        }

        .section-subtitle {
            font-size: 18px;
            font-weight: 700;
            color: #162d50;
            margin: 22px 0 12px;
        }

        @media print {
            .sidebar,
            .sidebar-menu,
            aside,
            nav,
            .no-print {
                display: none !important;
            }

            .print-only {
                display: block !important;
            }

            html,
            body {
                background-color: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .admin-container,
            .wrapper,
            .main-content,
            main {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .summary-cards,
            .data-table tr {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .data-table th {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>

    {{-- Kop Laporan (hanya muncul saat dicetak / disimpan ke PDF) --}}
    <div class="print-only" style="border-bottom: 2px solid #162d50; padding-bottom: 10px; margin-bottom: 20px;">
        <h2 style="margin: 0 0 4px; font-size: 22px; color: #162d50;">Toko Bintang Selatan</h2>
        <div style="font-size: 16px; font-weight: 600; color: #222222; margin-bottom: 6px;">Laporan Rekap Penjualan</div>
        <div style="font-size: 13px; color: #555555;">
            Periode: {{ $bulan ? $formatPeriode($bulan) : 'Semua Bulan' }} &nbsp;|&nbsp; Dicetak: {{ now()->format('d/m/Y') }}
        </div>
    </div>

    {{-- Baris Judul & Tombol Navigasi (disembunyikan saat cetak) --}}
    <div class="page-header no-print">
        <h1 class="page-title">Rekap Penjualan</h1>

        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <button type="button" onclick="window.print()" class="btn-primary" style="cursor: pointer;">Cetak / PDF</button>
            <a href="{{ url('/admin/pesanan/penjualan' . ($bulan ? '?bulan=' . $bulan : '')) }}" class="btn-outline" style="text-decoration: none;">Data Penjualan</a>
            <a href="{{ url('/admin/pesanan') }}" class="btn-outline" style="text-decoration: none;">Kembali</a>
        </div>
    </div>

    {{-- Filter Bulan (disembunyikan saat cetak) --}}
    <form action="{{ url('/admin/pesanan/rekap') }}" method="GET" class="no-print" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 20px;">
        <label for="bulan" style="font-weight: 600; color: #222222;">Filter Bulan:</label>
        <input type="month" id="bulan" name="bulan" value="{{ $bulan }}" class="form-control" style="width: 200px;">
        <button type="submit" class="btn-primary" style="cursor: pointer;">Tampilkan</button>
        @if ($bulan)
            <a href="{{ url('/admin/pesanan/rekap') }}" class="btn-outline" style="text-decoration: none;">Reset</a>
        @endif
    </form>

    {{-- Ringkasan Angka Utama --}}
    <div class="summary-cards">
        <div class="summary-card">
            <div class="summary-label">Transaksi Selesai</div>
            <div class="summary-value">{{ $totalTransaksi }}</div>
        </div>

        <div class="summary-card">
            <div class="summary-label">Barang Terjual</div>
            <div class="summary-value">{{ $totalQty ?? 0 }}</div>
        </div>

        <div class="summary-card">
            <div class="summary-label">Total Omzet</div>
            <div class="summary-value">Rp{{ number_format($totalOmzet, 0, ',', '.') }}</div>
        </div>
    </div>

    {{-- Tabel 1: Rekap per Bulan --}}
    <h2 class="section-subtitle">Rekap per Bulan</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Bulan / Periode</th>
                <th>Jumlah Transaksi</th>
                <th>Barang Terjual (Qty)</th>
                <th>Total Omzet</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekapBulanan as $row)
                <tr>
                    <td>{{ $formatPeriode($row->periode) }}</td>
                    <td>{{ $row->jumlah_transaksi }}</td>
                    <td>{{ $row->total_qty ?? 0 }}</td>
                    <td>Rp{{ number_format($row->total_omzet, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; color: #666666; padding: 24px;">
                        Belum ada data penjualan yang selesai pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Tabel 2: Rekap Produk Terjual --}}
    <h2 class="section-subtitle">Rekap per Produk</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Produk</th>
                <th>Qty Terjual</th>
                <th>Total Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekapProduk as $item)
                <tr>
                    <td>{{ $item->nama_produk }}</td>
                    <td>{{ $item->total_qty ?? 0 }}</td>
                    <td>Rp{{ number_format($item->total_pendapatan, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center; color: #666666; padding: 24px;">
                        Belum ada rincian produk terjual pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Catatan Kaki Laporan (hanya muncul saat dicetak / disimpan ke PDF) --}}
    <div class="print-only" style="margin-top: 24px; font-size: 12px; color: #666666;">
        Sumber data: Riwayat pesanan berstatus Selesai (termasuk pesanan yang telah diarsipkan).
    </div>
@endsection