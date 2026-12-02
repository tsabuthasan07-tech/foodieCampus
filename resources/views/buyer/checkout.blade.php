@extends('layouts.buyer')
@section('title', 'Checkout — FoodieCampus')

@section('content')
  @php
    $codEligible = (bool) ($codEligible ?? false);
    $method = old('method', 'qris_escrow');
    if (! $codEligible && in_array($method, ['cod', 'cash'], true)) {
        $method = 'qris_escrow';
    }
    $total = $subtotal + \App\Models\Order::SERVICE_FEE;
    $storeClosed = (bool) ($storeOutsideActiveHours ?? false);
    $checkoutBlocked = (bool) ($buyerSuspended ?? false) || (bool) ($storeSuspended ?? false) || $storeClosed;
  @endphp

  <a class="back-btn" href="{{ route('buyer.cart') }}">{{ icon('arrowLeft', 16) }} Kembali ke keranjang</a>
  <h1 class="page-title">Checkout</h1>
  <p class="page-sub">Pilih metode pembayaran dan tambahkan catatan singkat untuk penjual</p>

  @if ($buyerSuspended ?? false)
    <div class="alert alert--red mt-16">
      {{ icon('alert', 16) }}
      <span>
        <b>{{ $buyerSuspensionLabel ?: 'Akun kamu sedang dibekukan.' }}</b>
        @if (! empty($buyerSuspensionReason))
          <br>Alasan: {{ $buyerSuspensionReason }}
        @endif
      </span>
    </div>
  @elseif ($storeSuspended ?? false)
    <div class="alert alert--red mt-16">
      {{ icon('alert', 16) }}
      <span>Toko ini sedang dijeda sementara oleh Admin Kampus sehingga checkout tidak dapat dilanjutkan saat ini.</span>
    </div>
  @elseif ($storeClosed)
    <div class="alert alert--red mt-16">
      {{ icon('clock', 16) }}
      <span>
        <b>Penjual sedang di luar jam aktif.</b>
        @if (! empty($storeNextOpenLabel))
          Buka kembali: <b>{{ $storeNextOpenLabel }}</b>.
        @endif
        <br>Penjual sedang tidak melayani pesanan di luar jam aktif. Silakan pesan kembali saat toko buka.
      </span>
    </div>
  @endif

  <form class="split mt-16" method="POST" action="{{ route('buyer.checkout.place') }}">
    @csrf
    <div class="stack">
      <div class="card">
        <div class="card-head"><h3>1. Koordinasi titik temu</h3><span class="badge badge--ready">Via Obrolan</span></div>
        <div class="card-body">
          <div class="alert alert--info">
            {{ icon('chat', 16) }}
            <span>Titik temu &amp; jam serah terima akan disepakati langsung dengan penjual lewat <b>Obrolan</b> setelah pesanan dibuat.</span>
          </div>
          <div class="mt-12">
            @include('partials.seller-active-hours', [
              'activeStatus' => $store['active_status'] ?? [],
              'dropdownLabel' => 'Jam Aktif Penjual',
            ])
          </div>
          <div class="field mt-16">
            <label class="label" for="checkout-note">Catatan singkat untuk penjual (opsional)</label>
            <input class="input" id="checkout-note" type="text" name="note" value="{{ old('note') }}" maxlength="255" placeholder="Contoh: Saya di Kampus 3, kosong jam 12.00">
            <div class="hint">Jika diisi, catatan ini otomatis dikirim sebagai pesan pertama di Obrolan pesananmu.</div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h3>2. Metode pembayaran</h3></div>
        <div class="card-body">
          <div class="radio-list">
            <label class="radio-card">
              <input type="radio" name="method" value="qris_escrow" @checked($method === 'ewallet' || $method === 'qris_escrow' || $method === 'midtrans')>
              <div class="grow">
                <div class="between wrap" style="gap:6px">
                  <span class="radio-card__title">Midtrans (QRIS / Virtual Account)</span>
                  <span class="badge badge--green">Direkomendasikan</span>
                </div>
                <div class="radio-card__sub">Dana aman di escrow hingga serah terima selesai. Mendukung QRIS, GoPay, ShopeePay, dan Virtual Account.</div>
              </div>
            </label>

            <label class="radio-card {{ $codEligible ? '' : 'is-disabled' }}" style="{{ $codEligible ? '' : 'opacity:0.65;cursor:not-allowed;background:#F8FAFC' }}">
              <input type="radio" name="method" value="cod" @checked($codEligible && ($method === 'cash' || $method === 'cod')) @disabled(! $codEligible)>
              <div class="grow">
                <div class="between wrap" style="gap:6px">
                  <span class="radio-card__title">Bayar Tunai di Titik Temu (COD)</span>
                  @if ($codEligible)
                    <span class="badge badge--ready">Tanpa DP · Maks Rp50.000</span>
                  @else
                    <span class="badge badge--cancel">Tidak Tersedia</span>
                  @endif
                </div>
                <div class="radio-card__sub">
                  @if ($codEligible)
                    Bayar tunai langsung saat serah terima di titik temu tanpa pembayaran di muka. Penjual akan mengunggah foto bukti serah terima.
                  @else
                    <span style="color:#DC2626;font-weight:600">{{ $codDisabledReason ?: 'COD tidak tersedia untuk pesanan ini.' }}</span>
                  @endif
                </div>
              </div>
            </label>
          </div>
        </div>
      </div>
    </div>

    <div class="card card--pad">
      <h3 style="font-size:15px;font-weight:600">Pesananmu</h3>
      <div class="list mt-8">
        @foreach ($items as $x)
          <div class="list-item">
            <div class="thumb {{ $x['p']['grad'] }} thumb--xs">@if (! empty($x['p']['image_url']))<img src="{{ cloudinary_url($x['p']['image_url'], 240) }}" alt="{{ $x['p']['name'] }}" loading="lazy" decoding="async">@else<span class="fc-thumb-fallback-icon" aria-hidden="true">{{ icon('box', 16) }}</span>@endif</div>
            <div class="grow">
              <div class="small strong">{{ $x['p']['name'] }}</div>
              @if (! empty($x['p']['has_active_promo_price']))
                <div class="fc-inline-promo-price" style="margin-top:2px">
                  <span class="tiny muted">{{ $x['qty'] }} ×</span>
                  <span class="fc-price-strike" style="font-size:11px">{{ rp($x['p']['original_unit_price'] ?? $x['p']['original_price'] ?? $x['p']['price']) }}</span>
                  <strong class="fc-price-promo" style="font-size:12px">{{ rp($x['p']['price']) }}</strong>
                  <span class="fc-discount-pill">-{{ (int) ($x['p']['discount_percentage'] ?? 0) }}%</span>
                </div>
              @else
                <div class="tiny muted">{{ $x['qty'] }} × {{ rp($x['p']['price']) }}</div>
              @endif
              @if (! empty($x['selected_options']))
                <div class="variant-badges">
                  @foreach ($x['selected_options'] as $opt)
                    <span class="variant-badge">{{ $opt['group_name'] }}: {{ $opt['option_name'] }}{{ ($opt['extra_price'] ?? 0) > 0 ? ' (+'.rp($opt['extra_price']).')' : '' }}</span>
                  @endforeach
                </div>
              @endif
            </div>
            <b class="small">{{ rp($x['p']['price'] * $x['qty']) }}</b>
          </div>
        @endforeach
      </div>
      <div class="summary mt-16">
        <div class="summary-row"><span>Subtotal</span><strong>{{ rp($subtotal) }}</strong></div>
        <div class="summary-row"><span>Biaya layanan</span><strong>{{ rp(\App\Models\Order::SERVICE_FEE) }}</strong></div>
        <div class="summary-row summary-row--total"><span>Total bayar</span><strong>{{ rp($total) }}</strong></div>
      </div>
      <div class="alert alert--info mt-16">{{ icon('chat', 15) }}<span><b>Titik temu fleksibel</b><br><span>Sepakati lokasi &amp; jam ketemuan langsung dengan penjual di Obrolan.</span></span></div>
      @if ($storeClosed)
        <button class="fc-btn-closed btn--block btn--lg mt-16" type="button" disabled>Toko Sedang Tutup</button>
      @elseif ($checkoutBlocked)
        <button class="fc-btn-closed btn--block btn--lg mt-16" type="button" disabled>Buat pesanan</button>
      @else
        <button class="fc-btn-primary btn--block btn--lg mt-16" type="submit">Buat pesanan</button>
      @endif
      <div class="tiny muted center mt-8">Dengan memesan, kamu menyetujui aturan transaksi FoodieCampus.</div>
    </div>
  </form>
@endsection
