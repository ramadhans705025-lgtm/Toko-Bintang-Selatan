<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $kategori = $request->query('kategori', 'Semua');
        $q = trim((string) $request->query('q', ''));

        $query = Produk::query();

        if ($kategori && $kategori !== 'Semua') {
            $query->where('kategori', $kategori);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_produk', 'like', '%' . $q . '%')
                    ->orWhere('kategori', 'like', '%' . $q . '%')
                    ->orWhere('merek', 'like', '%' . $q . '%');
            });
        }

        $produkList = $query->orderByDesc('id')->get();
        $kategoriList = Produk::query()
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        return view('Pelanggan.beranda', compact(
            'produkList',
            'kategoriList',
            'kategori',
            'q'
        ));
    }

    // Endpoint JSON untuk live search (dipanggil otomatis saat mengetik)
    public function cari(Request $request)
    {
        $kategori = $request->query('kategori', 'Semua');
        $q = trim((string) $request->query('q', ''));

        $query = Produk::query();

        if ($kategori && $kategori !== 'Semua') {
            $query->where('kategori', $kategori);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_produk', 'like', '%' . $q . '%')
                    ->orWhere('kategori', 'like', '%' . $q . '%')
                    ->orWhere('merek', 'like', '%' . $q . '%');
            });
        }

        $produk = $query->orderByDesc('id')->get([
            'id',
            'nama_produk',
            'kategori',
            'harga',
            'stok',
            'foto',
        ]);

        return response()->json([
            'q' => $q,
            'kategori' => $kategori,
            'produk' => $produk,
        ]);
    }

    public function show($id)
    {
        $produk = Produk::findOrFail($id);

        return view('Pelanggan.detail_produk', compact('produk'));
    }

    public function rekomendasi()
    {
        $produkRekomendasi = Produk::query()
            ->orderByRaw('peringkat_smart IS NULL')
            ->orderBy('peringkat_smart')
            ->orderByDesc('skor_smart')
            ->orderByDesc('id')
            ->get();

        $terakhirUpdate = Produk::max('rekomendasi_diperbarui_at');

        return view('Pelanggan.rekomendasi', compact(
            'produkRekomendasi',
            'terakhirUpdate'
        ));
    }
}