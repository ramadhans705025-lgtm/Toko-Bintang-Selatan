<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Bintang Selatan')</title>
    <link rel="stylesheet" href="{{ asset('css/pelanggan.css') }}">
</head>
<body>
    <header class="topbar">
        <a href="{{ url('/pelanggan') }}" class="brand">Bintang Selatan</a>

        <form
            action="{{ url('/pelanggan') }}"
            method="GET"
            class="search-form"
            id="searchForm"
            data-search-url="{{ url('/cari-produk') }}"
            data-base-url="{{ url('/') }}"
            data-produk-url="{{ url('/produk') }}"
            data-pelanggan-url="{{ url('/pelanggan') }}"
        >
            @if (!empty($kategori) && $kategori !== 'Semua')
                <input type="hidden" name="kategori" id="searchKategori" value="{{ $kategori }}">
            @endif
            <input
                type="text"
                name="q"
                id="searchInput"
                value="{{ $q ?? '' }}"
                placeholder="Cari produk..."
                class="search-input"
                autocomplete="off"
            >
        </form>

        <nav class="nav-links">
            <a href="{{ url('/pelanggan') }}" class="{{ request()->is('/', 'pelanggan') ? 'active' : '' }}">Beranda</a>
            <a href="{{ url('/rekomendasi') }}" class="{{ request()->is('rekomendasi*') ? 'active' : '' }}">Rekomendasi</a>
            @php
                $jumlahKeranjang = collect(session('keranjang', []))->sum('qty');
            @endphp

            @guest
                <a href="{{ url('/keranjang') }}" class="{{ request()->is('keranjang*') ? 'active' : '' }}">
                    Keranjang{{ $jumlahKeranjang > 0 ? ' (' . $jumlahKeranjang . ')' : '' }}
                </a>
                <a href="{{ url('/login') }}">Login</a>
            @else
                @if (auth()->user()->role === 'admin')
                    <a href="{{ url('/admin') }}">Dashboard Admin</a>
                @elseif (auth()->user()->role === 'pemilik')
                    <a href="{{ url('/pemilik') }}">Dashboard Pemilik</a>
                @else
                    <a href="{{ url('/keranjang') }}" class="{{ request()->is('keranjang*') ? 'active' : '' }}">
                        Keranjang{{ $jumlahKeranjang > 0 ? ' (' . $jumlahKeranjang . ')' : '' }}
                    </a>
                @endif
                <form action="{{ url('/logout') }}" method="POST" class="nav-logout-form">
                    @csrf
                    <button type="submit" class="nav-logout-btn" title="Keluar ({{ auth()->user()->username }})">
                        Keluar
                    </button>
                </form>
            @endguest
        </nav>
    </header>

    <main class="container">
        @if (session('auth_error'))
            <div class="pelanggan-alert-error" role="alert">
                {{ session('auth_error') }}
            </div>
        @endif

        <section id="liveSearchSection" class="live-search-section" hidden aria-live="polite"></section>
        <div id="pageContent">
            @yield('content')
        </div>
    </main>

    <script>
        (function () {
            const form = document.getElementById('searchForm');
            const input = document.getElementById('searchInput');
            const kategoriInput = document.getElementById('searchKategori');
            const liveSection = document.getElementById('liveSearchSection');
            const pageContent = document.getElementById('pageContent');

            if (!form || !input || !liveSection || !pageContent) {
                return;
            }

            const searchUrl = (form.dataset.searchUrl || '/cari-produk').replace(/\/+$/, '');
            const baseUrl = (form.dataset.baseUrl || '').replace(/\/+$/, '');
            const produkUrl = (form.dataset.produkUrl || '/produk').replace(/\/+$/, '');
            const pelangganUrl = (form.dataset.pelangganUrl || '/pelanggan').replace(/\/+$/, '');
            const urlParams = new URLSearchParams(window.location.search);
            const initialHasQuery = (urlParams.get('q') || '').trim() !== '';

            let debounceTimer = null;
            let activeController = null;

            function buildFotoUrl(foto) {
                if (!foto) return '';
                const f = String(foto).trim();
                if (!f) return '';
                if (f.startsWith('http://') || f.startsWith('https://') || f.startsWith('/')) {
                    return f;
                }
                if (f.startsWith('images/')) {
                    return baseUrl + '/' + f;
                }
                return baseUrl + '/images/produk/' + f;
            }

            function formatRupiah(nilai) {
                return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(nilai) || 0);
            }

            function tampilkanHalamanAsli() {
                liveSection.hidden = true;
                liveSection.textContent = '';
                pageContent.hidden = false;
            }

            function buatPlaceholderFoto(media, namaProduk) {
                media.textContent = '';
                const placeholder = document.createElement('span');
                placeholder.className = 'live-search-placeholder';
                placeholder.textContent = 'Foto ' + (namaProduk || 'Produk');
                media.appendChild(placeholder);
            }

            function renderStatus(pesan, keyword) {
                liveSection.textContent = '';

                if (keyword) {
                    const heading = document.createElement('h1');
                    heading.className = 'live-search-title';
                    heading.textContent = 'Hasil pencarian "' + keyword + '"';
                    liveSection.appendChild(heading);
                }

                const box = document.createElement('div');
                box.className = 'live-search-empty';
                box.textContent = pesan;
                liveSection.appendChild(box);

                pageContent.hidden = true;
                liveSection.hidden = false;
            }

            function renderHasil(data, keyword, kategoriAktif) {
                const produkList = Array.isArray(data.produk) ? data.produk : [];
                liveSection.textContent = '';

                const heading = document.createElement('h1');
                heading.className = 'live-search-title';
                heading.textContent = 'Hasil pencarian "' + keyword + '"';
                liveSection.appendChild(heading);

                if (kategoriAktif && kategoriAktif !== 'Semua') {
                    const sub = document.createElement('p');
                    sub.className = 'live-search-sub';
                    sub.textContent = 'Menampilkan hasil di kategori ' + kategoriAktif + ' · ';

                    const allLink = document.createElement('a');
                    allLink.href = pelangganUrl + '?q=' + encodeURIComponent(keyword);
                    allLink.className = 'live-search-link';
                    allLink.textContent = 'Cari di semua kategori';
                    sub.appendChild(allLink);

                    liveSection.appendChild(sub);
                }

                if (produkList.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'live-search-empty';

                    const msg = document.createElement('p');
                    msg.textContent = 'Produk dengan kata kunci "' + keyword + '" tidak ditemukan.';
                    empty.appendChild(msg);

                    const resetBtn = document.createElement('button');
                    resetBtn.type = 'button';
                    resetBtn.className = 'live-search-reset-btn';
                    resetBtn.textContent = 'Reset Pencarian';
                    resetBtn.addEventListener('click', function () {
                        input.value = '';
                        if (initialHasQuery) {
                            const nextUrl = kategoriAktif && kategoriAktif !== 'Semua'
                                ? pelangganUrl + '?kategori=' + encodeURIComponent(kategoriAktif)
                                : pelangganUrl;
                            window.location.href = nextUrl;
                            return;
                        }
                        tampilkanHalamanAsli();
                        input.focus();
                    });
                    empty.appendChild(resetBtn);

                    liveSection.appendChild(empty);
                } else {
                    const grid = document.createElement('div');
                    grid.className = 'live-search-grid';

                    produkList.forEach(function (item) {
                        const card = document.createElement('article');
                        card.className = 'live-search-card';

                        const media = document.createElement('div');
                        media.className = 'live-search-media';

                        const fotoUrl = buildFotoUrl(item.foto);
                        if (fotoUrl) {
                            const img = document.createElement('img');
                            img.src = fotoUrl;
                            img.alt = item.nama_produk || 'Foto produk';
                            img.className = 'live-search-img';
                            img.addEventListener('error', function () {
                                buatPlaceholderFoto(media, item.nama_produk);
                            });
                            media.appendChild(img);
                        } else {
                            buatPlaceholderFoto(media, item.nama_produk);
                        }

                        const nama = document.createElement('h2');
                        nama.className = 'live-search-name';
                        nama.textContent = item.nama_produk || 'Tanpa Nama';

                        const meta = document.createElement('p');
                        meta.className = 'live-search-meta';
                        meta.textContent = formatRupiah(item.harga) + ' · Stok ' + (Number(item.stok) || 0);

                        const btn = document.createElement('a');
                        btn.href = produkUrl + '/' + encodeURIComponent(item.id);
                        btn.className = 'live-search-detail-btn';
                        btn.textContent = 'Lihat Detail';

                        card.appendChild(media);
                        card.appendChild(nama);
                        card.appendChild(meta);
                        card.appendChild(btn);
                        grid.appendChild(card);
                    });

                    liveSection.appendChild(grid);
                }

                pageContent.hidden = true;
                liveSection.hidden = false;
            }

            function jalankanPencarian(keyword) {
                const kategoriAktif = kategoriInput ? kategoriInput.value.trim() : '';

                if (activeController) {
                    activeController.abort();
                }

                if (keyword === '') {
                    if (initialHasQuery) {
                        const nextUrl = kategoriAktif && kategoriAktif !== 'Semua'
                            ? pelangganUrl + '?kategori=' + encodeURIComponent(kategoriAktif)
                            : pelangganUrl;
                        window.location.href = nextUrl;
                        return;
                    }
                    tampilkanHalamanAsli();
                    return;
                }

                activeController = new AbortController();
                const params = new URLSearchParams({ q: keyword });
                if (kategoriAktif && kategoriAktif !== 'Semua') {
                    params.set('kategori', kategoriAktif);
                }

                renderStatus('Mencari produk...', keyword);

                fetch(searchUrl + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' },
                    signal: activeController.signal
                })
                    .then(function (res) {
                        if (!res.ok) {
                            throw new Error('HTTP ' + res.status);
                        }
                        return res.json();
                    })
                    .then(function (data) {
                        renderHasil(data, keyword, kategoriAktif);
                    })
                    .catch(function (err) {
                        if (err && err.name === 'AbortError') {
                            return;
                        }
                        renderStatus('Gagal memuat hasil pencarian. Silakan coba lagi.', keyword);
                    });
            }

            input.addEventListener('input', function () {
                const keyword = input.value.trim();
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    jalankanPencarian(keyword);
                }, 250);
            });
        })();
    </script>
</body>
</html>