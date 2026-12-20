<?php

namespace App\Http\Controllers;

use App\Models\DetailPesanan;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    private array $kategoriTanpaUkuran = ['sejadah', 'sorban', 'kain kebat'];

    // 1. Menampilkan halaman Checkout (mode: keranjang atau langsung)
    public function index(Request $request)
    {
        $mode = $request->query('mode') === 'langsung' ? 'langsung' : 'keranjang';
        $sessionKey = $mode === 'langsung' ? 'checkout_langsung' : 'keranjang';
        $rawItems = session()->get($sessionKey, []);

        if (empty($rawItems)) {
            if ($mode === 'langsung') {
                return redirect('/pelanggan')->with('error', 'Data pesanan langsung tidak ditemukan. Silakan pilih produk terlebih dahulu.');
            }

            return redirect('/keranjang')->with('error', 'Keranjang belanja masih kosong.');
        }

        $items = [];
        $totalHarga = 0;
        $sisaStokPerProduk = [];

        foreach ($rawItems as $rawItem) {
            $produk = Produk::find($rawItem['produk_id'] ?? null);

            if (!$produk) {
                $tujuan = $mode === 'langsung' ? '/' : '/keranjang';
                return redirect($tujuan)->with('error', 'Salah satu produk sudah tidak tersedia.');
            }

            $stokTersedia = max(0, (int) ($produk->stok ?? 0));
            if ($stokTersedia < 1) {
                $tujuan = $mode === 'langsung' ? '/produk/' . $produk->id : '/keranjang';
                return redirect($tujuan)->with('error', 'Maaf, stok "' . $produk->nama_produk . '" sedang habis.');
            }

            $qty = (int) ($rawItem['qty'] ?? 0);
            if ($qty < 1) {
                $tujuan = $mode === 'langsung' ? '/produk/' . $produk->id : '/keranjang';
                return redirect($tujuan)->with('error', 'Jumlah pesanan untuk "' . $produk->nama_produk . '" tidak valid.');
            }

            // Hitung gabungan qty jika ada beberapa variasi dari produk yang sama
            if (!array_key_exists($produk->id, $sisaStokPerProduk)) {
                $sisaStokPerProduk[$produk->id] = $stokTersedia;
            }

            if ($qty > $sisaStokPerProduk[$produk->id]) {
                $tujuan = $mode === 'langsung' ? '/produk/' . $produk->id : '/keranjang';
                return redirect($tujuan)->with('error', 'Total jumlah untuk "' . $produk->nama_produk . '" melebihi stok tersedia (' . $stokTersedia . ').');
            }

            $sisaStokPerProduk[$produk->id] -= $qty;

            $kategoriProduk = strtolower(trim((string) ($produk->kategori ?? '')));
            $ukuran = in_array($kategoriProduk, $this->kategoriTanpaUkuran, true)
                ? ''
                : trim((string) ($rawItem['ukuran'] ?? ''));
            $warna = trim((string) ($rawItem['warna'] ?? ''));

            $hargaSatuan = (int) $produk->harga;
            $subtotal = $hargaSatuan * $qty;
            $totalHarga += $subtotal;

            $items[] = [
                'produk_id'    => $produk->id,
                'nama_produk'  => $produk->nama_produk,
                'foto'         => $produk->foto,
                'ukuran'       => $ukuran,
                'warna'        => $warna,
                'qty'          => $qty,
                'harga_satuan' => $hargaSatuan,
                'subtotal'     => $subtotal,
            ];
        }

        return view('Pelanggan.checkout', compact('items', 'totalHarga', 'mode'));
    }

    // 2. Memproses dan menyimpan pesanan ke tabel pesanan & detail_pesanan
    public function simpan(Request $request)
    {
        $validated = $request->validate([
            'mode'              => 'required|in:keranjang,langsung',
            'nama_pelanggan'    => 'required|string|max:150',
            'no_hp'             => 'required|string|max:30',
            'alamat'            => 'required|string|max:1000',
            'metode_pembayaran' => 'required|in:Transfer Bank,COD,QRIS',
            'catatan'           => 'nullable|string|max:500',
        ]);

        $mode = $validated['mode'];
        $sessionKey = $mode === 'langsung' ? 'checkout_langsung' : 'keranjang';
        $rawItems = session()->get($sessionKey, []);

        if (empty($rawItems)) {
            $tujuan = $mode === 'langsung' ? '/' : '/keranjang';
            return redirect($tujuan)->with('error', 'Tidak ada produk yang dapat diproses.');
        }

        try {
            $pesanan = DB::transaction(function () use ($validated, $rawItems) {
                $detailData = [];
                $totalHarga = 0;
                $sisaStokPerProduk = [];
                $totalQtyPerProduk = [];

                foreach ($rawItems as $rawItem) {
                    $produk = Produk::where('id', $rawItem['produk_id'] ?? null)
                        ->lockForUpdate()
                        ->first();

                    if (!$produk) {
                        throw new \RuntimeException('Produk "' . ($rawItem['nama_produk'] ?? '-') . '" sudah tidak tersedia.');
                    }

                    $stokTersedia = max(0, (int) ($produk->stok ?? 0));
                    $qty = (int) ($rawItem['qty'] ?? 0);

                    if ($qty < 1) {
                        throw new \RuntimeException('Jumlah pesanan untuk "' . $produk->nama_produk . '" minimal 1.');
                    }

                    if (!array_key_exists($produk->id, $sisaStokPerProduk)) {
                        $sisaStokPerProduk[$produk->id] = $stokTersedia;
                        $totalQtyPerProduk[$produk->id] = 0;
                    }

                    if ($qty > $sisaStokPerProduk[$produk->id]) {
                        throw new \RuntimeException('Stok "' . $produk->nama_produk . '" tidak mencukupi (tersisa ' . $stokTersedia . ').');
                    }

                    $sisaStokPerProduk[$produk->id] -= $qty;
                    $totalQtyPerProduk[$produk->id] += $qty;

                    $kategoriProduk = strtolower(trim((string) ($produk->kategori ?? '')));
                    $ukuran = in_array($kategoriProduk, $this->kategoriTanpaUkuran, true)
                        ? ''
                        : trim((string) ($rawItem['ukuran'] ?? ''));
                    $warna = trim((string) ($rawItem['warna'] ?? ''));

                    $hargaSatuan = (int) $produk->harga;
                    $subtotal = $hargaSatuan * $qty;
                    $totalHarga += $subtotal;

                    $detailData[] = [
                        'produk_id'    => $produk->id,
                        'nama_produk'  => $produk->nama_produk,
                        'ukuran'       => $ukuran !== '' ? $ukuran : null,
                        'warna'        => $warna !== '' ? $warna : null,
                        'qty'          => $qty,
                        'harga_satuan' => $hargaSatuan,
                        'subtotal'     => $subtotal,
                    ];
                }

                do {
                    $kodePesanan = 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
                } while (Pesanan::where('kode_pesanan', $kodePesanan)->exists());

                $catatan = trim((string) ($validated['catatan'] ?? ''));

                $pesananBaru = Pesanan::create([
                    'kode_pesanan'      => $kodePesanan,
                    'nama_pelanggan'    => trim($validated['nama_pelanggan']),
                    'no_hp'             => trim($validated['no_hp']),
                    'alamat'            => trim($validated['alamat']),
                    'catatan'           => $catatan !== '' ? $catatan : null,
                    'tanggal_pesanan'   => now()->toDateString(),
                    'metode_pembayaran' => $validated['metode_pembayaran'],
                    'status_pembayaran' => 'Belum Lunas',
                    'total_harga'       => $totalHarga,
                    'status'            => 'Menunggu',
                    'is_archived'       => false,
                ]);

                foreach ($detailData as $detail) {
                    $detail['pesanan_id'] = $pesananBaru->id;
                    DetailPesanan::create($detail);
                }

                // Kurangi stok per produk sekali saja sesuai total qty yang dibeli
                foreach ($totalQtyPerProduk as $produkId => $totalQty) {
                    Produk::where('id', $produkId)->decrement('stok', $totalQty);
                }

                return $pesananBaru;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // Hapus hanya session sesuai alur yang selesai diproses
        session()->forget($sessionKey);

        if ($pesanan->metode_pembayaran === 'QRIS') {
            return redirect('/pembayaran/qris/' . $pesanan->kode_pesanan);
        }

        if ($pesanan->metode_pembayaran === 'Transfer Bank') {
            return redirect('/pembayaran/bank/' . $pesanan->kode_pesanan);
        }
        
        return redirect('/checkout/sukses/' . $pesanan->kode_pesanan)
            ->with('success', 'Pesanan berhasil dibuat!');
    }

    // 3. Menampilkan halaman nota / ringkasan pesanan berhasil
    public function sukses($kode)
    {
        $pesanan = Pesanan::with('details')
            ->where('kode_pesanan', $kode)
            ->firstOrFail();

        return view('Pelanggan.checkout_sukses', compact('pesanan'));
    }

    // 4. Menampilkan halaman Pembayaran QRIS
    public function pembayaranQris($kode)
    {
        $pesanan = Pesanan::where('kode_pesanan', $kode)->firstOrFail();

        if ($pesanan->metode_pembayaran !== 'QRIS') {
            return redirect('/checkout/sukses/' . $pesanan->kode_pesanan);
        }

        if ($pesanan->status_pembayaran === 'Lunas') {
            return redirect('/pembayaran/berhasil/' . $pesanan->kode_pesanan);
        }

        return view('Pelanggan.pembayaran_qris', compact('pesanan'));
    }

    // 5. Simulasi pembayaran QRIS selesai (khusus demo tugas)
    public function simulasiBayarQris($kode)
    {
        $pesanan = Pesanan::where('kode_pesanan', $kode)->firstOrFail();

        if ($pesanan->metode_pembayaran !== 'QRIS') {
            return redirect('/checkout/sukses/' . $pesanan->kode_pesanan);
        }

        if ($pesanan->status_pembayaran !== 'Lunas') {
            $pesanan->update([
                'status_pembayaran' => 'Lunas',
                'status'            => 'Diproses',
            ]);
        }

        return redirect('/pembayaran/berhasil/' . $pesanan->kode_pesanan);
    }

   // 6. Menampilkan halaman Pembayaran Berhasil (QRIS & Transfer Bank)
    public function pembayaranBerhasil($kode)
    {
        $pesanan = Pesanan::where('kode_pesanan', $kode)->firstOrFail();

        if (!in_array($pesanan->metode_pembayaran, ['QRIS', 'Transfer Bank'], true)) {
            return redirect('/checkout/sukses/' . $pesanan->kode_pesanan);
        }

        if ($pesanan->status_pembayaran !== 'Lunas') {
            return $pesanan->metode_pembayaran === 'QRIS'
                ? redirect('/pembayaran/qris/' . $pesanan->kode_pesanan)
                : redirect('/pembayaran/bank/' . $pesanan->kode_pesanan);
        }

        return view('Pelanggan.pembayaran_berhasil', compact('pesanan'));
    }

    // 7. Menampilkan halaman Pilih Bank (BCA atau BRI)
    public function pilihBank($kode)
    {
        $pesanan = Pesanan::where('kode_pesanan', $kode)->firstOrFail();

        if ($pesanan->metode_pembayaran !== 'Transfer Bank') {
            return redirect('/checkout/sukses/' . $pesanan->kode_pesanan);
        }

        if ($pesanan->status_pembayaran === 'Lunas') {
            return redirect('/pembayaran/berhasil/' . $pesanan->kode_pesanan);
        }

        return view('Pelanggan.pilih_bank', compact('pesanan'));
    }

    // 8. Memvalidasi pilihan bank (BCA / BRI) lalu arahkan ke kode pembayaran
    public function simpanPilihanBank(Request $request, $kode)
    {
        $pesanan = Pesanan::where('kode_pesanan', $kode)->firstOrFail();

        if ($pesanan->metode_pembayaran !== 'Transfer Bank') {
            return redirect('/checkout/sukses/' . $pesanan->kode_pesanan);
        }

        if ($pesanan->status_pembayaran === 'Lunas') {
            return redirect('/pembayaran/berhasil/' . $pesanan->kode_pesanan);
        }

        $validated = $request->validate([
            'bank' => 'required|in:bca,bri',
        ], [
            'bank.required' => 'Silakan pilih bank terlebih dahulu (BCA atau BRI).',
            'bank.in'       => 'Pilihan bank tidak valid.',
        ]);

        return redirect('/pembayaran/bank/' . $pesanan->kode_pesanan . '/' . $validated['bank']);
    }

    // 9. Menampilkan halaman Kode Pembayaran Transfer Bank
    public function pembayaranBank($kode, $bank)
    {
        $pesanan = Pesanan::where('kode_pesanan', $kode)->firstOrFail();

        if ($pesanan->metode_pembayaran !== 'Transfer Bank') {
            return redirect('/checkout/sukses/' . $pesanan->kode_pesanan);
        }

        if ($pesanan->status_pembayaran === 'Lunas') {
            return redirect('/pembayaran/berhasil/' . $pesanan->kode_pesanan);
        }

        $bank = strtolower(trim((string) $bank));

        $daftarBank = [
            'bca' => [
                'nama'         => 'BCA',
                'nama_lengkap' => 'Bank Central Asia (BCA)',
                'prefix'       => '8808',
            ],
            'bri' => [
                'nama'         => 'BRI',
                'nama_lengkap' => 'Bank Rakyat Indonesia (BRI)',
                'prefix'       => '8881',
            ],
        ];

        if (!isset($daftarBank[$bank])) {
            return redirect('/pembayaran/bank/' . $pesanan->kode_pesanan);
        }

        $infoBank = $daftarBank[$bank];

        // Kode pembayaran dummy 12 digit yang konsisten untuk setiap pesanan & bank
        $digitUnik = substr(
            str_pad((string) sprintf('%u', crc32($pesanan->kode_pesanan . '|' . $bank)), 8, '0', STR_PAD_LEFT),
            -8
        );
        $kodeBayarRaw = $infoBank['prefix'] . $digitUnik;
        $kodeBayarTampil = trim(chunk_split($kodeBayarRaw, 4, ' '));

        return view('Pelanggan.pembayaran_bank', compact(
            'pesanan',
            'bank',
            'infoBank',
            'kodeBayarRaw',
            'kodeBayarTampil'
        ));
    }

    // 10. Simulasi pembayaran Transfer Bank selesai (khusus demo tugas)
    public function simulasiBayarBank($kode)
    {
        $pesanan = Pesanan::where('kode_pesanan', $kode)->firstOrFail();

        if ($pesanan->metode_pembayaran !== 'Transfer Bank') {
            return redirect('/checkout/sukses/' . $pesanan->kode_pesanan);
        }

        if ($pesanan->status_pembayaran !== 'Lunas') {
            $pesanan->update([
                'status_pembayaran' => 'Lunas',
                'status'            => 'Diproses',
            ]);
        }

        return redirect('/pembayaran/berhasil/' . $pesanan->kode_pesanan);
    }
}