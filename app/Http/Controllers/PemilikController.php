<?php

namespace App\Http\Controllers;

use App\Models\DetailPesanan;
use App\Models\Pesanan;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PemilikController extends Controller
{
    public function dashboard()
    {
        $sekarang = Carbon::now();

        // Pakai bulan berjalan; jika belum ada transaksi Selesai, mundur ke bulan terbaru yang ada datanya
        $adaBulanIni = Pesanan::where('status', 'Selesai')
            ->whereYear('tanggal_pesanan', $sekarang->year)
            ->whereMonth('tanggal_pesanan', $sekarang->month)
            ->exists();

        if ($adaBulanIni) {
            $tanggalPeriode = $sekarang->copy()->startOfMonth();
        } else {
            $tanggalTerbaru = Pesanan::where('status', 'Selesai')
                ->whereNotNull('tanggal_pesanan')
                ->orderByDesc('tanggal_pesanan')
                ->value('tanggal_pesanan');

            $tanggalPeriode = $tanggalTerbaru
                ? Carbon::parse($tanggalTerbaru)->startOfMonth()
                : $sekarang->copy()->startOfMonth();
        }

        $tahun = $tanggalPeriode->year;
        $bulanAngka = $tanggalPeriode->month;
        $periodeParam = $tanggalPeriode->format('Y-m');

        $daftarNamaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $namaBulan = $daftarNamaBulan[$bulanAngka] ?? $tanggalPeriode->format('F');
        $rentangTanggal = '1–' . $tanggalPeriode->daysInMonth . ' ' . $namaBulan . ' ' . $tahun;

        $pesananPeriode = Pesanan::where('status', 'Selesai')
            ->whereYear('tanggal_pesanan', $tahun)
            ->whereMonth('tanggal_pesanan', $bulanAngka)
            ->withSum('details as total_qty', 'qty')
            ->get();

        $totalPenjualan = (int) $pesananPeriode->sum('total_harga');
        $totalBarangTerjual = (int) $pesananPeriode->sum('total_qty');

        return view('Pemilik.dashboard', compact(
            'namaBulan',
            'tahun',
            'rentangTanggal',
            'periodeParam',
            'totalPenjualan',
            'totalBarangTerjual'
        ));
    }

    public function rekap(Request $request)
    {
        $query = Pesanan::where('status', 'Selesai');
        $bulan = $request->query('bulan'); // format: YYYY-MM
        $tahun = null;
        $bulanAngka = null;

        if ($bulan && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            [$tahun, $bulanAngka] = explode('-', $bulan);
            if ((int) $bulanAngka >= 1 && (int) $bulanAngka <= 12) {
                $query->whereYear('tanggal_pesanan', $tahun)
                    ->whereMonth('tanggal_pesanan', $bulanAngka);
            } else {
                $bulan = null;
                $tahun = null;
                $bulanAngka = null;
            }
        } else {
            $bulan = null;
        }

        $pesananSelesai = $query->withSum('details as total_qty', 'qty')
            ->orderByDesc('tanggal_pesanan')
            ->get();

        $totalTransaksi = $pesananSelesai->count();
        $totalOmzet = $pesananSelesai->sum('total_harga');
        $totalQty = $pesananSelesai->sum('total_qty');

        // Rekap per produk (diurutkan dari yang paling laku)
        $rekapProduk = DetailPesanan::query()
            ->join('pesanan', 'detail_pesanan.pesanan_id', '=', 'pesanan.id')
            ->where('pesanan.status', 'Selesai')
            ->when($bulan, function ($q) use ($tahun, $bulanAngka) {
                $q->whereYear('pesanan.tanggal_pesanan', $tahun)
                    ->whereMonth('pesanan.tanggal_pesanan', $bulanAngka);
            })
            ->selectRaw('detail_pesanan.nama_produk, SUM(detail_pesanan.qty) as total_qty, SUM(detail_pesanan.subtotal) as total_pendapatan')
            ->groupBy('detail_pesanan.nama_produk')
            ->orderByDesc('total_qty')
            ->get();

        // Rekap per bulan
        $rekapBulanan = $pesananSelesai
            ->groupBy(fn ($item) => $item->tanggal_pesanan ? $item->tanggal_pesanan->format('Y-m') : 'Tanpa Tanggal')
            ->map(function ($grup, $periode) {
                return (object) [
                    'periode' => $periode,
                    'jumlah_transaksi' => $grup->count(),
                    'total_qty' => $grup->sum('total_qty'),
                    'total_omzet' => $grup->sum('total_harga'),
                ];
            })
            ->sortKeysDesc()
            ->values();

        return view('Pemilik.rekap_penjualan', compact(
            'bulan',
            'totalTransaksi',
            'totalOmzet',
            'totalQty',
            'rekapProduk',
            'rekapBulanan'
        ));
    }
}