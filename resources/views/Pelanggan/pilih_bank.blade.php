@extends('layouts.pelanggan')

@section('title', 'Pilih Bank - ' . $pesanan->kode_pesanan)

@section('content')
    <div class="qris-wrap">
        <div class="qris-card">
            <h1 class="qris-title">Pilih Bank Transfer</h1>

            <p class="bank-subtitle">
                Pilih bank tujuan untuk menampilkan kode pembayaran.
            </p>

            <div class="qris-info bank-summary">
                <p class="qris-info-line">
                    Kode pesanan: <strong>{{ $pesanan->kode_pesanan }}</strong>
                </p>
                <p class="qris-info-line">
                    Total bayar: <strong>Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</strong>
                </p>
            </div>

            @error('bank')
                <div class="bank-error" role="alert">
                    {{ $message }}
                </div>
            @enderror

            <form
                action="{{ url('/pembayaran/bank/' . $pesanan->kode_pesanan) }}"
                method="POST"
                id="formPilihBank"
                class="bank-form"
            >
                @csrf

                <div class="bank-options">
                    <label class="bank-option {{ old('bank') === 'bca' ? 'selected' : '' }}">
                        <input
                            type="radio"
                            name="bank"
                            value="bca"
                            class="bank-radio"
                            {{ old('bank') === 'bca' ? 'checked' : '' }}
                        >
                        <span class="bank-option-badge bank-badge-bca">BCA</span>
                        <span class="bank-option-text">
                            <span class="bank-option-name">BCA</span>
                            <span class="bank-option-desc">Virtual Account / Kode Pembayaran</span>
                        </span>
                    </label>

                    <label class="bank-option {{ old('bank') === 'bri' ? 'selected' : '' }}">
                        <input
                            type="radio"
                            name="bank"
                            value="bri"
                            class="bank-radio"
                            {{ old('bank') === 'bri' ? 'checked' : '' }}
                        >
                        <span class="bank-option-badge bank-badge-bri">BRI</span>
                        <span class="bank-option-text">
                            <span class="bank-option-name">BRI</span>
                            <span class="bank-option-desc">Virtual Account / Kode Pembayaran</span>
                        </span>
                    </label>
                </div>

                <button type="submit" class="qris-btn-primary bank-submit-btn" id="btnLanjutBank">
                    Lanjutkan
                </button>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('formPilihBank');
            const btn = document.getElementById('btnLanjutBank');
            const options = document.querySelectorAll('.bank-option');
            let terkirim = false;

            options.forEach(function (label) {
                const radio = label.querySelector('input[type="radio"]');
                if (!radio) return;

                radio.addEventListener('change', function () {
                    options.forEach(function (item) {
                        item.classList.remove('selected');
                    });
                    if (radio.checked) {
                        label.classList.add('selected');
                    }
                });
            });

            if (form && btn) {
                form.addEventListener('submit', function (e) {
                    const terpilih = form.querySelector('input[name="bank"]:checked');
                    if (!terpilih) {
                        return;
                    }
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