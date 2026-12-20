<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    // Nama tabel asli di MySQL
    protected $table = 'pesanan';

    // Daftar kolom yang boleh diisi sekaligus
    protected $fillable = [
        'kode_pesanan',
        'nama_pelanggan',
        'no_hp',
        'alamat',
        'catatan',
        'tanggal_pesanan',
        'metode_pembayaran',
        'status_pembayaran',
        'total_harga',
        'status',
        'is_archived',
    ];

    // Ubah tipe data otomatis saat dibaca oleh Laravel
    protected $casts = [
        'tanggal_pesanan' => 'date',
        'is_archived' => 'boolean',
    ];

    // Relasi: 1 pesanan memiliki banyak detail barang
    public function details()
    {
        return $this->hasMany(DetailPesanan::class, 'pesanan_id');
    }
}