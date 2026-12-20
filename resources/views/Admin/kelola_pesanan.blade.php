    @extends('layouts.admin')

    @section('title', 'Kelola Pesanan - Toko Bintang Selatan')

    @section('content')
        {{-- Baris Judul (nanti tombol Data Penjualan & Rekap bisa ditaruh di kanan sini) --}}
        <div class="page-header">
            <h1 class="page-title">Kelola Pesanan</h1>

            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <a href="{{ url('/admin/pesanan/penjualan') }}" class="btn-outline" style="text-decoration: none;">Data Penjualan</a>
                <a href="{{ url('/admin/pesanan/rekap') }}" class="btn-primary" style="text-decoration: none;">Rekap Penjualan</a>
            </div>
        </div>

        {{-- Notifikasi sukses / error --}}
        @if (session('success'))
            <div style="background-color: #eafaf1; border: 1.5px solid #27ae60; color: #1e8449; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px;">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div style="background-color: #fdecea; border: 1.5px solid #c0392b; color: #922b21; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px;">
                {{ session('error') }}
            </div>
        @endif

        {{-- Baris Tab Filter Status --}}
        <div class="status-tabs">
            <a href="{{ url('/admin/pesanan') }}" class="tab-btn {{ $statusAktif === null ? 'active' : '' }}" style="text-decoration: none;">
                Semua
            </a>
            <a href="{{ url('/admin/pesanan?status=Menunggu') }}" class="tab-btn {{ $statusAktif === 'Menunggu' ? 'active' : '' }}" style="text-decoration: none;">
                Menunggu
            </a>
            <a href="{{ url('/admin/pesanan?status=Diproses') }}" class="tab-btn {{ $statusAktif === 'Diproses' ? 'active' : '' }}" style="text-decoration: none;">
                Diproses
            </a>
            <a href="{{ url('/admin/pesanan?status=Dikirim') }}" class="tab-btn {{ $statusAktif === 'Dikirim' ? 'active' : '' }}" style="text-decoration: none;">
                Dikirim
            </a>
            <a href="{{ url('/admin/pesanan?status=Selesai') }}" class="tab-btn {{ $statusAktif === 'Selesai' ? 'active' : '' }}" style="text-decoration: none;">
                Selesai
            </a>
        </div>

        {{-- Tabel Daftar Pesanan Aktif --}}
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesanan as $item)
                    <tr>
                    <td>{{ $item->kode_pesanan }}</td>
                    <td>{{ $item->tanggal_pesanan ? $item->tanggal_pesanan->format('d M') : '-' }}</td>
                    <td>
                        <div class="admin-customer-name">{{ $item->nama_pelanggan }}</div>
                        @if (!empty($item->no_hp))
                            <div class="admin-subtext">{{ $item->no_hp }}</div>
                        @endif
                        @if (!empty($item->alamat))
                            <div class="admin-subtext admin-subtext-address" title="{{ $item->alamat }}">
                                {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', trim($item->alamat)), 40) }}
                            </div>
                        @endif
                    </td>
                    <td>Rp{{ number_format($item->total_harga, 0, ',', '.') }}</td>
                    <td>{{ $item->status }}</td>
                        <td class="action-cell">
                            <a href="{{ url('/admin/pesanan/' . $item->id) }}" class="action-edit">Edit</a>

                            @if ($item->status === 'Selesai')
                                <button
                                    type="button"
                                    class="action-archive btn-arsip-pesanan"
                                    data-kode="{{ $item->kode_pesanan }}"
                                    data-pelanggan="{{ $item->nama_pelanggan }}"
                                    data-url="{{ url('/admin/pesanan/' . $item->id . '/arsip') }}">
                                    Arsipkan
                                </button>
                            @else
                                <button
                                    type="button"
                                    class="action-disabled"
                                    disabled
                                    title="Hanya pesanan Selesai yang bisa diarsipkan">
                                    Arsipkan
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: #666666; padding: 24px;">
                            Belum ada pesanan pada kategori ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Modal Konfirmasi Arsipkan Pesanan --}}
        <div class="modal-overlay" id="modalArsip">
            <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalArsipTitle">
                <h2 class="modal-title" id="modalArsipTitle">Arsipkan Pesanan?</h2>
                <p class="modal-text">
                    Pesanan <strong id="kodePesananArsip"></strong> milik <strong id="pelangganPesananArsip"></strong> akan disembunyikan dari daftar aktif. Data tetap tersimpan aman di database.
                </p>

                <div class="modal-actions">
                    <button type="button" class="btn-outline" id="btnBatalArsip">Batal</button>

                    <form id="formArsipPesanan" method="POST" style="margin: 0;">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-danger" style="background-color: #b45309; border-color: #b45309;">Ya, Arsipkan</button>
                    </form>
                </div>
            </div>
        </div>

        <script>
            const modalArsip = document.getElementById('modalArsip');
            const kodePesananArsip = document.getElementById('kodePesananArsip');
            const pelangganPesananArsip = document.getElementById('pelangganPesananArsip');
            const formArsipPesanan = document.getElementById('formArsipPesanan');
            const btnBatalArsip = document.getElementById('btnBatalArsip');
            const tombolArsip = document.querySelectorAll('.btn-arsip-pesanan');

            // Buka modal & isi info pesanan + tujuan arsip
            tombolArsip.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    kodePesananArsip.textContent = this.dataset.kode;
                    pelangganPesananArsip.textContent = this.dataset.pelanggan;
                    formArsipPesanan.action = this.dataset.url;
                    modalArsip.classList.add('show');
                });
            });

            // Tutup modal saat klik "Batal"
            btnBatalArsip.addEventListener('click', function () {
                modalArsip.classList.remove('show');
            });

            // Tutup modal saat klik area gelap di luar kotak
            modalArsip.addEventListener('click', function (e) {
                if (e.target === modalArsip) {
                    modalArsip.classList.remove('show');
                }
            });

            // Tutup modal saat tekan tombol Esc
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modalArsip.classList.contains('show')) {
                    modalArsip.classList.remove('show');
                }
            });
        </script>
    @endsection