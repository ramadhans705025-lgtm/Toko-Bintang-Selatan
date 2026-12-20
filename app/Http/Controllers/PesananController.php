<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\DetailPesanan;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    // 1. Menampilkan daftar pesanan aktif (belum diarsipkan) + filter tab status
    public function index(Request $request)
    {
        $daftarStatus = ['Menunggu', 'Diproses', 'Dikirim', 'Selesai'];
        $statusAktif = $request->query('status');

        // Hanya tampilkan pesanan yang belum diarsipkan
        $query = Pesanan::where('is_archived', false);

        // Jika tab status tertentu dipilih (Menunggu / Diproses / Dikirim / Selesai)
        if ($statusAktif && in_array($statusAktif, $daftarStatus, true)) {
            $query->where('status', $statusAktif);
        } else {
            $statusAktif = null;
        }

        $pesanan = $query->orderByDesc('tanggal_pesanan')
            ->orderByDesc('id')
            ->get();

        return view('Admin.kelola_pesanan', compact('pesanan', 'statusAktif'));
    }

    // 2. Menampilkan halaman Detail / Edit Status Pesanan beserta daftar barangnya
    public function show($id)
    {
        $pesanan = Pesanan::with('details')->findOrFail($id);

        return view('Admin.detail_pesanan', compact('pesanan'));
    }

    // 3. Menyimpan perubahan status pesanan ke MySQL
    public function updateStatus(Request $request, $id)
    {
        $pesanan = Pesanan::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:Menunggu,Diproses,Dikirim,Selesai',
        ]);

        // Status pembayaran otomatis menyesuaikan (Menunggu = Belum Lunas, lainnya = Lunas)
        $statusPembayaran = $validated['status'] === 'Menunggu' ? 'Belum Lunas' : 'Lunas';

        $pesanan->update([
            'status' => $validated['status'],
            'status_pembayaran' => $statusPembayaran,
        ]);

        return redirect('/admin/pesanan')->with(
            'success',
            'Status pesanan ' . $pesanan->kode_pesanan . ' berhasil diperbarui menjadi ' . $validated['status'] . '.'
        );
    }

    // 4. Mengarsipkan pesanan dari daftar aktif (khusus yang sudah Selesai)
    public function archive($id)
    {
        $pesanan = Pesanan::findOrFail($id);

        if ($pesanan->status !== 'Selesai') {
            return redirect('/admin/pesanan')->with(
                'error',
                'Pesanan ' . $pesanan->kode_pesanan . ' belum bisa diarsipkan karena statusnya belum Selesai.'
            );
        }

        $pesanan->update(['is_archived' => true]);

        return redirect('/admin/pesanan')->with(
            'success',
            'Pesanan ' . $pesanan->kode_pesanan . ' berhasil diarsipkan dari daftar aktif.'
        );
    }

    // 5. Menampilkan Data Penjualan (semua transaksi Selesai, termasuk yang diarsipkan)
    public function penjualan(Request $request)
    {
        $query = Pesanan::where('status', 'Selesai');
        $bulan = $request->query('bulan'); // format: YYYY-MM

        if ($bulan && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            [$tahun, $bulanAngka] = explode('-', $bulan);
            if ((int) $bulanAngka >= 1 && (int) $bulanAngka <= 12) {
                $query->whereYear('tanggal_pesanan', $tahun)
                    ->whereMonth('tanggal_pesanan', $bulanAngka);
            } else {
                $bulan = null;
            }
        } else {
            $bulan = null;
        }

        $penjualan = $query->withSum('details as total_qty', 'qty')
            ->orderByDesc('tanggal_pesanan')
            ->orderByDesc('id')
            ->get();

        $totalTransaksi = $penjualan->count();
        $totalOmzet = $penjualan->sum('total_harga');

        return view('Admin.data_penjualan', compact('penjualan', 'bulan', 'totalTransaksi', 'totalOmzet'));
    }

    // 6. Menampilkan Rekap Penjualan (ringkasan omzet, per produk, dan per bulan)
    public function rekap(Request $request)
    {
        $query = Pesanan::where('status', 'Selesai');
        $bulan = $request->query('bulan');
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

        return view('Admin.rekap_penjualan', compact(
            'bulan',
            'totalTransaksi',
            'totalOmzet',
            'totalQty',
            'rekapProduk',
            'rekapBulanan'
        ));
    }
}