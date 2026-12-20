@extends('layouts.pelanggan')

@section('title', 'Beranda - Bintang Selatan')

@section('content')
    <section class="banner-hero">
    <div class="banner-copy">
        <span class="banner-tag">Koleksi Terbaru</span>
        <h2>Tampil Rapi &amp; Nyaman Bersama Bintang Selatan</h2>
        <p>Temukan sarung, sejadah, dan baju koko pilihan—cek juga daftar barang terlaris hasil perhitungan SPK.</p>
    </div>
</section>

    @php
        $pills = $kategoriList->isNotEmpty()
            ? collect(['Semua'])->merge($kategoriList)
            : collect(['Semua', 'Sarung', 'Sejadah', 'Baju Koko']);
        $aktifKategori = $kategori ?? 'Semua';
    @endphp

    <div class="catalog-header">
        <h1 class="catalog-title">Katalog Produk</h1>

        @foreach ($pills as $itemKategori)
            @php
                $params = [];
                if ($itemKategori !== 'Semua') {
                    $params['kategori'] = $itemKategori;
                }
                if (!empty($q)) {
                    $params['q'] = $q;
                }
                $urlKategori = url('/') . ($params ? '?' . http_build_query($params) : '');
            @endphp
            <a
                href="{{ $urlKategori }}"
                class="category-pill {{ $aktifKategori === $itemKategori ? 'active' : '' }}"
            >
                {{ $itemKategori }}
            </a>
        @endforeach
    </div>

    <div class="product-grid">
        @forelse ($produkList as $produk)
            @php
                $foto = $produk->foto ?? $produk->gambar ?? null;
                $fotoUrl = null;
                if ($foto) {
                    $fotoUrl = str_starts_with($foto, 'http')
                        ? $foto
                        : (file_exists(public_path('storage/' . ltrim($foto, '/')))
                            ? asset('storage/' . ltrim($foto, '/'))
                            : asset(ltrim($foto, '/')));
                }
            @endphp

            <div class="product-card">
                <div>
                    <div class="product-thumb">
                        @php
                            $foto = $produk->foto ?? $produk->gambar ?? null;
                            $fotoClean = $foto ? ltrim($foto, '/') : null;
                        @endphp

                        @if ($fotoClean)
                            <img
                                src="{{ str_starts_with($fotoClean, 'images/') ? asset($fotoClean) : asset('images/produk/' . $fotoClean) }}"
                                alt="{{ $produk->nama_produk }}"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                            >
                            <span style="display:none;">Foto {{ $produk->nama_produk }}</span>
                        @else
                            <span>Foto {{ $produk->nama_produk }}</span>
                        @endif
                    </div>
                    <h2 class="product-name" style="margin-top: 12px;">{{ $produk->nama_produk }}</h2>
                    <div class="product-price">Rp{{ number_format($produk->harga, 0, ',', '.') }}</div>
                </div>

                <a href="{{ url('/produk/' . $produk->id) }}" class="btn-detail">
                    Lihat Detail
                </a>
            </div>
        @empty
            <div style="grid-column: 1 / -1; text-align: center; padding: 32px; background: #ffffff; border-radius: 8px; color: #6b7280;">
                Produk tidak ditemukan.
            </div>
        @endforelse
    </div>
@endsection