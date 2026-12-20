@extends('layouts.pelanggan')

@section('title', 'Pembayaran Transfer Bank ' . $infoBank['nama'] . ' - ' . $pesanan->kode_pesanan)

@section('content')
    <div class="qris-wrap">
        <div class="qris-card">
            <h1 class="qris-title">Pembayaran Transfer Bank</h1>

            <div class="bank-selected-pill">
                <span class="bank-option-badge {{ $bank === 'bca' ? 'bank-badge-bca' : 'bank-badge-bri' }}">
                    {{ $infoBank['nama'] }}
                </span>
                <span class="bank-selected-name">{{ $infoBank['nama_lengkap'] }}</span>
            </div>

            <p class="bank-subtitle">Masukkan kode berikut di aplikasi bank Anda</p>

            <div class="bank-code-box">
                <span class="bank-code-text" id="kodeBayarTampil">{{ $kodeBayarTampil }}</span>
            </div>

            <button
                type="button"
                class="bank-copy-btn"
                id="btnSalinKode"
                data-kode="{{ $kodeBayarRaw }}"
            >
                Salin Kode
            </button>
            <p class="bank-copy-feedback" id="copyFeedback" aria-live="polite"></p>

            <div class="qris-info">
                <p class="qris-info-line">
                    Kode pesanan: <strong>{{ $pesanan->kode_pesanan }}</strong>
                </p>
                <p class="qris-info-line">
                    Total bayar: <strong>Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</strong>
                </p>
                <p class="qris-status-line">
                    Status:
                    <span class="qris-status-badge">Menunggu pembayaran</span>
                </p>
            </div>

            <form
                action="{{ url('/pembayaran/bank/' . $pesanan->kode_pesanan . '/simulasi') }}"
                method="POST"
                id="formSimulasiBank"
                class="qris-form"
            >
                @csrf
                <button type="submit" class="qris-btn-primary" id="btnSimulasiBank">
                    Simulasi Pembayaran Selesai
                </button>
            </form>

            <a href="{{ url('/pembayaran/bank/' . $pesanan->kode_pesanan) }}" class="bank-change-link">
                Ganti Bank
            </a>

            <p class="qris-demo-note">
                Tombol ini digunakan untuk simulasi demo tugas tanpa transaksi uang asli.
            </p>
        </div>
    </div>

    <script>
        (function () {
            // Tombol Salin Kode (menyalin 12 digit tanpa spasi)
            const btnSalin = document.getElementById('btnSalinKode');
            const feedback = document.getElementById('copyFeedback');
            let timerFeedback = null;

            function tampilFeedback(pesan, berhasil) {
                if (feedback) {
                    feedback.textContent = pesan;
                }
                if (btnSalin && berhasil) {
                    btnSalin.textContent = 'Kode Disalin!';
                    btnSalin.classList.add('copied');
                }
                if (timerFeedback) {
                    clearTimeout(timerFeedback);
                }
                timerFeedback = setTimeout(function () {
                    if (feedback) feedback.textContent = '';
                    if (btnSalin) {
                        btnSalin.textContent = 'Salin Kode';
                        btnSalin.classList.remove('copied');
                    }
                }, 2000);
            }

            function salinFallback(teks) {
                const area = document.createElement('textarea');
                area.value = teks;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                let sukses = false;
                try {
                    sukses = document.execCommand('copy');
                } catch (err) {
                    sukses = false;
                }
                document.body.removeChild(area);
                return sukses;
            }

            if (btnSalin) {
                btnSalin.addEventListener('click', function () {
                    const kode = btnSalin.dataset.kode || '';
                    if (!kode) return;

                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(kode)
                            .then(function () {
                                tampilFeedback('Kode ' + kode + ' disalin ke clipboard.', true);
                            })
                            .catch(function () {
                                const ok = salinFallback(kode);
                                tampilFeedback(
                                    ok ? 'Kode ' + kode + ' disalin ke clipboard.' : 'Gagal menyalin kode.',
                                    ok
                                );
                            });
                    } else {
                        const ok = salinFallback(kode);
                        tampilFeedback(
                            ok ? 'Kode ' + kode + ' disalin ke clipboard.' : 'Gagal menyalin kode.',
                            ok
                        );
                    }
                });
            }

            // Anti-dobel klik tombol simulasi
            const form = document.getElementById('formSimulasiBank');
            const btn = document.getElementById('btnSimulasiBank');
            let terkirim = false;

            if (form && btn) {
                form.addEventListener('submit', function (e) {
                    if (terkirim) {
                        e.preventDefault();
                        return;
                    }
                    terkirim = true;
                    btn.disabled = true;
                    btn.textContent = 'Memproses...';
                });
            }
        })();
    </script>
@endsection