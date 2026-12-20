@extends('layouts.admin')

@section('title', 'Kelola Produk - Toko Bintang Selatan')

@section('content')
    {{-- Baris Judul & Tombol Tambah --}}
    <div class="page-header">
        <h1 class="page-title">Kelola Produk</h1>
        <a href="{{ url('/admin/produk/tambah') }}" class="btn-primary">+ Tambah Produk</a>
    </div>

    {{-- Pesan sukses setelah tambah / hapus produk --}}
    @if (session('success'))
        <div style="background-color: #eafaf1; border: 1.5px solid #27ae60; color: #1e8449; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px;">
            {{ session('success') }}
        </div>
    @endif

    {{-- Form Pencarian & Filter Kategori --}}
    <form action="{{ url('/admin/produk') }}" method="GET" style="display: flex; align-items: center; gap: 10px; margin-bottom: 18px; flex-wrap: wrap;">
        <input
            type="text"
            name="cari"
            value="{{ request('cari') }}"
            placeholder="Cari nama produk..."
            style="flex: 1; min-width: 220px; padding: 8px 12px; border: 1.5px solid #999999; border-radius: 6px; font-size: 14px; background-color: #ffffff;"
        >

        <select
            name="kategori"
            onchange="this.form.submit()"
            style="padding: 8px 12px; border: 1.5px solid #999999; border-radius: 6px; font-size: 14px; background-color: #ffffff; cursor: pointer;"
        >
            <option value="">Semua kategori</option>
            @foreach ($daftarKategori as $kat)
                <option value="{{ $kat }}" {{ request('kategori') === $kat ? 'selected' : '' }}>
                    {{ $kat }}
                </option>
            @endforeach
        </select>

        @if (request()->filled('cari') || request()->filled('kategori'))
            <a href="{{ url('/admin/produk') }}" class="btn-outline" style="text-decoration: none; white-space: nowrap;">Reset</a>
        @endif
    </form>

    {{-- Tabel Daftar Produk --}}
    <table class="data-table">
        <thead>
            <tr>
                <th>Produk</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($produk as $item)
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 12px;">
                            @if ($item->foto)
                                <img src="{{ asset('images/produk/' . $item->foto) }}" alt="{{ $item->nama_produk }}" style="width: 48px; height: 48px; object-fit: cover; border-radius: 6px; border: 1px solid #cccccc;">
                            @else
                                <div style="width: 48px; height: 48px; background-color: #eaeaea; border: 1px solid #cccccc; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 11px; color: #666666;">
                                    No Foto
                                </div>
                            @endif
                            <span>{{ $item->nama_produk }}</span>
                        </div>
                    </td>
                    <td>{{ $item->kategori }}</td>
                    <td>Rp{{ number_format($item->harga, 0, ',', '.') }}</td>
                    <td>{{ $item->stok }}</td>
                    <td class="action-cell">
                        <a href="{{ url('/admin/produk/' . $item->id . '/edit') }}" class="action-edit">Edit</a>

                        <button
                            type="button"
                            class="action-delete btn-hapus-produk"
                            data-nama="{{ $item->nama_produk }}"
                            data-url="{{ url('/admin/produk/' . $item->id) }}"
                            style="background: none; border: none; padding: 0; font: inherit; cursor: pointer;">
                            Hapus
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #666666; padding: 24px;">
                        Belum ada data produk. Klik tombol <strong>+ Tambah Produk</strong> untuk menambahkan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
    {{-- Modal Konfirmasi Hapus Produk --}}
    <div class="modal-overlay" id="modalHapus">
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalHapusTitle">
            <h2 class="modal-title" id="modalHapusTitle">Hapus Produk?</h2>
            <p class="modal-text">
                Produk <strong id="namaProdukHapus"></strong> akan dihapus dari katalog.
            </p>

            <div class="modal-actions">
                <button type="button" class="btn-outline" id="btnBatalHapus">Batal</button>

                <form id="formHapusProduk" method="POST" style="margin: 0;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger">Ya, Hapus</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        const modalHapus = document.getElementById('modalHapus');
        const namaProdukHapus = document.getElementById('namaProdukHapus');
        const formHapusProduk = document.getElementById('formHapusProduk');
        const btnBatalHapus = document.getElementById('btnBatalHapus');
        const tombolHapus = document.querySelectorAll('.btn-hapus-produk');

        // Buka modal & isi nama produk + tujuan hapus
        tombolHapus.forEach(function (btn) {
            btn.addEventListener('click', function () {
                namaProdukHapus.textContent = this.dataset.nama;
                formHapusProduk.action = this.dataset.url;
                modalHapus.classList.add('show');
            });
        });

        // Tutup modal saat klik "Batal"
        btnBatalHapus.addEventListener('click', function () {
            modalHapus.classList.remove('show');
        });

        // Tutup modal saat klik area gelap di luar kotak
        modalHapus.addEventListener('click', function (e) {
            if (e.target === modalHapus) {
                modalHapus.classList.remove('show');
            }
        });

        // Tutup modal saat tekan tombol Esc
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modalHapus.classList.contains('show')) {
                modalHapus.classList.remove('show');
            }
        });
    </script>
@endsection