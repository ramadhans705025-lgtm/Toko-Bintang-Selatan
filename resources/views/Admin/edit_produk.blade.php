@extends('layouts.admin')

@section('title', 'Edit Produk - Toko Bintang Selatan')

@section('content')
    <h1 class="page-title">Edit Produk</h1>

    {{-- Menampilkan pesan error jika ada isian yang belum valid --}}
    @if ($errors->any())
        <div style="max-width: 820px; background-color: #fdecea; border: 1.5px solid #c0392b; color: #922b21; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ url('/admin/produk/' . $produk->id) }}" method="POST" enctype="multipart/form-data" class="product-form">
        @csrf
        @method('PUT')

        {{-- Baris 1: Nama Produk & Kategori --}}
        <div class="form-row">
            <div class="form-group">
                <label for="nama_produk">Nama Produk</label>
                <input type="text" id="nama_produk" name="nama_produk" class="form-control" placeholder="Nama produk" value="{{ old('nama_produk', $produk->nama_produk) }}" required>
            </div>

            <div class="form-group">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="form-control" required>
                    <option value="">Pilih kategori</option>
                    <option value="Sarung" {{ old('kategori', $produk->kategori) == 'Sarung' ? 'selected' : '' }}>Sarung</option>
                    <option value="Sejadah" {{ old('kategori', $produk->kategori) == 'Sejadah' ? 'selected' : '' }}>Sejadah</option>
                    <option value="Baju Koko" {{ old('kategori', $produk->kategori) == 'Baju Koko' ? 'selected' : '' }}>Baju Koko</option>
                    <option value="Kain Kebat" {{ old('kategori', $produk->kategori) == 'Kain Kebat' ? 'selected' : '' }}>Kain Kebat</option>
                    <option value="Kopiah" {{ old('kategori', $produk->kategori) == 'Kopiah' ? 'selected' : '' }}>Kopiah</option>
                    <option value="Sorban" {{ old('kategori', $produk->kategori) == 'Sorban' ? 'selected' : '' }}>Sorban</option>
                </select>
            </div>
        </div>

        {{-- Baris 2: Merek & Ukuran --}}
        <div class="form-row">
            <div class="form-group">
                <label for="merek">Merek</label>
                <input type="text" id="merek" name="merek" class="form-control" placeholder="Merek" value="{{ old('merek', $produk->merek) }}">
            </div>

            <div class="form-group">
                <label for="ukuran">Ukuran</label>
                <select id="ukuran" name="ukuran" class="form-control">
                    <option value="">Pilih ukuran</option>
                    <option value="S" {{ old('ukuran', $produk->ukuran) == 'S' ? 'selected' : '' }}>S</option>
                    <option value="M" {{ old('ukuran', $produk->ukuran) == 'M' ? 'selected' : '' }}>M</option>
                    <option value="L" {{ old('ukuran', $produk->ukuran) == 'L' ? 'selected' : '' }}>L</option>
                    <option value="XL" {{ old('ukuran', $produk->ukuran) == 'XL' ? 'selected' : '' }}>XL</option>
                    <option value="All Size" {{ old('ukuran', $produk->ukuran) == 'All Size' ? 'selected' : '' }}>All Size</option>
                </select>
            </div>
        </div>

        {{-- Baris 2b: Warna --}}
        <div class="form-group">
            <label for="warna">Warna</label>
            <input type="text" id="warna" name="warna" class="form-control" placeholder="Contoh: Hitam, Abu, Coklat" value="{{ old('warna', $produk->warna) }}">
        </div>
        
        {{-- Baris 3: Harga & Stok --}}
        <div class="form-row">
            <div class="form-group">
                <label for="harga">Harga (Rp)</label>
                @php
                    $hargaAngka = preg_replace('/\D/', '', (string) old('harga', $produk->harga));
                @endphp
                <input type="text" id="harga" name="harga" class="form-control" inputmode="numeric" placeholder="Contoh: Rp120.000" value="{{ $hargaAngka !== '' ? 'Rp' . number_format((int) $hargaAngka, 0, ',', '.') : '' }}" required>
            </div>

            <div class="form-group">
                <label for="stok">Stok</label>
                <input type="number" id="stok" name="stok" class="form-control" min="0" placeholder="Jumlah stok" value="{{ old('stok', $produk->stok) }}">
            </div>
        </div>

        {{-- Baris 4: Deskripsi (lebar penuh) --}}
        <div class="form-group">
            <label for="deskripsi">Deskripsi</label>
            <input type="text" id="deskripsi" name="deskripsi" class="form-control" placeholder="Deskripsi produk" value="{{ old('deskripsi', $produk->deskripsi) }}">
        </div>

        {{-- Baris 5: Preview Foto Lama / Baru & Tombol Pilih Foto --}}
        <div class="photo-upload-row">
            <div class="photo-preview" id="photoPreview">
                @if ($produk->foto)
                    <img src="{{ asset('images/produk/' . $produk->foto) }}" alt="{{ $produk->nama_produk }}" style="width: 100%; height: 100%; object-fit: cover;">
                @else
                    Foto
                @endif
            </div>

            <input type="file" id="foto" name="foto" accept="image/*" hidden>
            <label for="foto" class="btn-outline">Pilih Foto</label>
        </div>

        {{-- Baris 6: Tombol Simpan Perubahan & Batal --}}
        <div class="form-actions">
            <button type="submit" class="btn-primary">Simpan Perubahan</button>
            <a href="{{ url('/admin/produk') }}" class="btn-outline">Batal</a>
        </div>

    </form>

    <script>
        // Preview Foto baru jika diganti
        const inputFoto = document.getElementById('foto');
        const previewFoto = document.getElementById('photoPreview');

        inputFoto.addEventListener('change', function () {
            const file = this.files[0];

            if (!file || !file.type.startsWith('image/')) {
                return;
            }

            const reader = new FileReader();

            reader.onload = function (e) {
                previewFoto.innerHTML = '';

                const img = document.createElement('img');
                img.src = e.target.result;
                img.alt = 'Preview Foto Produk';
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';

                previewFoto.appendChild(img);
            };

            reader.readAsDataURL(file);
        });

        // Format otomatis kolom Harga (hanya angka & format Rp120.000)
        const inputHarga = document.getElementById('harga');

        inputHarga.addEventListener('input', function () {
            const angka = this.value.replace(/\D/g, '');

            if (!angka) {
                this.value = '';
                return;
            }

            const formatRibuan = angka.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            this.value = 'Rp' + formatRibuan;
        });
    </script>
@endsection