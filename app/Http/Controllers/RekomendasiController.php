<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use Illuminate\Support\Facades\DB;

class RekomendasiController extends Controller
{
    public function index()
    {
        $produk = Produk::orderByRaw('peringkat_smart IS NULL')
            ->orderBy('peringkat_smart')
            ->orderByDesc('skor_smart')
            ->get();

        $terakhirUpdate = Produk::max('rekomendasi_diperbarui_at');

        $hasilSmart = $produk->map(function ($item) {
            $detail = json_decode($item->detail_smart ?? '{}', true);

            return [
                'produk' => $item,
                'c1' => $detail['c1'] ?? 0,
                'c2' => $item->stok ?? 0,
                'c3' => $item->harga ?? 0,
                'u1' => $detail['u1'] ?? 0,
                'u2' => $detail['u2'] ?? 0,
                'u3' => $detail['u3'] ?? 0,
                'skor' => $item->skor_smart,
                'peringkat' => $item->peringkat_smart,
            ];
        });

        $sudahDihitung = $produk->whereNotNull('peringkat_smart')->isNotEmpty();

        return view('Admin.perbarui_rekomendasi', compact(
            'hasilSmart',
            'terakhirUpdate',
            'sudahDihitung'
        ));
    }

    public function hitung()
    {
        $produkList = Produk::all();

        if ($produkList->isEmpty()) {
            return redirect('/admin/rekomendasi')
                ->with('error', 'Belum ada produk untuk dihitung.');
        }

        // Ganti blok $penjualanMap lama dengan ini:
        $penjualanMap = DB::table('detail_pesanan')
            ->join('pesanan', 'detail_pesanan.pesanan_id', '=', 'pesanan.id')
            ->whereIn('pesanan.status', ['Diproses', 'Dikirim', 'Selesai'])
            ->select('detail_pesanan.produk_id', DB::raw('SUM(detail_pesanan.qty) as total_terjual'))
            ->groupBy('detail_pesanan.produk_id')
            ->pluck('total_terjual', 'produk_id');

        $dataAlternatif = $produkList->map(function ($item) use ($penjualanMap) {
            return [
                'id' => $item->id,
                'c1' => (float) ($penjualanMap[$item->id] ?? 0), // Benefit: bobot 0.5
                'c2' => (float) ($item->stok ?? 0),               // Cost: bobot 0.1
                'c3' => (float) ($item->harga ?? 0),              // Benefit: bobot 0.4
            ];
        });

        $maxC1 = $dataAlternatif->max('c1');
        $minC1 = $dataAlternatif->min('c1');
        $maxC2 = $dataAlternatif->max('c2');
        $minC2 = $dataAlternatif->min('c2');
        $maxC3 = $dataAlternatif->max('c3');
        $minC3 = $dataAlternatif->min('c3');

        $w1 = 0.5;
        $w2 = 0.1;
        $w3 = 0.4;

        $dihitung = $dataAlternatif->map(function ($row) use (
            $maxC1, $minC1, $maxC2, $minC2, $maxC3, $minC3, $w1, $w2, $w3
        ) {
            $u1 = ($maxC1 - $minC1) > 0 ? ($row['c1'] - $minC1) / ($maxC1 - $minC1) : 0;
            $u2 = ($maxC2 - $minC2) > 0 ? ($maxC2 - $row['c2']) / ($maxC2 - $minC2) : 0;
            $u3 = ($maxC3 - $minC3) > 0 ? ($row['c3'] - $minC3) / ($maxC3 - $minC3) : 0;

            $nilaiAkhir = ($w1 * $u1) + ($w2 * $u2) + ($w3 * $u3);

            return [
                'id' => $row['id'],
                'c1' => $row['c1'],
                'c2' => $row['c2'],
                'c3' => $row['c3'],
                'u1' => round($u1, 4),
                'u2' => round($u2, 4),
                'u3' => round($u3, 4),
                'skor' => round($nilaiAkhir, 4),
            ];
        })->sortByDesc('skor')->values();

        $waktuSekarang = now();

        DB::transaction(function () use ($dihitung, $waktuSekarang) {
            foreach ($dihitung as $index => $row) {
                Produk::where('id', $row['id'])->update([
                    'skor_smart' => $row['skor'],
                    'peringkat_smart' => $index + 1,
                    'detail_smart' => json_encode([
                        'c1' => $row['c1'],
                        'u1' => $row['u1'],
                        'u2' => $row['u2'],
                        'u3' => $row['u3'],
                    ]),
                    'rekomendasi_diperbarui_at' => $waktuSekarang,
                ]);
            }
        });

        return redirect('/admin/rekomendasi')
            ->with('success', 'Rekomendasi berhasil diperbarui.');
    }
}