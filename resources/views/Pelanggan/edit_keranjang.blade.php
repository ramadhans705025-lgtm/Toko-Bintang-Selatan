@extends('layouts.pelanggan')

@section('title', 'Edit Keranjang - ' . $produk->nama_produk)

@section('content')
    @php
        $foto = $produk->foto ?? ($item['foto'] ?? null);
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

        // Aturan yang sama dengan Detail Produk: 3 kategori tanpa ukuran
        $kategoriTanpaUkuran = ['sejadah', 'sorban', 'kain kebat'];
        $kategoriProduk = strtolower(trim((string) ($produk->kategori ?? '')));
        $punyaUkuran = !in_array($kategoriProduk, $kategoriTanpaUkuran, true);
        $ukuranList = $punyaUkuran ? ['S', 'M', 'L', 'XL'] : [];

        // Pecah daftar warna dari database (dipisah koma)
        $warnaList = array_values(array_filter(
            array_map('trim', explode(',', (string) ($produk->warna ?? ''))),
            fn ($w) => $w !== ''
        ));

        // Sinkronkan pilihan lama dari keranjang agar otomatis aktif
        $ukuranAktif = trim((string) ($item['ukuran'] ?? ''));
        $ukuranCocok = '';
        foreach ($ukuranList as $uk) {
            if (strcasecmp($uk, $ukuranAktif) === 0) {
                $ukuranCocok = $uk;
                break;
            }
        }

        $warnaAktif = trim((string) ($item['warna'] ?? ''));
        $warnaCocok = '';
        foreach ($warnaList as $wr) {
            if (strcasecmp($wr, $warnaAktif) === 0) {
                $warnaCocok = $wr;
                break;
            }
        }

        $stokTersedia = max(0, (int) ($produk->stok ?? 0));
        $stokMaks = max(1, $stokTersedia);
        $qtyAktif = max(1, min($stokMaks, (int) ($item['qty'] ?? 1)));
    @endphp

    <a href="{{ url('/keranjang') }}" class="edit-cart-back">&larr; Kembali ke Keranjang</a>

    @if (session('error'))
        <div class="cart-alert cart-alert-error">
            {{ session('error') }}
        </div>
    @endif

    @if ($stokTersedia < 1)
        <div class="cart-alert cart-alert-error">
            Maaf, stok produk ini sedang habis sehingga perubahan tidak dapat disimpan.
        </div>
    @endif

    <div class="edit-cart-grid">
        <div class="edit-cart-image-box">
            @if ($fotoUrl)
                <img
                    src="{{ $fotoUrl }}"
                    alt="{{ $produk->nama_produk }}"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >
                <span class="edit-cart-image-fallback" style="display:none;">Foto produk tidak tersedia</span>
            @else
                <span class="edit-cart-image-fallback">Foto produk tidak tersedia</span>
            @endif
        </div>

        <div>
            <span class="edit-cart-badge">Edit Item Keranjang</span>
            <h1 class="edit-cart-title">{{ $produk->nama_produk }}</h1>
            <p class="edit-cart-price">Rp{{ number_format($produk->harga, 0, ',', '.') }}</p>
            <p class="edit-cart-meta">Kategori: {{ $produk->kategori }} &bull; Stok: {{ $stokTersedia }}</p>
            <p class="edit-cart-desc">{{ $produk->deskripsi }}</p>

            <form action="{{ url('/keranjang/' . $key) }}" method="POST" id="formEditKeranjang" novalidate>
                @csrf
                @method('PUT')

                <input type="hidden" name="ukuran" id="inputUkuran" value="{{ $ukuranCocok }}">
                <input type="hidden" name="warna" id="inputWarna" value="{{ $warnaCocok }}">

                @if ($punyaUkuran)
                    <div class="detail-label">Ukuran</div>
                    <div class="size-group" id="sizeGroup">
                        @foreach ($ukuranList as $uk)
                            <button
                                type="button"
                                class="size-btn {{ $ukuranCocok === $uk ? 'active' : '' }}"
                                data-ukuran="{{ $uk }}"
                            >
                                {{ $uk }}
                            </button>
                        @endforeach
                    </div>
                @endif

                @if (count($warnaList) > 0)
                    <div class="detail-label">Warna</div>
                    <div class="size-group" id="colorGroup">
                        @foreach ($warnaList as $wr)
                            <button
                                type="button"
                                class="color-btn {{ $warnaCocok === $wr ? 'active' : '' }}"
                                data-warna="{{ $wr }}"
                            >
                                {{ $wr }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="detail-label">Jumlah (Qty)</div>
                <div class="edit-cart-qty-wrap">
                    <button type="button" class="qty-btn" id="btnMinus" {{ $stokTersedia < 1 ? 'disabled' : '' }}>&minus;</button>
                    <input
                        type="number"
                        name="qty"
                        id="inputQty"
                        class="qty-input"
                        value="{{ $qtyAktif }}"
                        min="1"
                        max="{{ $stokMaks }}"
                        {{ $stokTersedia < 1 ? 'disabled' : '' }}
                    >
                    <button type="button" class="qty-btn" id="btnPlus" {{ $stokTersedia < 1 ? 'disabled' : '' }}>+</button>
                </div>

                <div class="action-group">
                    <a href="{{ url('/keranjang') }}" class="btn-cart cart-btn-link">
                        Batal
                    </a>
                    <button type="submit" class="btn-buy-now" {{ $stokTersedia < 1 ? 'disabled' : '' }}>
                        Simpan Perubahan
                    </button>
                </div>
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

    {{-- Pop-up Konfirmasi Simpan Perubahan --}}
    <div class="modal-overlay" id="modalSimpanEdit">
        <div class="modal-box">
            <h2 class="modal-title">Simpan Perubahan?</h2>
            <p class="modal-text">
                Item <strong>{{ $produk->nama_produk }}</strong> akan diperbarui menjadi <span id="ringkasanEdit"></span>.
            </p>
            <div class="modal-actions">
                <button type="button" class="modal-btn-cancel" id="btnBatalEdit">Batal</button>
                <button type="button" class="modal-btn-primary" id="btnKonfirmasiEdit">Ya, Simpan</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const stokTersedia = {{ $stokTersedia }};
            const maxStok = {{ $stokMaks }};
            const form = document.getElementById('formEditKeranjang');
            const inputUkuran = document.getElementById('inputUkuran');
            const inputWarna = document.getElementById('inputWarna');
            const inputQty = document.getElementById('inputQty');
            const btnMinus = document.getElementById('btnMinus');
            const btnPlus = document.getElementById('btnPlus');

            // Pop-up peringatan
            const modalPeringatan = document.getElementById('modalPeringatan');
            const judulPeringatan = document.getElementById('judulPeringatan');
            const pesanPeringatan = document.getElementById('pesanPeringatan');
            const btnTutupPeringatan = document.getElementById('btnTutupPeringatan');

            // Pop-up konfirmasi simpan perubahan
            const modalSimpanEdit = document.getElementById('modalSimpanEdit');
            const ringkasanEdit = document.getElementById('ringkasanEdit');
            const btnBatalEdit = document.getElementById('btnBatalEdit');
            const btnKonfirmasiEdit = document.getElementById('btnKonfirmasiEdit');

            function tampilkanPeringatan(judul, pesan) {
                judulPeringatan.textContent = judul;
                pesanPeringatan.textContent = pesan;
                modalPeringatan.classList.add('show');
            }

            // 1. Tombol Ukuran (terpisah di #sizeGroup)
            const sizeButtons = document.querySelectorAll('#sizeGroup .size-btn');
            sizeButtons.forEach((btn) => {
                btn.addEventListener('click', function () {
                    const sudahAktif = this.classList.contains('active');
                    sizeButtons.forEach((b) => b.classList.remove('active'));

                    if (sudahAktif) {
                        inputUkuran.value = '';
                    } else {
                        this.classList.add('active');
                        inputUkuran.value = this.dataset.ukuran;
                    }
                });
            });

            // 2. Tombol Warna (terpisah di #colorGroup)
            const colorButtons = document.querySelectorAll('#colorGroup .color-btn');
            colorButtons.forEach((btn) => {
                btn.addEventListener('click', function () {
                    const sudahAktif = this.classList.contains('active');
                    colorButtons.forEach((b) => b.classList.remove('active'));

                    if (sudahAktif) {
                        inputWarna.value = '';
                    } else {
                        this.classList.add('active');
                        inputWarna.value = this.dataset.warna;
                    }
                });
            });

            // 3. Tombol Kurang & Tambah Qty (minimal 1, maksimal stok)
            btnMinus.addEventListener('click', function () {
                const current = parseInt(inputQty.value || '1', 10);
                inputQty.value = Math.max(1, current - 1);
            });

            btnPlus.addEventListener('click', function () {
                const current = parseInt(inputQty.value || '1', 10);
                inputQty.value = Math.min(maxStok, current + 1);
            });

            // 4. Validasi & tampilkan pop-up konfirmasi sebelum submit
            form.addEventListener('submit', function (e) {
                e.preventDefault();

                if (stokTersedia < 1) {
                    tampilkanPeringatan('Stok Habis', 'Maaf, stok produk ini sedang habis.');
                    return;
                }

                if (sizeButtons.length > 0 && !inputUkuran.value) {
                    tampilkanPeringatan('Ukuran Belum Dipilih', 'Silakan pilih ukuran terlebih dahulu.');
                    return;
                }

                if (colorButtons.length > 0 && !inputWarna.value) {
                    tampilkanPeringatan('Warna Belum Dipilih', 'Silakan pilih warna terlebih dahulu.');
                    return;
                }

                const qty = parseInt(inputQty.value || '0', 10);
                if (Number.isNaN(qty) || qty < 1) {
                    tampilkanPeringatan('Jumlah Tidak Valid', 'Jumlah (Qty) minimal 1.');
                    return;
                }

                if (qty > stokTersedia) {
                    tampilkanPeringatan('Stok Tidak Cukup', 'Jumlah pesanan melebihi stok tersedia (' + stokTersedia + ').');
                    return;
                }

                const bagian = [];
                if (sizeButtons.length > 0 && inputUkuran.value) {
                    bagian.push('Ukuran ' + inputUkuran.value);
                }
                if (colorButtons.length > 0 && inputWarna.value) {
                    bagian.push('Warna ' + inputWarna.value);
                }
                bagian.push('Qty ' + qty);

                ringkasanEdit.textContent = bagian.join(', ');
                modalSimpanEdit.classList.add('show');
            });

            // Kontrol tutup modal peringatan
            btnTutupPeringatan.addEventListener('click', function () {
                modalPeringatan.classList.remove('show');
            });

            modalPeringatan.addEventListener('click', function (e) {
                if (e.target === modalPeringatan) {
                    modalPeringatan.classList.remove('show');
                }
            });

            // Kontrol tombol & tutup modal konfirmasi simpan
            btnBatalEdit.addEventListener('click', function () {
                modalSimpanEdit.classList.remove('show');
            });

            btnKonfirmasiEdit.addEventListener('click', function () {
                form.submit();
            });

            modalSimpanEdit.addEventListener('click', function (e) {
                if (e.target === modalSimpanEdit) {
                    modalSimpanEdit.classList.remove('show');
                }
            });

            // Tutup kedua modal dengan tombol Escape
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    modalPeringatan.classList.remove('show');
                    modalSimpanEdit.classList.remove('show');
                }
            });
        })();
    </script>
@endsection