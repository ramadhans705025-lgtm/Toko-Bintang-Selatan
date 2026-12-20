@extends('layouts.pelanggan')

@section('title', $mode === 'langsung' ? 'Pesan Langsung' : 'Checkout Pesanan')

@section('content')
    @php
        $isLangsung = $mode === 'langsung';
        $itemLangsung = $isLangsung ? $items[0] : null;
        $totalQty = array_sum(array_column($items, 'qty'));
        $metodeTerpilih = old('metode_pembayaran', 'Transfer Bank');

        $ambilFotoUrl = function ($foto) {
            $fotoClean = $foto ? ltrim($foto, '/') : null;
            if (!$fotoClean) {
                return null;
            }
            if (str_starts_with($fotoClean, 'http')) {
                return $fotoClean;
            }
            if (str_starts_with($fotoClean, 'images/')) {
                return asset($fotoClean);
            }
            return asset('images/produk/' . $fotoClean);
        };
    @endphp

    <a
        href="{{ $isLangsung ? url('/produk/' . $itemLangsung['produk_id']) : url('/keranjang') }}"
        class="checkout-back"
    >
        &larr; {{ $isLangsung ? 'Kembali ke Detail Produk' : 'Kembali ke Keranjang' }}
    </a>

    <div class="checkout-header">
        <span class="checkout-badge">
            {{ $isLangsung ? 'Pesan Langsung' : 'Checkout Keranjang' }}
        </span>
        <h1 class="checkout-title">
            {{ $isLangsung ? 'Ringkasan Pesanan Langsung' : 'Checkout & Konfirmasi Pesanan' }}
        </h1>
        <p class="checkout-subtitle">
            {{ $isLangsung
                ? 'Periksa detail produk yang sudah Anda pilih, lalu lengkapi data pengiriman untuk melanjutkan checkout dan pembayaran.'
                : 'Periksa daftar produk di keranjang Anda, lalu lengkapi data pengiriman untuk membuat pesanan.' }}
        </p>
    </div>

    @if (session('error'))
        <div class="cart-alert cart-alert-error">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="cart-alert cart-alert-error">
            <ul class="checkout-error-list">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="checkout-grid">
        {{-- Kolom Kiri: Ringkasan Produk --}}
        <div class="checkout-card">
            <h2 class="checkout-card-title">
                {{ $isLangsung ? 'Detail Produk' : 'Ringkasan Belanja (' . $totalQty . ' barang)' }}
            </h2>

            @if ($isLangsung)
                @php
                    $fotoLangsung = $ambilFotoUrl($itemLangsung['foto'] ?? null);
                @endphp
                <div class="checkout-single-item">
                    <div class="checkout-single-image">
                        @if ($fotoLangsung)
                            <img
                                src="{{ $fotoLangsung }}"
                                alt="{{ $itemLangsung['nama_produk'] }}"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                            >
                            <span class="checkout-img-fallback" style="display:none;">Tanpa Foto</span>
                        @else
                            <span class="checkout-img-fallback">Tanpa Foto</span>
                        @endif
                    </div>

                    <div class="checkout-single-info">
                        <h3 class="checkout-product-name">{{ $itemLangsung['nama_produk'] }}</h3>

                        <div class="checkout-detail-rows">
                            @if ($itemLangsung['ukuran'] !== '')
                                <div class="checkout-detail-row">
                                    <span class="checkout-detail-label">Ukuran</span>
                                    <span class="checkout-detail-value">{{ $itemLangsung['ukuran'] }}</span>
                                </div>
                            @endif

                            @if ($itemLangsung['warna'] !== '')
                                <div class="checkout-detail-row">
                                    <span class="checkout-detail-label">Warna</span>
                                    <span class="checkout-detail-value">{{ $itemLangsung['warna'] }}</span>
                                </div>
                            @endif

                            <div class="checkout-detail-row">
                                <span class="checkout-detail-label">Harga Satuan</span>
                                <span class="checkout-detail-value">Rp{{ number_format($itemLangsung['harga_satuan'], 0, ',', '.') }}</span>
                            </div>

                            <div class="checkout-detail-row">
                                <span class="checkout-detail-label">Jumlah (Qty)</span>
                                <span class="checkout-detail-value">{{ $itemLangsung['qty'] }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="checkout-item-list">
                    @foreach ($items as $item)
                        @php
                            $fotoItem = $ambilFotoUrl($item['foto'] ?? null);
                            $variasi = [];
                            if ($item['ukuran'] !== '') {
                                $variasi[] = 'Ukuran: ' . $item['ukuran'];
                            }
                            if ($item['warna'] !== '') {
                                $variasi[] = 'Warna: ' . $item['warna'];
                            }
                        @endphp
                        <div class="checkout-item-row">
                            <div class="checkout-item-thumb">
                                @if ($fotoItem)
                                    <img
                                        src="{{ $fotoItem }}"
                                        alt="{{ $item['nama_produk'] }}"
                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                    >
                                    <span class="checkout-img-fallback" style="display:none;">Foto</span>
                                @else
                                    <span class="checkout-img-fallback">Foto</span>
                                @endif
                            </div>

                            <div class="checkout-item-info">
                                <div class="checkout-item-name">{{ $item['nama_produk'] }}</div>
                                @if (count($variasi) > 0)
                                    <div class="checkout-item-meta">{{ implode(' • ', $variasi) }}</div>
                                @endif
                                <div class="checkout-item-meta">
                                    {{ $item['qty'] }} &times; Rp{{ number_format($item['harga_satuan'], 0, ',', '.') }}
                                </div>
                            </div>

                            <div class="checkout-item-subtotal">
                                Rp{{ number_format($item['subtotal'], 0, ',', '.') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="checkout-total-box">
                <div class="checkout-total-row">
                    <span>Total Barang</span>
                    <span>{{ $totalQty }} item</span>
                </div>
                <div class="checkout-total-row checkout-total-grand">
                    <span>Total Bayar</span>
                    <span>Rp{{ number_format($totalHarga, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Form Data Pembeli & Pembayaran --}}
        <div class="checkout-card">
            <h2 class="checkout-card-title">Data Pengiriman & Pembayaran</h2>

            <form action="{{ url('/checkout') }}" method="POST" id="formCheckout" novalidate>
                @csrf
                <input type="hidden" name="mode" value="{{ $mode }}">

                <div class="checkout-field">
                    <label for="namaPelanggan" class="checkout-label">Nama Lengkap / Penerima</label>
                    <input
                        type="text"
                        id="namaPelanggan"
                        name="nama_pelanggan"
                        class="checkout-input"
                        value="{{ old('nama_pelanggan') }}"
                        maxlength="150"
                        placeholder="Masukkan nama lengkap penerima"
                        required
                    >
                </div>

                <div class="checkout-field">
                    <label for="noHp" class="checkout-label">No. HP / WhatsApp</label>
                    <input
                        type="tel"
                        id="noHp"
                        name="no_hp"
                        class="checkout-input"
                        value="{{ old('no_hp') }}"
                        maxlength="30"
                        placeholder="Contoh: 081234567890"
                        required
                    >
                </div>

                <div class="checkout-field">
                    <label for="alamat" class="checkout-label">Alamat Lengkap</label>
                    <textarea
                        id="alamat"
                        name="alamat"
                        class="checkout-textarea"
                        rows="3"
                        maxlength="1000"
                        placeholder="Jalan, RT/RW, Desa/Kelurahan, Kecamatan, Kota/Kabupaten"
                        required
                    >{{ old('alamat') }}</textarea>
                </div>

                <div class="checkout-field">
                    <div class="checkout-label">Metode Pembayaran</div>
                    <div class="checkout-payment-group">
                        @foreach (['Transfer Bank', 'QRIS'] as $metode)
                            <label class="checkout-payment-option">
                                <input
                                    type="radio"
                                    name="metode_pembayaran"
                                    value="{{ $metode }}"
                                    {{ $metodeTerpilih === $metode ? 'checked' : '' }}
                                >
                                <span>{{ $metode }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="checkout-field">
                    <label for="catatan" class="checkout-label">Catatan <span class="checkout-optional">(opsional)</span></label>
                    <textarea
                        id="catatan"
                        name="catatan"
                        class="checkout-textarea"
                        rows="2"
                        maxlength="500"
                        placeholder="Contoh: Titip di pos satpam atau kirim sore hari"
                    >{{ old('catatan') }}</textarea>
                </div>

                <button type="submit" class="checkout-submit-btn">
                    {{ $isLangsung ? 'Checkout & Bayar' : 'Buat Pesanan' }}
                </button>
            </form>
        </div>
    </div>

    {{-- Pop-up Peringatan Validasi --}}
    <div class="modal-overlay" id="modalPeringatan">
        <div class="modal-box">
            <h2 class="modal-title" id="judulPeringatan">Perhatian</h2>
            <p class="modal-text" id="pesanPeringatan"></p>
            <div class="modal-actions">
                <button type="button" class="modal-btn-primary" id="btnTutupPeringatan">Mengerti</button>
            </div>
        </div>
    </div>

    {{-- Pop-up Konfirmasi Checkout --}}
    <div class="modal-overlay" id="modalKonfirmasiCheckout">
        <div class="modal-box">
            <h2 class="modal-title">
                {{ $isLangsung ? 'Konfirmasi Checkout & Bayar' : 'Konfirmasi Buat Pesanan' }}
            </h2>
            <p class="modal-text">
                Pesanan atas nama <strong id="ringkasanNama"></strong> dengan metode pembayaran
                <strong id="ringkasanMetode"></strong> dan total
                <strong>Rp{{ number_format($totalHarga, 0, ',', '.') }}</strong> akan diproses.
            </p>
            <div class="modal-actions">
                <button type="button" class="modal-btn-cancel" id="btnBatalCheckout">Batal</button>
                <button type="button" class="modal-btn-primary" id="btnKonfirmasiCheckout">
                    {{ $isLangsung ? 'Ya, Lanjutkan' : 'Ya, Buat Pesanan' }}
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('formCheckout');
            const inputNama = document.getElementById('namaPelanggan');
            const inputNoHp = document.getElementById('noHp');
            const inputAlamat = document.getElementById('alamat');

            const modalPeringatan = document.getElementById('modalPeringatan');
            const judulPeringatan = document.getElementById('judulPeringatan');
            const pesanPeringatan = document.getElementById('pesanPeringatan');
            const btnTutupPeringatan = document.getElementById('btnTutupPeringatan');

            const modalKonfirmasi = document.getElementById('modalKonfirmasiCheckout');
            const ringkasanNama = document.getElementById('ringkasanNama');
            const ringkasanMetode = document.getElementById('ringkasanMetode');
            const btnBatal = document.getElementById('btnBatalCheckout');
            const btnKonfirmasi = document.getElementById('btnKonfirmasiCheckout');

            let sedangMengirim = false;

            function tampilkanPeringatan(judul, pesan) {
                judulPeringatan.textContent = judul;
                pesanPeringatan.textContent = pesan;
                modalPeringatan.classList.add('show');
            }

            form.addEventListener('submit', function (e) {
                e.preventDefault();

                const nama = inputNama.value.trim();
                const noHp = inputNoHp.value.trim();
                const alamat = inputAlamat.value.trim();
                const metodeDipilih = form.querySelector('input[name="metode_pembayaran"]:checked');

                if (!nama) {
                    tampilkanPeringatan('Nama Belum Diisi', 'Silakan masukkan nama lengkap penerima terlebih dahulu.');
                    return;
                }

                if (!noHp) {
                    tampilkanPeringatan('No. HP Belum Diisi', 'Silakan masukkan nomor HP atau WhatsApp yang dapat dihubungi.');
                    return;
                }

                if (!alamat) {
                    tampilkanPeringatan('Alamat Belum Diisi', 'Silakan lengkapi alamat pengiriman terlebih dahulu.');
                    return;
                }

                if (!metodeDipilih) {
                    tampilkanPeringatan('Metode Pembayaran Belum Dipilih', 'Silakan pilih salah satu metode pembayaran.');
                    return;
                }

                ringkasanNama.textContent = nama;
                ringkasanMetode.textContent = metodeDipilih.value;
                modalKonfirmasi.classList.add('show');
            });

            btnTutupPeringatan.addEventListener('click', function () {
                modalPeringatan.classList.remove('show');
            });

            modalPeringatan.addEventListener('click', function (e) {
                if (e.target === modalPeringatan) {
                    modalPeringatan.classList.remove('show');
                }
            });

            btnBatal.addEventListener('click', function () {
                modalKonfirmasi.classList.remove('show');
            });

            btnKonfirmasi.addEventListener('click', function () {
                if (sedangMengirim) {
                    return;
                }
                sedangMengirim = true;
                btnKonfirmasi.disabled = true;
                btnKonfirmasi.textContent = 'Memproses...';
                form.submit();
            });

            modalKonfirmasi.addEventListener('click', function (e) {
                if (e.target === modalKonfirmasi && !sedangMengirim) {
                    modalKonfirmasi.classList.remove('show');
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !sedangMengirim) {
                    modalPeringatan.classList.remove('show');
                    modalKonfirmasi.classList.remove('show');
                }
            });
        })();
    </script>
@endsection