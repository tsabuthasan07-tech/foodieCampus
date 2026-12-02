@extends('layouts.buyer')
@section('title', 'Keranjang — FoodieCampus')

@section('content')
  <a class="back-btn" href="{{ route('buyer.home') }}">{{ icon('arrowLeft', 16) }} Kembali</a>

  @if (! count($items))
    <h1 class="page-title">Keranjang</h1>
    <div class="card mt-16"><div class="empty">
      <div class="empty__icon">{{ icon('bag', 26) }}</div>
      <h3>Keranjangmu masih kosong</h3>
      <p>Jelajahi menu pre-order dari penjual di kampusmu dan mulai pesan.</p>
      <a class="btn btn--sm" href="{{ route('buyer.search') }}">Cari menu</a>
    </div></div>
  @else
    <h1 class="page-title">Keranjang <span class="muted" style="font-size:15px;font-weight:600">({{ $count }} item)</span></h1>
    <div class="split mt-16">
      <div class="card">
        <div class="card-body">
          @foreach ($items as $x)
            @php $p = $x['p']; @endphp
            <div class="list-item">
              <div class="thumb {{ $p['grad'] }} thumb--sm">@if (! empty($p['image_url']))<img src="{{ cloudinary_url($p['image_url'], 240) }}" alt="{{ $p['name'] }}" loading="lazy" decoding="async">@else<span class="fc-thumb-fallback-icon" aria-hidden="true">{{ icon('box', 18) }}</span>@endif</div>
              <div class="grow">
                <div class="strong">{{ $p['name'] }}</div>
                <div class="tiny muted">{{ $p['store'] }} · {{ ! empty($p['is_preorder']) ? $p['deadline'] : 'Ready Stock' }}</div>
                @if (! empty($x['selected_options']))
                  <div class="variant-badges">
                    @foreach ($x['selected_options'] as $opt)
                      <span class="variant-badge">{{ $opt['group_name'] }}: {{ $opt['option_name'] }}{{ ($opt['extra_price'] ?? 0) > 0 ? ' (+'.rp($opt['extra_price']).')' : '' }}</span>
                    @endforeach
                  </div>
                @endif
                @if (! empty($p['has_active_promo_price']))
                  <div class="fc-inline-promo-price mt-8">
                    <span class="fc-price-strike">{{ rp($p['original_unit_price'] ?? $p['original_price'] ?? $p['price']) }}</span>
                    <strong class="price fc-price-promo" style="font-size:13px">{{ rp($p['price']) }}</strong>
                    <span class="fc-discount-pill">-{{ (int) ($p['discount_percentage'] ?? 0) }}%</span>
                  </div>
                @else
                  <div class="price mt-8" style="font-size:13px">{{ rp($p['price']) }}</div>
                @endif
              </div>
              <div class="stack" style="align-items:flex-end;gap:8px">
                <form method="POST" action="{{ route('buyer.cart.update') }}" class="qty">
                  @csrf
                  <input type="hidden" name="id" value="{{ $x['cart_item_id'] }}">
                  <button type="submit" name="op" value="minus">−</button><span>{{ $x['qty'] }}</span><button type="submit" name="op" value="plus">+</button>
                </form>
                <form method="POST" action="{{ route('buyer.cart.update') }}">
                  @csrf
                  <input type="hidden" name="id" value="{{ $x['cart_item_id'] }}">
                  <button class="fc-btn-danger-soft btn--sm" type="submit" name="op" value="remove">{{ icon('trash', 13) }} Hapus</button>
                </form>
              </div>
            </div>
          @endforeach
        </div>
      </div>
      <div class="card card--pad">
        <h3 style="font-size:15px;font-weight:600">Ringkasan pesanan</h3>
        <div class="summary mt-16">
          <div class="summary-row"><span>Subtotal ({{ $count }} item)</span><strong>{{ rp($subtotal) }}</strong></div>
          <div class="summary-row"><span>Biaya layanan</span><strong>{{ rp(\App\Models\Order::buyerServiceFee()) }}</strong></div>
          <div class="summary-row"><span>Pengiriman</span><strong>Ambil sendiri</strong></div>
          <div class="summary-row summary-row--total"><span>Total</span><strong>{{ rp($subtotal + \App\Models\Order::buyerServiceFee()) }}</strong></div>
        </div>
        @if (! empty($storeOutsideActiveHours))
          <div class="alert alert--red mt-16">
            {{ icon('clock', 15) }}
            <span>
              <b>Toko sedang di luar jam aktif.</b>
              @if (! empty($storeNextOpenLabel))
                Buka kembali: <b>{{ $storeNextOpenLabel }}</b>.
              @endif
              <br>Penjual sedang tidak melayani pesanan di luar jam aktif. Silakan pesan kembali saat toko buka.
            </span>
          </div>
          <button class="fc-btn-closed btn--block btn--lg mt-16" type="button" disabled>Toko Sedang Tutup</button>
        @else
          <a class="btn btn--block btn--lg mt-16" href="{{ route('buyer.checkout') }}">Lanjut ke checkout {{ icon('chevron', 16) }}</a>
          <div class="alert alert--info mt-16">{{ icon('clock', 15) }}<span>Pesanan dikunci setelah penjual mengonfirmasi. Pastikan jadwal dan titik temu sudah sesuai.</span></div>
        @endif
      </div>
    </div>
  @endif
@endsection
