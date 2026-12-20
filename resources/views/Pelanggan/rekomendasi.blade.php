@extends('layouts.pelanggan')

@section('title', 'Rekomendasi Barang Terlaris - Toko Bintang Selatan')

@section('content')
    <section class="rekom-section">
        <div class="rekom-header">
            <h1 class="rekom-title">Rekomendasi Barang Terlaris</h1>
            <p class="rekom-subtitle">
                Peringkat dihitung dengan metode SMART (penjualan, stok, harga)
            </p>
            @if (!empty($terakhirUpdate))
                <p class="rekom-updated">
                    Terakhir diperbarui: {{ \Carbon\Carbon::parse($terakhirUpdate)->format('d M Y, H:i') }}
                </p>
            @endif
        </div>

        <div class="rekom-grid">
            @forelse ($produkRekomendasi as $produk)
                @php
                    $fotoUrl = null;
                    if (!empty($produk->foto)) {
                        $foto = trim((string) $produk->foto);
                        if (\Illuminate\Support\Str::startsWith($foto, ['http://', 'https://', '/'])) {
                            $fotoUrl = $foto;
                        } elseif (\Illuminate\Support\Str::startsWith($foto, 'images/')) {
                            $fotoUrl = asset($foto);
                        } else {
                            $fotoUrl = asset('images/produk/' . $foto);
                        }
                    }
                @endphp

                <article class="rekom-card">
                    <div class="rekom-media">
                        @if ($fotoUrl)
                            <img
                                src="{{ $fotoUrl }}"
                                alt="{{ $produk->nama_produk }}"
                                class="rekom-img"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                            >
                            <span class="rekom-placeholder" style="display: none;">Foto {{ $produk->nama_produk }}</span>
                        @else
                            <span class="rekom-placeholder">Foto {{ $produk->nama_produk }}</span>
                        @endif
                    </div>

                    <h2 class="rekom-name">{{ $produk->nama_produk }}</h2>

                    <p class="rekom-price">Rp{{ number_format($produk->harga, 0, ',', '.') }}</p>

                    @if (!is_null($produk->peringkat_smart))
                        <div class="rekom-badge">
                            Peringkat {{ $produk->peringkat_smart }}
                            @if (!is_null($produk->skor_smart))
                                · Nilai {{ number_format((float) $produk->skor_smart, 2, ',', '.') }}
                            @endif
                        </div>
                    @else
                        <div class="rekom-badge rekom-badge-empty">
                            Belum dinilai
                        </div>
                    @endif

                    <a href="{{ url('/produk/' . $produk->id) }}" class="rekom-detail-btn">
                        Lihat Detail
                    </a>
                </article>
            @empty
                <div class="rekom-empty">
                    Belum ada produk yang tersedia untuk direkomendasikan.
                </div>
            @endforelse
        </div>
    </section>
@endsection