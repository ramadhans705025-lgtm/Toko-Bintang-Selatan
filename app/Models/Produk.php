<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    // Buat ngasih tau si laravel nama tabel di MySQL nya
    protected $table = 'produk';

    protected $fillable = [
        'nama_produk',
        'kategori',
        'merek',
        'ukuran',
        'warna',
        'harga',
        'stok',
        'deskripsi',
        'foto',
    ];
}