@extends('layouts.buyer')
@section('title', 'Pembayaran — FoodieCampus')

@section('content')
  @php
    $scheme = $o['payment_scheme'] ?? ($o['method'] === 'Cash' ? 'cod_pure' : 'full_qris');
    $cashPure = $scheme === 'cod_pure';
    $codDp = $scheme === 'cod_dp';
    $payNow = $codDp ? ($o['dp_amount'] ?? 0) : order_total($o);
    $snapToken = $o['snap_token'] ?? null;
  @endphp
  <a class="back-btn" href="{{ route('buyer.orders') }}">{{ icon('arrowLeft', 16) }} Ke daftar pesanan</a>
  <div style="max-width:560px;margin:0 auto">
    <div class="card card--pad center">
      <div class="empty__icon" style="margin:0 auto 12px;background:var(--orange-50);color:var(--orange-600)">{{ icon($cashPure ? 'wallet' : 'shield', 28) }}</div>
      <div class="eyebrow">{{ $cashPure ? 'Pembayaran tunai (COD)' : ($codDp ? 'Pembayaran DP 20% (COD)' : 'Menunggu pembayaran QRIS') }}</div>
      <h1 class="page-title" style="font-size:24px;margin-top:4px">{{ $cashPure ? 'Pesanan berhasil dikunci' : ($codDp ? 'Selesaikan DP 20%' : 'Selesaikan pembayaran') }}</h1>
      <p class="page-sub">Pesanan <b>{{ $o['id'] }}</b> · {{ $o['method'] }}</p>
      <div class="price" style="font-size:32px;margin-top:14px">{{ rp($payNow) }}</div>
      <div class="small muted">
        @if ($codDp)
          Total pesanan {{ rp(order_total($o)) }} · Sisa tunai saat serah terima: <b>{{ rp($o['remaining_cash'] ?? 0) }}</b>
        @else
          Termasuk biaya layanan {{ rp($o['service_fee'] ?? \App\Models\Order::SERVICE_FEE) }}
        @endif
      </div>

      @if ($cashPure)
        <div class="alert alert--warn mt-16" style="text-align:left">{{ icon('wallet', 16) }}<span>Siapkan uang tunai <b>{{ rp($o['remaining_cash'] ?: order_total($o)) }}</b> saat serah terima di <b>{{ $o['pickup'] }}</b>, {{ $o['time'] }}. Penjual akan menandai pesanan selesai setelah pembayaran diterima.</span></div>
        <form method="POST" action="{{ route('buyer.payment.pay') }}">
          @csrf
          <button class="fc-btn-primary btn--block btn--lg mt-16" type="submit">Mengerti, pesanan dikunci</button>
        </form>
      @else
        <div class="card card--flat mt-16" style="background:#fbfbfd;text-align:left">
          <div class="card-body">
            <div class="between"><span class="small muted">Midtrans Snap (QRIS / Virtual Account)</span><span class="badge badge--wait">{{ icon('clock', 12) }} Sandbox</span></div>
            <hr class="divider">
            <div class="small strong">Cara pembayaran</div>
            <ol class="small muted" style="margin:8px 0 0;padding-left:18px;line-height:1.9">
              <li>Klik tombol <b>{{ $codDp ? 'Bayar DP 20% Sekarang' : 'Bayar Sekarang' }}</b> di bawah ini.</li>
              <li>Pilih metode <b>QRIS</b>, e-wallet, atau Virtual Account pada popup Midtrans.</li>
              <li>Selesaikan pembayaran nominal <b>{{ rp($payNow) }}</b>. Status otomatis terverifikasi.</li>
            </ol>
          </div>
        </div>
        <div class="alert alert--green mt-16" style="text-align:left">{{ icon('shield', 16) }}<span>
          @if ($codDp)
            DP 20% ({{ rp($payNow) }}) ditahan sebagai jaminan pesanan. Siapkan sisa tunai <b>{{ rp($o['remaining_cash'] ?? 0) }}</b> saat bertemu penjual di <b>{{ $o['pickup'] }}</b>.
          @else
            Dana ditahan oleh admin (escrow). Penjual baru menerima dana setelah pesanan selesai di titik temu.
          @endif
        </span></div>

        @if ($snapToken)
          <div id="fc-pay-verify-banner" class="alert alert--info mt-16" style="display:none;text-align:left;align-items:center;gap:10px" role="status" aria-live="polite">
            <span class="fc-spinner" id="fc-pay-verify-spinner" aria-hidden="true"></span>
            <span id="fc-pay-verify-text">Memverifikasi pembayaran dengan Midtrans...</span>
          </div>

          <button class="fc-btn-primary btn--block btn--lg mt-16" type="button" id="pay-button">
            {{ $codDp ? 'Bayar DP 20% Sekarang ('.rp($payNow).')' : 'Bayar Sekarang ('.rp($payNow).')' }}
          </button>

          <button class="fc-btn-primary-soft btn--block mt-8" type="button" id="fc-check-payment-btn">
            <span class="fc-spinner fc-spinner--sm" id="fc-check-spinner" style="display:none" aria-hidden="true"></span>
            <span id="fc-check-label">Cek Status Pembayaran</span>
          </button>
        @else
          <div class="alert alert--warn mt-16" style="text-align:left">
            {{ icon('alert', 16) }}<span>Token Midtrans Snap belum tersedia. Pastikan <code>MIDTRANS_SERVER_KEY</code> &amp; <code>MIDTRANS_CLIENT_KEY</code> di file <code>.env</code> sudah diisi dengan kredensial Midtrans Sandbox.</span>
          </div>
        @endif

        <form id="confirm-payment-form" method="POST" action="{{ route('buyer.payment.pay') }}">
          @csrf
          @if (! $snapToken)
            <button class="fc-btn-secondary btn--block mt-16" type="submit">Simulasikan pembayaran berhasil (Mode Lokal)</button>
          @endif
        </form>
      @endif

      <a class="fc-btn-secondary btn--block mt-8" href="{{ route('buyer.orders') }}">Bayar nanti</a>
    </div>
  </div>
@endsection

@if (! ($cashPure ?? false) && ! empty($snapToken))
  @push('scripts')
    <script src="{{ config('midtrans.snap_js_url', 'https://app.sandbox.midtrans.com/snap/snap.js') }}"
            data-client-key="{{ config('midtrans.client_key') }}"></script>
    <script>
      (function () {
        var payBtn = document.getElementById('pay-button');
        var checkBtn = document.getElementById('fc-check-payment-btn');
        var checkSpinner = document.getElementById('fc-check-spinner');
        var checkLabel = document.getElementById('fc-check-label');
        var banner = document.getElementById('fc-pay-verify-banner');
        var bannerSpinner = document.getElementById('fc-pay-verify-spinner');
        var bannerText = document.getElementById('fc-pay-verify-text');
        var snapToken = @json($snapToken);
        var verifyUrl = @json(route('buyer.orders.verify-payment', $o['id']));
        var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        var isVerifying = false;

        function setBanner(type, text, showSpinner) {
          if (!banner || !bannerText) return;
          banner.className = 'alert mt-16 ' + (type === 'error' ? 'alert--red' : (type === 'warn' ? 'alert--warn' : 'alert--info'));
          banner.style.display = 'flex';
          if (bannerSpinner) bannerSpinner.style.display = showSpinner ? 'inline-block' : 'none';
          bannerText.textContent = text;
        }

        function setButtonsBusy(busy) {
          if (payBtn) payBtn.disabled = busy;
          if (checkBtn) checkBtn.disabled = busy;
          if (checkSpinner) checkSpinner.style.display = busy ? 'inline-block' : 'none';
          if (checkLabel) checkLabel.textContent = busy ? 'Memeriksa status...' : 'Cek Status Pembayaran';
        }

        function verifyWithBackend(opts) {
          opts = opts || {};
          if (isVerifying) return;
          isVerifying = true;

          if (!opts.silent) {
            setButtonsBusy(true);
            setBanner('info', 'Memverifikasi pembayaran dengan Midtrans...', true);
          }

          fetch(verifyUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-Requested-With': 'XMLHttpRequest',
              'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({})
          })
            .then(function (r) { return r.json(); })
            .then(function (data) {
              if (data && data.paid && data.redirect_url) {
                setBanner('info', 'Pembayaran terverifikasi! Mengalihkan ke Detail Pesanan...', true);
                window.location.replace(data.redirect_url);
                return;
              }
              if (!opts.silent) {
                setBanner('warn', (data && data.message) || 'Pembayaran masih menunggu penyelesaian di Midtrans.', false);
              }
            })
            .catch(function () {
              if (!opts.silent) {
                setBanner('error', 'Gagal menghubungi server verifikasi. Silakan coba klik Cek Status Pembayaran lagi.', false);
              }
            })
            .finally(function () {
              isVerifying = false;
              if (!opts.silent) setButtonsBusy(false);
            });
        }

        if (checkBtn) {
          checkBtn.addEventListener('click', function () {
            verifyWithBackend({ silent: false });
          });
        }

        if (payBtn && snapToken) {
          payBtn.addEventListener('click', function () {
            if (typeof window.snap === 'undefined') {
              setBanner('error', 'Script Midtrans Snap belum termuat. Periksa koneksi internet atau konfigurasi Midtrans.', false);
              return;
            }
            window.snap.pay(snapToken, {
              onSuccess: function () {
                verifyWithBackend({ silent: false });
              },
              onPending: function () {
                verifyWithBackend({ silent: true });
              },
              onError: function () {
                setBanner('error', 'Pembayaran gagal diproses oleh Midtrans. Silakan coba kembali.', false);
              },
              onClose: function () {
                verifyWithBackend({ silent: true });
              }
            });
          });
        }
      })();
    </script>
  @endpush
@endif
