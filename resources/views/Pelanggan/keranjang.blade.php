@extends('layouts.pelanggan')

@section('title', 'Keranjang Belanja - Bintang Selatan')

@section('content')
    <h1 class="cart-title">Keranjang Belanja</h1>

    {{-- Pesan notifikasi sukses / error --}}
    @if (session('success'))
        <div class="cart-alert cart-alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="cart-alert cart-alert-error">
            {{ session('error') }}
        </div>
    @endif

    @if (empty($keranjang))
        <div class="cart-empty">
            <p>Keranjang belanja kamu masih kosong.</p>
            <a href="{{ url('/pelanggan') }}" class="btn-cart cart-btn-link">
                Lanjut Belanja
            </a>
        </div>
    @else
        <div class="cart-table-wrap">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Ukuran</th>
                        <th>Warna</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($keranjang as $key => $item)
                        @php
                            $foto = $item['foto'] ?? null;
                            $fotoClean = $foto ? ltrim($foto, '/') : null;
                            $fotoUrl = null;

                            if ($fotoClean) {
                                if (str_starts_with($fotoClean, 'http')) {
                                    $fotoUrl = $fotoClean;
                                } elseif (str_starts_with($fotoClean, 'images/')) {
                                    $fotoUrl = asset($fotoClean);
                                } else {
                                    $fotoUrl = asset('images/produk/' . $fotoClean);
                                }
                            }

                            $subtotal = $item['harga'] * $item['qty'];
                        @endphp

                        <tr>
                            <td>
                                <div class="cart-product-cell">
                                    <div class="cart-thumb">
                                        @if ($fotoUrl)
                                            <img
                                                src="{{ $fotoUrl }}"
                                                alt="{{ $item['nama_produk'] }}"
                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                            >
                                            <span class="cart-thumb-fallback" style="display:none;">Foto</span>
                                        @else
                                            <span class="cart-thumb-fallback">Foto</span>
                                        @endif
                                    </div>
                                    <a href="{{ url('/produk/' . $item['produk_id']) }}" class="cart-product-name">
                                        {{ $item['nama_produk'] }}
                                    </a>
                                </div>
                            </td>
                            <td>{{ $item['ukuran'] ?: '-' }}</td>
                            <td>{{ !empty($item['warna']) ? $item['warna'] : '-' }}</td>
                            <td>
                                <form action="{{ url('/keranjang/' . $key) }}" method="POST" class="cart-qty-form">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        name="tipe"
                                        value="kurang"
                                        class="cart-qty-btn"
                                        {{ $item['qty'] <= 1 ? 'disabled' : '' }}
                                    >&minus;</button>
                                    <span class="cart-qty-val">{{ $item['qty'] }}</span>
                                    <button
                                        type="submit"
                                        name="tipe"
                                        value="tambah"
                                        class="cart-qty-btn"
                                        {{ $item['qty'] >= $item['stok'] ? 'disabled' : '' }}
                                    >+</button>
                                </form>
                            </td>
                            <td>Rp{{ number_format($subtotal, 0, ',', '.') }}</td>
                            <td>
                                <div class="cart-actions">
                                    <a href="{{ url('/keranjang/' . $key . '/edit') }}" class="cart-edit-btn">
                                        Edit
                                    </a>
                                    <form
                                        action="{{ url('/keranjang/' . $key) }}"
                                        method="POST"
                                        class="form-hapus-keranjang"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="button"
                                            class="cart-delete-btn btn-buka-modal-hapus"
                                            data-nama="{{ $item['nama_produk'] }}"
                                        >Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="cart-footer">
            <a href="{{ url('/pelanggan') }}" class="btn-cart cart-btn-link">
                Lanjut Belanja
            </a>

            <div class="cart-total-wrap">
                <span class="cart-total-text">Total: Rp{{ number_format($total, 0, ',', '.') }}</span>
                <a href="{{ url('/checkout') }}" id="btnCheckout" class="btn-buy-now cart-btn-link">
                    Checkout
                </a>    
            </div>
        </div>
        {{-- Pop-up Konfirmasi Hapus Produk --}}
        <div class="modal-overlay" id="modalHapus">
            <div class="modal-box">
                <h2 class="modal-title">Hapus Produk?</h2>
                <p class="modal-text">
                    Produk <strong id="namaProdukHapus"></strong> akan dihapus dari keranjang.
                </p>
                <div class="modal-actions">
                    <button type="button" class="modal-btn-cancel" id="btnBatalHapus">Batal</button>
                    <button type="button" class="modal-btn-danger" id="btnKonfirmasiHapus">Ya, Hapus</button>
                </div>
            </div>
        </div>

        {{-- Pop-up Konfirmasi Checkout --}}
        <div class="modal-overlay" id="modalCheckout">
            <div class="modal-box">
                <h2 class="modal-title">Lanjut ke Checkout?</h2>
                <p class="modal-text">
                    Pastikan ukuran, warna, dan jumlah barang sudah sesuai sebelum melanjutkan pembayaran.
                </p>
                <div class="modal-actions">
                    <button type="button" class="modal-btn-cancel" id="btnBatalCheckout">Batal</button>
                    <a href="{{ url('/checkout') }}" class="modal-btn-primary">Ya, Checkout</a>
                </div>
            </div>
        </div>

        <script>
            (function () {
                let formHapusAktif = null;

                // Pop-up Hapus Produk
                const modalHapus = document.getElementById('modalHapus');
                const namaProdukHapus = document.getElementById('namaProdukHapus');
                const btnBatalHapus = document.getElementById('btnBatalHapus');
                const btnKonfirmasiHapus = document.getElementById('btnKonfirmasiHapus');

                document.querySelectorAll('.btn-buka-modal-hapus').forEach((btn) => {
                    btn.addEventListener('click', function () {
                        formHapusAktif = this.closest('form');
                        namaProdukHapus.textContent = this.dataset.nama;
                        modalHapus.classList.add('show');
                    });
                });

                btnBatalHapus.addEventListener('click', function () {
                    formHapusAktif = null;
                    modalHapus.classList.remove('show');
                });

                btnKonfirmasiHapus.addEventListener('click', function () {
                    if (formHapusAktif) {
                        formHapusAktif.submit();
                    }
                });

                modalHapus.addEventListener('click', function (e) {
                    if (e.target === modalHapus) {
                        formHapusAktif = null;
                        modalHapus.classList.remove('show');
                    }
                });

                // Pop-up Konfirmasi Checkout
                const btnCheckout = document.getElementById('btnCheckout');
                const modalCheckout = document.getElementById('modalCheckout');
                const btnBatalCheckout = document.getElementById('btnBatalCheckout');

                if (btnCheckout && modalCheckout) {
                    btnCheckout.addEventListener('click', function (e) {
                        e.preventDefault();
                        modalCheckout.classList.add('show');
                    });

                    btnBatalCheckout.addEventListener('click', function () {
                        modalCheckout.classList.remove('show');
                    });

                    modalCheckout.addEventListener('click', function (e) {
                        if (e.target === modalCheckout) {
                            modalCheckout.classList.remove('show');
                        }
                    });
                }

                // Tutup pop-up dengan tombol Escape
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        formHapusAktif = null;
                        modalHapus.classList.remove('show');
                        if (modalCheckout) {
                            modalCheckout.classList.remove('show');
                        }
                    }
                });
            })();
        </script>
    @endif
@endsection