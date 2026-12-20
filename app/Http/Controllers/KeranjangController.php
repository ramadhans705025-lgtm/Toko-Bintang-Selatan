<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use Illuminate\Http\Request;

class KeranjangController extends Controller
{
    // 1. Menampilkan halaman Keranjang Belanja beserta total harga
    public function index()
    {
        $keranjang = session()->get('keranjang', []);
        $total = 0;
        $adaPerubahan = false;

        // Sinkronkan harga, stok, dan foto terbaru dari database
        foreach ($keranjang as $key => $item) {
            $produk = Produk::find($item['produk_id']);

            if (!$produk) {
                unset($keranjang[$key]);
                $adaPerubahan = true;
                continue;
            }

            $stokTersedia = max(0, (int) ($produk->stok ?? 0));

            $keranjang[$key]['nama_produk'] = $produk->nama_produk;
            $keranjang[$key]['harga'] = (int) $produk->harga;
            $keranjang[$key]['foto'] = $produk->foto;
            $keranjang[$key]['stok'] = $stokTersedia;

            // Sesuaikan qty jika stok di admin sempat berkurang
            if ($keranjang[$key]['qty'] > $stokTersedia && $stokTersedia > 0) {
                $keranjang[$key]['qty'] = $stokTersedia;
                $adaPerubahan = true;
            }

            $total += $keranjang[$key]['harga'] * $keranjang[$key]['qty'];
        }

        if ($adaPerubahan) {
            session()->put('keranjang', $keranjang);
        }

        return view('Pelanggan.keranjang', compact('keranjang', 'total'));
    }

    // 2. Menangkap kirim form dari detail_produk.blade.php
    public function tambah(Request $request, $id)
    {
        $produk = Produk::findOrFail($id);

        $validated = $request->validate([
            'ukuran' => 'nullable|string|max:50',
            'warna'  => 'nullable|string|max:50',
            'qty'    => 'required|integer|min:1',
            'aksi'   => 'nullable|in:keranjang,langsung',
        ]);

        $ukuran = trim($validated['ukuran']);
        $warna = trim((string) ($validated['warna'] ?? ''));
        $qty = (int) $validated['qty'];
        $aksi = $validated['aksi'] ?? 'keranjang';
        $stokTersedia = max(0, (int) ($produk->stok ?? 0));

        // Cek ketersediaan stok
        if ($stokTersedia < 1) {
            return back()->with('error', 'Maaf, stok produk ini sedang habis.');
        }

        if ($qty > $stokTersedia) {
            return back()->with('error', 'Jumlah pesanan melebihi stok tersedia (' . $stokTersedia . ').');
        }

        // Persiapan untuk tombol "Pesan Langsung" (disambungkan saat tahap Checkout)
        if (($validated['aksi'] ?? 'keranjang') === 'langsung') {
            $kategoriTanpaUkuran = ['sejadah', 'sorban', 'kain kebat'];
            $kategoriProduk = strtolower(trim((string) ($produk->kategori ?? '')));
            $ukuranLangsung = in_array($kategoriProduk, $kategoriTanpaUkuran, true)
                ? ''
                : trim((string) ($validated['ukuran'] ?? ''));
            $warnaLangsung = trim((string) ($validated['warna'] ?? ''));
            $qtyLangsung = (int) $validated['qty'];
            $stokLangsung = max(0, (int) ($produk->stok ?? 0));

            if ($stokLangsung < 1) {
                return back()->with('error', 'Maaf, stok produk ini sedang habis.');
            }

            if ($qtyLangsung > $stokLangsung) {
                return back()->with('error', 'Jumlah pesanan melebihi stok tersedia (' . $stokLangsung . ').');
            }

            $keyLangsung = md5($produk->id . '|' . $ukuranLangsung . '|' . strtolower($warnaLangsung));

            session()->put('checkout_langsung', [
                $keyLangsung => [
                    'produk_id'   => $produk->id,
                    'nama_produk' => $produk->nama_produk,
                    'harga'       => (int) $produk->harga,
                    'foto'        => $produk->foto,
                    'ukuran'      => $ukuranLangsung,
                    'warna'       => $warnaLangsung,
                    'qty'         => $qtyLangsung,
                    'stok'        => $stokLangsung,
                ],
            ]);

            return redirect('/checkout?mode=langsung');
        }

        // Jika pelanggan menekan tombol "Pesan Langsung", simpan terpisah dari keranjang
        if (($validated['aksi'] ?? 'keranjang') === 'langsung') {
            $kategoriTanpaUkuran = ['sejadah', 'sorban', 'kain kebat'];
            $kategoriProduk = strtolower(trim((string) ($produk->kategori ?? '')));
            $ukuranLangsung = in_array($kategoriProduk, $kategoriTanpaUkuran, true)
                ? ''
                : trim((string) ($validated['ukuran'] ?? ''));
            $warnaLangsung = trim((string) ($validated['warna'] ?? ''));
            $qtyLangsung = (int) $validated['qty'];
            $stokLangsung = max(0, (int) ($produk->stok ?? 0));

            if ($stokLangsung < 1) {
                return back()->with('error', 'Maaf, stok produk ini sedang habis.');
            }

            if ($qtyLangsung > $stokLangsung) {
                return back()->with('error', 'Jumlah pesanan melebihi stok tersedia (' . $stokLangsung . ').');
            }

            $keyLangsung = md5($produk->id . '|' . $ukuranLangsung . '|' . strtolower($warnaLangsung));

            session()->put('checkout_langsung', [
                $keyLangsung => [
                    'produk_id'   => $produk->id,
                    'nama_produk' => $produk->nama_produk,
                    'harga'       => (int) $produk->harga,
                    'foto'        => $produk->foto,
                    'ukuran'      => $ukuranLangsung,
                    'warna'       => $warnaLangsung,
                    'qty'         => $qtyLangsung,
                    'stok'        => $stokLangsung,
                ],
            ]);

            return redirect('/checkout?mode=langsung');
        }

        // Buat kunci unik gabungan produk + ukuran + warna (aman untuk URL)
        $keranjang = session()->get('keranjang', []);
        $key = md5($produk->id . '|' . $ukuran . '|' . strtolower($warna));

        if (isset($keranjang[$key])) {
            $qtyBaru = $keranjang[$key]['qty'] + $qty;

            if ($qtyBaru > $stokTersedia) {
                $keranjang[$key]['qty'] = $stokTersedia;
                session()->put('keranjang', $keranjang);

                return redirect('/keranjang')->with('success', 'Jumlah di keranjang disesuaikan dengan batas stok tersedia (' . $stokTersedia . ').');
            }

            $keranjang[$key]['qty'] = $qtyBaru;
            $keranjang[$key]['harga'] = (int) $produk->harga;
            $keranjang[$key]['stok'] = $stokTersedia;
            $keranjang[$key]['foto'] = $produk->foto;
        } else {
            $keranjang[$key] = [
                'produk_id'   => $produk->id,
                'nama_produk' => $produk->nama_produk,
                'harga'       => (int) $produk->harga,
                'foto'        => $produk->foto,
                'ukuran'      => $ukuran,
                'warna'       => $warna,
                'qty'         => $qty,
                'stok'        => $stokTersedia,
            ];
        }

        session()->put('keranjang', $keranjang);

        return redirect('/keranjang')->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    // 3. Mengubah jumlah qty (- atau +) langsung dari tabel keranjang
    public function updateQty(Request $request, $key)
    {
        $keranjang = session()->get('keranjang', []);

        if (!isset($keranjang[$key])) {
            return redirect('/keranjang')->with('error', 'Item keranjang tidak ditemukan.');
        }

        $produk = Produk::find($keranjang[$key]['produk_id']);

        if (!$produk) {
            unset($keranjang[$key]);
            session()->put('keranjang', $keranjang);

            return redirect('/keranjang')->with('error', 'Produk sudah tidak tersedia.');
        }

        $tipe = $request->input('tipe');
        $stokTersedia = max(0, (int) ($produk->stok ?? 0));

        if ($tipe === 'tambah') {
            if ($keranjang[$key]['qty'] >= $stokTersedia) {
                return redirect('/keranjang')->with('error', 'Stok maksimal produk ini hanya ' . $stokTersedia . '.');
            }

            $keranjang[$key]['qty'] += 1;
        } elseif ($tipe === 'kurang') {
            if ($keranjang[$key]['qty'] > 1) {
                $keranjang[$key]['qty'] -= 1;
            }
        }

        $keranjang[$key]['harga'] = (int) $produk->harga;
        $keranjang[$key]['stok'] = $stokTersedia;

        session()->put('keranjang', $keranjang);

        return redirect('/keranjang');
    }

    // 4. Menghapus satu baris item dari keranjang
    public function hapus($key)
    {
        $keranjang = session()->get('keranjang', []);

        if (isset($keranjang[$key])) {
            unset($keranjang[$key]);
            session()->put('keranjang', $keranjang);
        }

        return redirect('/keranjang')->with('success', 'Produk berhasil dihapus dari keranjang.');
    }

    // 5. Menampilkan halaman Edit Variasi (ukuran, warna, qty) untuk item di keranjang
    public function edit($key)
    {
        $keranjang = session()->get('keranjang', []);

        if (!isset($keranjang[$key])) {
            return redirect('/keranjang')->with('error', 'Item keranjang tidak ditemukan.');
        }

        $item = $keranjang[$key];
        $produk = Produk::find($item['produk_id']);

        if (!$produk) {
            unset($keranjang[$key]);
            session()->put('keranjang', $keranjang);

            return redirect('/keranjang')->with('error', 'Produk sudah tidak tersedia.');
        }

        return view('Pelanggan.edit_keranjang', compact('produk', 'item', 'key'));
    }

    // 6. Menyimpan perubahan ukuran, warna, dan qty dari halaman Edit Keranjang
    public function update(Request $request, $key)
    {
        $keranjang = session()->get('keranjang', []);

        if (!isset($keranjang[$key])) {
            return redirect('/keranjang')->with('error', 'Item keranjang tidak ditemukan.');
        }

        $produk = Produk::find($keranjang[$key]['produk_id']);

        if (!$produk) {
            unset($keranjang[$key]);
            session()->put('keranjang', $keranjang);

            return redirect('/keranjang')->with('error', 'Produk sudah tidak tersedia.');
        }

        $validated = $request->validate([
            'ukuran' => 'nullable|string|max:50',
            'warna'  => 'nullable|string|max:50',
            'qty'    => 'required|integer|min:1',
        ]);

        // Terapkan aturan yang sama: Sejadah, Sorban, dan Kain Kebat tanpa ukuran
        $kategoriTanpaUkuran = ['sejadah', 'sorban', 'kain kebat'];
        $kategoriProduk = strtolower(trim((string) ($produk->kategori ?? '')));
        $ukuran = in_array($kategoriProduk, $kategoriTanpaUkuran, true)
            ? ''
            : trim((string) ($validated['ukuran'] ?? ''));

        $warna = trim((string) ($validated['warna'] ?? ''));
        $qty = (int) $validated['qty'];
        $stokTersedia = max(0, (int) ($produk->stok ?? 0));

        if ($stokTersedia < 1) {
            return back()->with('error', 'Maaf, stok produk ini sedang habis.');
        }

        if ($qty > $stokTersedia) {
            return back()->with('error', 'Jumlah pesanan melebihi stok tersedia (' . $stokTersedia . ').');
        }

        $keyBaru = md5($produk->id . '|' . $ukuran . '|' . strtolower($warna));
        $pesan = 'Perubahan item keranjang berhasil disimpan.';

        if ($keyBaru === $key) {
            // Variasi ukuran & warna tidak berubah (hanya qty / data terbaru)
            $keranjang[$key]['nama_produk'] = $produk->nama_produk;
            $keranjang[$key]['harga'] = (int) $produk->harga;
            $keranjang[$key]['foto'] = $produk->foto;
            $keranjang[$key]['ukuran'] = $ukuran;
            $keranjang[$key]['warna'] = $warna;
            $keranjang[$key]['qty'] = $qty;
            $keranjang[$key]['stok'] = $stokTersedia;
        } else {
            // Variasi berubah: hapus baris lama
            unset($keranjang[$key]);

            if (isset($keranjang[$keyBaru])) {
                // Jika variasi tujuan sudah ada di keranjang, gabungkan jumlahnya
                $qtyGabung = $keranjang[$keyBaru]['qty'] + $qty;

                if ($qtyGabung > $stokTersedia) {
                    $qtyGabung = $stokTersedia;
                    $pesan = 'Variasi yang sama sudah ada di keranjang. Jumlah digabungkan dan disesuaikan batas stok (' . $stokTersedia . ').';
                } else {
                    $pesan = 'Variasi yang sama sudah ada di keranjang, jumlah otomatis digabungkan.';
                }

                $keranjang[$keyBaru]['nama_produk'] = $produk->nama_produk;
                $keranjang[$keyBaru]['harga'] = (int) $produk->harga;
                $keranjang[$keyBaru]['foto'] = $produk->foto;
                $keranjang[$keyBaru]['qty'] = $qtyGabung;
                $keranjang[$keyBaru]['stok'] = $stokTersedia;
            } else {
                // Buat baris baru dengan kode variasi baru
                $keranjang[$keyBaru] = [
                    'produk_id'   => $produk->id,
                    'nama_produk' => $produk->nama_produk,
                    'harga'       => (int) $produk->harga,
                    'foto'        => $produk->foto,
                    'ukuran'      => $ukuran,
                    'warna'       => $warna,
                    'qty'         => $qty,
                    'stok'        => $stokTersedia,
                ];
            }
        }

        session()->put('keranjang', $keranjang);

        return redirect('/keranjang')->with('success', $pesan);
    }
}