@extends('layouts.admin')

@section('title', 'Detail Pesanan - Toko Bintang Selatan')

@section('content')
    <h1 class="page-title">Detail Pesanan {{ $pesanan->kode_pesanan }}</h1>

    {{-- Menampilkan pesan error jika validasi status gagal --}}
    @if ($errors->any())
        <div style="background-color: #fdecea; border: 1.5px solid #c0392b; color: #922b21; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Informasi Ringkas Pesanan --}}
    <div class="order-meta">
        <div class="order-meta-row">
            <span>Pelanggan: <strong>{{ $pesanan->nama_pelanggan }}</strong></span>
            <span>Tanggal: {{ $pesanan->tanggal_pesanan ? $pesanan->tanggal_pesanan->format('d M Y') : '-' }}</span>
        </div>
        <div>Pembayaran: {{ $pesanan->metode_pembayaran }} ({{ strtolower($pesanan->status_pembayaran) }})</div>
    </div>

    {{-- Tabel Rincian Produk yang Dipesan --}}
    <table class="data-table">
        <thead>
            <tr>
                <th>Produk</th>
                <th>Ukuran</th>
                <th>Qty</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pesanan->details as $detail)
                <tr>
                    <td>{{ $detail->nama_produk }}</td>
                    <td>{{ $detail->ukuran ?: '-' }}</td>
                    <td>{{ $detail->qty }}</td>
                    <td>Rp{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; color: #666666; padding: 20px;">
                        Rincian produk belum tersedia.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Total Pesanan --}}
    <div class="order-total-bar">
        Total: Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}
    </div>

    {{-- Blok Data Penerima & Pengiriman --}}
@php
    $waNomor = preg_replace('/[^0-9]/', '', (string) ($pesanan->no_hp ?? ''));
    if (str_starts_with($waNomor, '0')) {
        $waNomor = '62' . substr($waNomor, 1);
    } elseif ($waNomor !== '' && !str_starts_with($waNomor, '62')) {
        $waNomor = '62' . $waNomor;
    }
@endphp

<div class="admin-shipping-card">
    <h2 class="admin-shipping-title">Data Penerima &amp; Pengiriman</h2>

    <div class="admin-shipping-grid">
        <div class="admin-shipping-item">
            <span class="admin-shipping-label">Nama Penerima</span>
            <span class="admin-shipping-value">{{ $pesanan->nama_pelanggan }}</span>
        </div>

        <div class="admin-shipping-item">
            <span class="admin-shipping-label">No. HP / WhatsApp</span>
            <div class="admin-shipping-phone">
                <span class="admin-shipping-value">{{ $pesanan->no_hp ?: '-' }}</span>
                @if ($waNomor !== '')
                    <a
                        href="https://wa.me/{{ $waNomor }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="admin-wa-btn"
                    >
                        Chat WhatsApp
                    </a>
                @endif
            </div>
        </div>

        <div class="admin-shipping-item admin-shipping-full">
            <span class="admin-shipping-label">Alamat Lengkap</span>
            <span class="admin-shipping-value admin-pre-line">{{ $pesanan->alamat ?: '-' }}</span>
        </div>

        @if (!empty($pesanan->catatan))
            <div class="admin-shipping-item admin-shipping-full">
                <span class="admin-shipping-label">Catatan Pelanggan</span>
                <span class="admin-shipping-value admin-pre-line">{{ $pesanan->catatan }}</span>
            </div>
        @endif

        <div class="admin-shipping-item">
            <span class="admin-shipping-label">Metode Pembayaran</span>
            <span class="admin-shipping-value">{{ $pesanan->metode_pembayaran ?: '-' }}</span>
        </div>

        <div class="admin-shipping-item">
            <span class="admin-shipping-label">Status Pembayaran</span>
            <span class="admin-shipping-badge {{ $pesanan->status_pembayaran === 'Lunas' ? 'admin-shipping-badge-success' : 'admin-shipping-badge-warning' }}">
                {{ $pesanan->status_pembayaran ?: 'Belum Lunas' }}
            </span>
        </div>
        </div>
    </div>

    {{-- Form Ubah Status Pesanan --}}
    <div class="status-update-section">
        <label for="status">Ubah Status Pesanan</label>

        <form action="{{ url('/admin/pesanan/' . $pesanan->id . '/status') }}" method="POST" class="status-update-row">
            @csrf
            @method('PUT')

            <select id="status" name="status" class="form-control">
                <option value="Menunggu" {{ old('status', $pesanan->status) === 'Menunggu' ? 'selected' : '' }}>Menunggu</option>
                <option value="Diproses" {{ old('status', $pesanan->status) === 'Diproses' ? 'selected' : '' }}>Diproses</option>
                <option value="Dikirim" {{ old('status', $pesanan->status) === 'Dikirim' ? 'selected' : '' }}>Dikirim</option>
                <option value="Selesai" {{ old('status', $pesanan->status) === 'Selesai' ? 'selected' : '' }}>Selesai</option>
            </select>

            <button type="submit" class="btn-primary">Simpan Status</button>
            <a href="{{ url('/admin/pesanan') }}" class="btn-outline">Kembali</a>
        </form>
    </div>
@endsection