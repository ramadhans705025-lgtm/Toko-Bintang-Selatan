<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PemilikController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\RekomendasiController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\CheckoutController;
use App\Models\Produk;
use App\Models\Pesanan;

Route::get('/', function () {
    $query = request()->getQueryString();
    return redirect('/pelanggan' . ($query ? '?' . $query : ''));
});

// Rute Autentikasi Pelanggan (Login, Register, Lupa Password, Logout)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister']);
Route::post('/register', [AuthController::class, 'register']);
Route::get('/lupa-password', [AuthController::class, 'lupaPassword']);
Route::post('/logout', [AuthController::class, 'logout']);

// Rute Autentikasi Admin & Pemilik (wajib di luar middleware role:admin)
Route::get('/admin/login', [AuthController::class, 'showLoginAdmin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'loginAdmin']);

// Rute Publik Pelanggan (bebas diakses tanpa login)
Route::get('/pelanggan', [PelangganController::class, 'index']);
Route::get('/produk/{id}', [PelangganController::class, 'show']);
Route::get('/rekomendasi', [PelangganController::class, 'rekomendasi']);
Route::get('/cari-produk', [PelangganController::class, 'cari']);

// Rute Transaksi Pelanggan (wajib login sebagai pelanggan)
Route::middleware('role:pelanggan')->group(function () {
    // Rute Keranjang
    Route::get('/keranjang', [KeranjangController::class, 'index']);
    Route::post('/keranjang/tambah/{id}', [KeranjangController::class, 'tambah']);
    Route::get('/keranjang/{key}/edit', [KeranjangController::class, 'edit']);
    Route::put('/keranjang/{key}', [KeranjangController::class, 'update']);
    Route::patch('/keranjang/{key}', [KeranjangController::class, 'updateQty']);
    Route::delete('/keranjang/{key}', [KeranjangController::class, 'hapus']);

    // Rute Checkout & Pesan Langsung
    Route::get('/checkout', [CheckoutController::class, 'index']);
    Route::post('/checkout', [CheckoutController::class, 'simpan']);
    Route::get('/checkout/sukses/{kode}', [CheckoutController::class, 'sukses']);

    // Rute Pembayaran QRIS
    Route::get('/pembayaran/qris/{kode}', [CheckoutController::class, 'pembayaranQris']);
    Route::post('/pembayaran/qris/{kode}/simulasi', [CheckoutController::class, 'simulasiBayarQris']);
    Route::get('/pembayaran/berhasil/{kode}', [CheckoutController::class, 'pembayaranBerhasil']);

    // Rute Pembayaran Transfer Bank
    Route::get('/pembayaran/bank/{kode}', [CheckoutController::class, 'pilihBank']);
    Route::post('/pembayaran/bank/{kode}', [CheckoutController::class, 'simpanPilihanBank']);
    Route::post('/pembayaran/bank/{kode}/simulasi', [CheckoutController::class, 'simulasiBayarBank']);
    Route::get('/pembayaran/bank/{kode}/{bank}', [CheckoutController::class, 'pembayaranBank']);
});

// Rute Admin (wajib login sebagai admin)
Route::middleware('role:admin')->group(function () {
    Route::get('/admin', function () {
        $totalProduk = Produk::count();
        $totalStok = Produk::sum('stok');
        $pesananMenunggu = Pesanan::where('status', 'Menunggu')
            ->where('is_archived', false)
            ->count();

        $pesananTerbaru = Pesanan::where('is_archived', false)
            ->orderByDesc('tanggal_pesanan')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        return view('Admin.dashboard', compact(
            'totalProduk',
            'totalStok',
            'pesananMenunggu',
            'pesananTerbaru'
        ));
    });

    // Rute Kelola Produk
    Route::get('/admin/produk', [ProdukController::class, 'index']);
    Route::get('/admin/produk/tambah', [ProdukController::class, 'create']);
    Route::post('/admin/produk', [ProdukController::class, 'store']);
    Route::get('/admin/produk/{id}/edit', [ProdukController::class, 'edit']);
    Route::put('/admin/produk/{id}', [ProdukController::class, 'update']);
    Route::delete('/admin/produk/{id}', [ProdukController::class, 'destroy']);

    // Rute Kelola Pesanan
    Route::get('/admin/pesanan', [PesananController::class, 'index']);
    Route::get('/admin/pesanan/penjualan', [PesananController::class, 'penjualan']);
    Route::get('/admin/pesanan/rekap', [PesananController::class, 'rekap']);
    Route::get('/admin/pesanan/{id}', [PesananController::class, 'show']);
    Route::put('/admin/pesanan/{id}/status', [PesananController::class, 'updateStatus']);
    Route::patch('/admin/pesanan/{id}/arsip', [PesananController::class, 'archive']);

    // Rute Perbarui Rekomendasi (SPK SMART)
    Route::get('/admin/rekomendasi', [RekomendasiController::class, 'index']);
    Route::post('/admin/rekomendasi/hitung', [RekomendasiController::class, 'hitung']);
});

// Rute Pemilik (wajib login sebagai pemilik)
Route::middleware('role:pemilik')->group(function () {
    Route::get('/pemilik', [PemilikController::class, 'dashboard']);
    Route::get('/pemilik/rekap', [PemilikController::class, 'rekap']);
});