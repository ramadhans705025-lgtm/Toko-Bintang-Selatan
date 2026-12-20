@extends('layouts.pelanggan')

@section('title', $produk->nama_produk . ' - Bintang Selatan')

@section('content')
    @php
        $foto = $produk->foto ?? $produk->gambar ?? null;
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

        $kategoriTanpaUkuran = ['sejadah', 'sorban', 'kain kebat'];
        $kategoriProduk = strtolower(trim((string) ($produk->kategori ?? '')));
        $punyaUkuran = !in_array($kategoriProduk, $kategoriTanpaUkuran, true);
        $ukuranList = $punyaUkuran ? ['S', 'M', 'L', 'XL'] : [];
        $ukuranDefault = '';
        $kategoriTanpaUkuran = ['sejadah', 'sorban', 'kain kebat'];
        $kategoriProduk = strtolower(trim((string) ($produk->kategori ?? '')));
        $punyaUkuran = !in_array($kategoriProduk, $kategoriTanpaUkuran, true);
        $ukuranList = $punyaUkuran ? ['S', 'M', 'L', 'XL'] : [];
        $ukuranDefault = '';
        $stokMaks = max(1, (int) ($produk->stok ?? 1));
    @endphp

    <div class="detail-back-wrap">
        <a href="{{ url('/pelanggan') }}" class="btn-cart detail-back-btn">
            &larr; Kembali ke Beranda
        </a>
    </div>

    <div class="detail-grid">
        <div class="detail-photo-box">
            @if ($fotoUrl)
                <img
                    src="{{ $fotoUrl }}"
                    alt="{{ $produk->nama_produk }}"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                >
                <span style="display:none;">Foto {{ $produk->nama_produk }}</span>
            @else
                <span>Foto {{ $produk->nama_produk }}</span>
            @endif
        </div>

        <div>
            <h1 class="detail-title">{{ $produk->nama_produk }}</h1>
            <div class="detail-price">Rp{{ number_format($produk->harga, 0, ',', '.') }}</div>

            <div class="detail-meta">
                Kategori: {{ $produk->kategori ?? '-' }} &middot; Stok: {{ $produk->stok ?? 0 }}
            </div>

            <p class="detail-desc">
                Deskripsi: {{ $produk->deskripsi ?: 'Belum ada deskripsi produk.' }}
            </p>

            <form action="{{ url('/keranjang/tambah/' . $produk->id) }}" method="POST" id="formDetailProduk">
                @csrf
                <input type="hidden" name="ukuran" id="inputUkuran" value="{{ $ukuranDefault }}">
                <input type="hidden" name="aksi" id="inputAksi" value="keranjang">

                <div class="detail-label">Ukuran</div>
                <div class="size-group" id="sizeGroup">
                    @foreach ($ukuranList as $uk)
                        <button
                            type="button"
                            class="size-btn"
                            data-ukuran="{{ $uk }}"
                        >
                            {{ $uk }}
                        </button>
                    @endforeach
                </div>

                @php
                    $warnaList = collect(explode(',', (string) ($produk->warna ?? '')))
                        ->map(fn ($item) => trim($item))
                        ->filter()
                        ->values();
                @endphp

                <input type="hidden" name="warna" id="inputWarna" value="">

                @if ($warnaList->isNotEmpty())
                    <div class="detail-label">Warna</div>
                    <div class="size-group" id="colorGroup">
                        @foreach ($warnaList as $wr)
                            <button
                                type="button"
                                class="size-btn color-btn"
                                data-warna="{{ $wr }}"
                            >
                                {{ $wr }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="detail-label">Jumlah (Qty)</div>
                <div class="qty-group">
                    <button type="button" class="qty-btn" id="btnMinus">-</button>
                    <input
                        type="number"
                        name="qty"
                        id="inputQty"
                        class="qty-input"
                        value="0"
                        min="0"
                        max="{{ $stokMaks }}"
                    >
                    <button type="button" class="qty-btn" id="btnPlus">+</button>
                </div>

                <div class="action-group">
                    <button type="submit" class="btn-cart" onclick="document.getElementById('inputAksi').value='keranjang'">
                        Masukkan Keranjang
                    </button>
                    <button type="submit" class="btn-buy-now" onclick="document.getElementById('inputAksi').value='langsung'">
                        Pesan Langsung
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Pop-up Peringatan Validasi (menggantikan alert bawaan browser) --}}
    <div class="modal-overlay" id="modalPeringatan">
        <div class="modal-box">
            <h2 class="modal-title" id="judulPeringatan">Perhatian</h2>
            <p class="modal-text" id="pesanPeringatan"></p>
            <div class="modal-actions">
                <button type="button" class="modal-btn-primary" id="btnTutupPeringatan">Mengerti</button>
            </div>
        </div>
    </div>

    {{-- Pop-up Konfirmasi Masukkan Keranjang --}}
    <div class="modal-overlay" id="modalKeranjang">
        <div class="modal-box">
            <h2 class="modal-title">Masukkan Keranjang?</h2>
            <p class="modal-text">
                Produk <strong>{{ $produk->nama_produk }}</strong> (<span id="ringkasanKeranjang"></span>) akan ditambahkan ke keranjang.
            </p>
            <div class="modal-actions">
                <button type="button" class="modal-btn-cancel" id="btnBatalKeranjang">Batal</button>
                <button type="button" class="modal-btn-primary" id="btnKonfirmasiKeranjang">Ya, Masukkan</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const maxStok = {{ $stokMaks }};
            const form = document.getElementById('formDetailProduk');
            const inputUkuran = document.getElementById('inputUkuran');
            const inputWarna = document.getElementById('inputWarna');
            const inputQty = document.getElementById('inputQty');
            const inputAksi = document.getElementById('inputAksi');
            const btnMinus = document.getElementById('btnMinus');
            const btnPlus = document.getElementById('btnPlus');

            // Elemen pop-up peringatan
            const modalPeringatan = document.getElementById('modalPeringatan');
            const judulPeringatan = document.getElementById('judulPeringatan');
            const pesanPeringatan = document.getElementById('pesanPeringatan');
            const btnTutupPeringatan = document.getElementById('btnTutupPeringatan');

            // Elemen pop-up konfirmasi keranjang
            const modalKeranjang = document.getElementById('modalKeranjang');
            const ringkasanKeranjang = document.getElementById('ringkasanKeranjang');
            const btnBatalKeranjang = document.getElementById('btnBatalKeranjang');
            const btnKonfirmasiKeranjang = document.getElementById('btnKonfirmasiKeranjang');

            function tampilkanPeringatan(judul, pesan) {
                judulPeringatan.textContent = judul;
                pesanPeringatan.textContent = pesan;
                modalPeringatan.classList.add('show');
            }

            // 1. Tombol Ukuran (dikhususkan di dalam #sizeGroup)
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

            // 2. Tombol Warna (terpisah dari ukuran)
            const colorButtons = document.querySelectorAll('.color-btn');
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

            // 3. Tombol Kurang & Tambah Qty
            btnMinus.addEventListener('click', function () {
                const current = parseInt(inputQty.value || '0', 10);
                inputQty.value = Math.max(0, current - 1);
            });

            btnPlus.addEventListener('click', function () {
                const current = parseInt(inputQty.value || '0', 10);
                inputQty.value = Math.min(maxStok, current + 1);
            });

            // 4. Validasi & pop-up sebelum submit
            form.addEventListener('submit', function (e) {
                const qty = parseInt(inputQty.value || '0', 10);

                if (!inputUkuran.value) {
                    e.preventDefault();
                    tampilkanPeringatan('Ukuran Belum Dipilih', 'Silakan pilih ukuran terlebih dahulu.');
                    return;
                }

                if (colorButtons.length > 0 && !inputWarna.value) {
                    e.preventDefault();
                    tampilkanPeringatan('Warna Belum Dipilih', 'Silakan pilih warna terlebih dahulu.');
                    return;
                }

                if (qty < 1) {
                    e.preventDefault();
                    tampilkanPeringatan('Jumlah Belum Diisi', 'Jumlah (Qty) minimal 1.');
                    return;
                }

                // Tampilkan pop-up konfirmasi khusus tombol Masukkan Keranjang
                if (inputAksi.value === 'keranjang') {
                    e.preventDefault();

                    const bagian = ['Ukuran ' + inputUkuran.value];
                    if (colorButtons.length > 0 && inputWarna.value) {
                        bagian.push('Warna ' + inputWarna.value);
                    }
                    bagian.push('Qty ' + qty);

                    ringkasanKeranjang.textContent = bagian.join(', ');
                    modalKeranjang.classList.add('show');
                }
            });

            // Aksi tombol & tutup pop-up peringatan
            btnTutupPeringatan.addEventListener('click', function () {
                modalPeringatan.classList.remove('show');
            });

            modalPeringatan.addEventListener('click', function (e) {
                if (e.target === modalPeringatan) {
                    modalPeringatan.classList.remove('show');
                }
            });

            // Aksi tombol & tutup pop-up konfirmasi keranjang
            btnBatalKeranjang.addEventListener('click', function () {
                modalKeranjang.classList.remove('show');
            });

            btnKonfirmasiKeranjang.addEventListener('click', function () {
                form.submit();
            });

            modalKeranjang.addEventListener('click', function (e) {
                if (e.target === modalKeranjang) {
                    modalKeranjang.classList.remove('show');
                }
            });

            // Tutup kedua pop-up dengan tombol Escape
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    modalPeringatan.classList.remove('show');
                    modalKeranjang.classList.remove('show');
                }
            });
        })();
    </script>
@endsection