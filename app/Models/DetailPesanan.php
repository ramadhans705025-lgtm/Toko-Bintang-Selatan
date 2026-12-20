<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPesanan extends Model
{
    // Nama tabel asli di MySQL
    protected $table = 'detail_pesanan';

    // Daftar kolom yang boleh diisi sekaligus
    protected $fillable = [
        'pesanan_id',
        'produk_id',
        'nama_produk',
        'ukuran',
        'warna',
        'qty',
        'harga_satuan',
        'subtotal',
    ];

    // Relasi balik: detail barang ini milik 1 pesanan induk
    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    // Relasi opsional ke data produk di katalog
    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}