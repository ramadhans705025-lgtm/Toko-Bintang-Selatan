<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Pesanan;

class PesananSeeder extends Seeder
{
    public function run(): void
    {
        $dataPesanan = [
            [
                'kode_pesanan' => 'PSN-012',
                'nama_pelanggan' => 'Kevin',
                'tanggal_pesanan' => '2026-11-30',
                'metode_pembayaran' => 'Transfer Bank',
                'status_pembayaran' => 'Belum Lunas',
                'total_harga' => 310000,
                'status' => 'Menunggu',
                'is_archived' => false,
                'items' => [
                    [
                        'produk_id' => null,
                        'nama_produk' => 'Sejadah Premium',
                        'ukuran' => null,
                        'qty' => 1,
                        'harga_satuan' => 120000,
                        'subtotal' => 120000,
                    ],
                    [
                        'produk_id' => null,
                        'nama_produk' => 'Koko Putih Polos',
                        'ukuran' => 'L',
                        'qty' => 2,
                        'harga_satuan' => 95000,
                        'subtotal' => 190000,
                    ],
                ],
            ],
            [
                'kode_pesanan' => 'PSN-011',
                'nama_pelanggan' => 'Rasyid',
                'tanggal_pesanan' => '2026-11-29',
                'metode_pembayaran' => 'Transfer Bank',
                'status_pembayaran' => 'Lunas',
                'total_harga' => 700000,
                'status' => 'Diproses',
                'is_archived' => false,
                'items' => [
                    [
                        'produk_id' => null,
                        'nama_produk' => 'Sarung Wadimor',
                        'ukuran' => 'All Size',
                        'qty' => 2,
                        'harga_satuan' => 350000,
                        'subtotal' => 700000,
                    ],
                ],
            ],
            [
                'kode_pesanan' => 'PSN-010',
                'nama_pelanggan' => 'Sandy',
                'tanggal_pesanan' => '2026-11-28',
                'metode_pembayaran' => 'Transfer Bank',
                'status_pembayaran' => 'Lunas',
                'total_harga' => 120000,
                'status' => 'Dikirim',
                'is_archived' => false,
                'items' => [
                    [
                        'produk_id' => null,
                        'nama_produk' => 'Sejadah Premium',
                        'ukuran' => null,
                        'qty' => 1,
                        'harga_satuan' => 120000,
                        'subtotal' => 120000,
                    ],
                ],
            ],
            [
                'kode_pesanan' => 'PSN-009',
                'nama_pelanggan' => 'Budi',
                'tanggal_pesanan' => '2026-11-27',
                'metode_pembayaran' => 'Transfer Bank',
                'status_pembayaran' => 'Lunas',
                'total_harga' => 185000,
                'status' => 'Selesai',
                'is_archived' => false,
                'items' => [
                    [
                        'produk_id' => null,
                        'nama_produk' => 'Baju Koko Lengan Panjang',
                        'ukuran' => 'M',
                        'qty' => 1,
                        'harga_satuan' => 185000,
                        'subtotal' => 185000,
                    ],
                ],
            ],
        ];

        foreach ($dataPesanan as $data) {
            $items = $data['items'];
            unset($data['items']);

            $pesanan = Pesanan::firstOrCreate(
                ['kode_pesanan' => $data['kode_pesanan']],
                $data
            );

            // Isi rincian barang hanya jika belum ada (aman kalau dijalankan ulang)
            if ($pesanan->details()->count() === 0) {
                $pesanan->details()->createMany($items);
            }
        }
    }
}