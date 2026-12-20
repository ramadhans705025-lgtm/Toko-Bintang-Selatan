<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use Illuminate\Http\Request;

class ProdukController extends Controller
{
    // 1. Menampilkan halaman Kelola Produk beserta data dari MySQL
    public function index(Request $request)
    {
        $query = Produk::query();

        if ($request->filled('cari')) {
            $kataKunci = trim($request->cari);
            $query->where('nama_produk', 'like', '%' . $kataKunci . '%');
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        $produk = $query->latest()->get();

        $daftarKategori = Produk::whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        return view('Admin.kelola_produk', compact('produk', 'daftarKategori'));
    }

    // 2. Menampilkan halaman form Tambah Produk
    public function create()
    {
        return view('Admin.tambah_produk');
    }

    // 3. Menyimpan produk baru (termasuk harga bersih & foto) ke MySQL
    public function store(Request $request)
    {
        // Ubah "Rp120.000" menjadi angka murni "120000" sebelum dicek
        $hargaBersih = preg_replace('/\D/', '', (string) $request->input('harga'));
        $request->merge(['harga' => $hargaBersih]);

        // Validasi isian form
        $validated = $request->validate([
            'nama_produk' => 'required|string|max:255',
            'kategori'    => 'required|string|max:100',
            'merek'       => 'nullable|string|max:100',
            'ukuran'      => 'nullable|string|max:50',
            'warna'      => 'nullable|string|max:50',
            'harga'       => 'required|integer|min:0',
            'stok'        => 'nullable|integer|min:0',
            'deskripsi'   => 'nullable|string',
            'foto'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // Jika stok dikosongkan, otomatis diisi 0
        $validated['stok'] = $validated['stok'] ?? 0;

        // Simpan file foto jika admin memilih gambar
        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $namaFoto = time() . '_' . uniqid() . '.' . $file->extension();
            $tujuan = public_path('images/produk');

            if (!is_dir($tujuan)) {
                mkdir($tujuan, 0755, true);
            }

            $file->move($tujuan, $namaFoto);
            $validated['foto'] = $namaFoto;
        }

        // Simpan data ke tabel produk di MySQL
        Produk::create($validated);

        return redirect('/admin/produk')->with('success', 'Produk berhasil ditambahkan.');
    }

    // 4. Menghapus produk beserta file fotonya
    public function destroy($id)
    {
        $produk = Produk::findOrFail($id);

        if ($produk->foto) {
            $pathFoto = public_path('images/produk/' . $produk->foto);
            if (file_exists($pathFoto)) {
                unlink($pathFoto);
            }
        }

        $produk->delete();

        return redirect('/admin/produk')->with('success', 'Produk berhasil dihapus.');
    }

    // 5. Menampilkan halaman form Edit Produk dengan data lama
    public function edit($id)
    {
        $produk = Produk::findOrFail($id);

        return view('Admin.edit_produk', compact('produk'));
    }

    // 6. Menyimpan perubahan data produk ke MySQL
    public function update(Request $request, $id)
    {
        $produk = Produk::findOrFail($id);

        // Ubah "Rp120.000" menjadi angka murni "120000" sebelum dicek
        $hargaBersih = preg_replace('/\D/', '', (string) $request->input('harga'));
        $request->merge(['harga' => $hargaBersih]);

        // Validasi isian form
        $validated = $request->validate([
            'nama_produk' => 'required|string|max:255',
            'kategori'    => 'required|string|max:100',
            'merek'       => 'nullable|string|max:100',
            'ukuran'      => 'nullable|string|max:50',
            'warna'      => 'nullable|string|max:50',
            'harga'       => 'required|integer|min:0',
            'stok'        => 'nullable|integer|min:0',
            'deskripsi'   => 'nullable|string',
            'foto'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // Jika stok dikosongkan, otomatis diisi 0
        $validated['stok'] = $validated['stok'] ?? 0;

        // Jika admin memilih foto baru: hapus foto lama lalu simpan yang baru
        if ($request->hasFile('foto')) {
            if ($produk->foto) {
                $pathFotoLama = public_path('images/produk/' . $produk->foto);
                if (file_exists($pathFotoLama)) {
                    unlink($pathFotoLama);
                }
            }

            $file = $request->file('foto');
            $namaFoto = time() . '_' . uniqid() . '.' . $file->extension();
            $tujuan = public_path('images/produk');

            if (!is_dir($tujuan)) {
                mkdir($tujuan, 0755, true);
            }

            $file->move($tujuan, $namaFoto);
            $validated['foto'] = $namaFoto;
        } else {
            // Jika tidak memilih foto baru, pertahankan foto lama
            unset($validated['foto']);
        }

        // Perbarui data di tabel produk
        $produk->update($validated);

        return redirect('/admin/produk')->with('success', 'Produk berhasil diperbarui.');
    }
}