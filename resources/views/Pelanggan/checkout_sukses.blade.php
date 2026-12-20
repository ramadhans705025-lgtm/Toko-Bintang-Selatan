@extends('layouts.pelanggan')

@section('title', 'Pesanan Berhasil - ' . $pesanan->kode_pesanan)

@section('content')
    @php
        $totalQty = $pesanan->details->sum('qty');
        $tanggalTampil = $pesanan->tanggal_pesanan
            ? \Carbon\Carbon::parse($pesanan->tanggal_pesanan)->format('d/m/Y')
            : '-';
    @endphp

    <div class="success-wrap">
        <div class="success-card success-header-card">
            <div class="success-icon" aria-hidden="true">&#10003;</div>
            <h1 class="success-title">Pesanan Berhasil Dibuat!</h1>
            <p class="success-subtitle">
                Terima kasih, <strong>{{ $pesanan->nama_pelanggan }}</strong>. Pesanan Anda sudah tercatat dan menunggu proses konfirmasi toko.
            </p>

            <div class="success-code-box">
                <span class="success-code-label">Kode Pesanan</span>
                <strong class="success-code-value">{{ $pesanan->kode_pesanan }}</strong>
            </div>
        </div>

        <div class="success-grid">
            {{-- Info Transaksi --}}
            <div class="success-card">
                <h2 class="success-card-title">Informasi Transaksi</h2>
                <div class="success-info-list">
                    <div class="success-info-row">
                        <span class="success-info-label">Tanggal Pesanan</span>
                        <span class="success-info-value">{{ $tanggalTampil }}</span>
                    </div>
                    <div class="success-info-row">
                        <span class="success-info-label">Metode Pembayaran</span>
                        <span class="success-info-value">{{ $pesanan->metode_pembayaran }}</span>
                    </div>
                    <div class="success-info-row">
                        <span class="success-info-label">Status Pembayaran</span>
                        <span class="success-badge success-badge-warning">{{ $pesanan->status_pembayaran }}</span>
                    </div>
                    <div class="success-info-row">
                        <span class="success-info-label">Status Pesanan</span>
                        <span class="success-badge success-badge-info">{{ $pesanan->status }}</span>
                    </div>
                </div>
            </div>

            {{-- Info Penerima --}}
            <div class="success-card">
                <h2 class="success-card-title">Data Penerima & Pengiriman</h2>
                <div class="success-info-list">
                    <div class="success-info-row">
                        <span class="success-info-label">Nama Penerima</span>
                        <span class="success-info-value">{{ $pesanan->nama_pelanggan }}</span>
                    </div>
                    <div class="success-info-row">
                        <span class="success-info-label">No. HP / WhatsApp</span>
                        <span class="success-info-value">{{ $pesanan->no_hp ?: '-' }}</span>
                    </div>
                    <div class="success-info-row success-info-stack">
                        <span class="success-info-label">Alamat Lengkap</span>
                        <span class="success-info-value">{{ $pesanan->alamat ?: '-' }}</span>
                    </div>
                    @if (!empty($pesanan->catatan))
                        <div class="success-info-row success-info-stack">
                            <span class="success-info-label">Catatan</span>
                            <span class="success-info-value">{{ $pesanan->catatan }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Instruksi Pembayaran --}}
        <div class="success-card success-payment-note">
            <h2 class="success-card-title">Petunjuk Pembayaran ({{ $pesanan->metode_pembayaran }})</h2>
            @if ($pesanan->metode_pembayaran === 'Transfer Bank')
                <p class="success-note-text">
                    Silakan lakukan transfer sebesar <strong>Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</strong> sesuai informasi rekening toko, lalu cantumkan atau kirimkan kode pesanan <strong>{{ $pesanan->kode_pesanan }}</strong> saat konfirmasi pembayaran.
                </p>
            @elseif ($pesanan->metode_pembayaran === 'QRIS')
                <p class="success-note-text">
                    Silakan selesaikan pembayaran sebesar <strong>Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</strong> melalui QRIS toko, lalu simpan bukti pembayaran beserta kode pesanan <strong>{{ $pesanan->kode_pesanan }}</strong> untuk verifikasi.
                </p>
            @else
                <p class="success-note-text">
                    Pembayaran dilakukan di tempat (COD) saat pesanan diterima. Mohon siapkan uang tunai sebesar <strong>Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</strong> dan simpan kode pesanan <strong>{{ $pesanan->kode_pesanan }}</strong> sebagai bukti.
                </p>
            @endif
        </div>

        {{-- Rincian Barang --}}
        <div class="success-card">
            <h2 class="success-card-title">Rincian Produk ({{ $totalQty }} barang)</h2>

            <div class="success-table-wrap">
                <table class="success-table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Ukuran</th>
                            <th>Warna</th>
                            <th class="text-center">Qty</th>
                            <th class="text-right">Harga Satuan</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pesanan->details as $detail)
                            <tr>
                                <td>{{ $detail->nama_produk }}</td>
                                <td>{{ $detail->ukuran ?: '-' }}</td>
                                <td>{{ $detail->warna ?: '-' }}</td>
                                <td class="text-center">{{ $detail->qty }}</td>
                                <td class="text-right">Rp{{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
                                <td class="text-right">Rp{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="success-total-label">Total Bayar</td>
                            <td class="success-total-value">Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Tombol Aksi --}}
        <div class="success-actions no-print">
            <button type="button" class="success-btn-outline" onclick="window.print()">
                Cetak / Simpan Nota
            </button>
            <a href="{{ url('/keranjang') }}" class="success-btn-outline">
                Lihat Keranjang
            </a>
            <a href="{{ url('/pelanggan') }}" class="success-btn-primary">
                Kembali Belanja
            </a>
        </div>
    </div>
@endsection