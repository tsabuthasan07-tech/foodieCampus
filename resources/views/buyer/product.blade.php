@extends('layouts.buyer')
@section('title', $p['name'].' — FoodieCampus')

@section('content')
  @php
    $isPo = (bool) ($p['is_preorder'] ?? false);
    $isReadyLimited = (bool) ($p['is_ready_limited'] ?? false);
    $readyQty = (int) ($p['ready_stock_qty'] ?? 0);
    $maxOrderQty = max(1, (int) ($p['max_order_qty'] ?? 20));
    $isSoldOut = (bool) ($p['is_sold_out'] ?? false);
    $poSoldOut = $isPo && (int) ($p['quota'] ?? 0) <= 0;
    $storeActiveStatus = $store['active_status'] ?? [];
    $storeClosed = ! (bool) ($p['store_is_open'] ?? true)
        || ((bool) ($storeActiveStatus['has_schedule'] ?? false) && ! (bool) ($storeActiveStatus['is_active_now'] ?? false));
    $storeNextOpenLabel = $storeActiveStatus['next_slot_label'] ?? null;
    $cannotOrder = $isSoldOut || $storeClosed;
    $showLowAlert = (bool) ($p['show_low_stock_alert'] ?? false);
    $used = max(0, ($p['totalQuota'] ?? 0) - ($p['quota'] ?? 0));
    $pct = ($p['totalQuota'] ?? 0) > 0 ? round(($used / $p['totalQuota']) * 100) : 0;
  @endphp

  <a class="back-btn" href="{{ route('buyer.search') }}">{{ icon('arrowLeft', 16) }} Kembali ke menu</a>

  {{-- Form tambah ke keranjang; tombol & input di bawah terhubung lewat atribut form="add-form" --}}
  <form id="add-form" method="POST" action="{{ route('buyer.cart.add') }}">
    @csrf
    <input type="hidden" name="id" value="{{ $p['id'] }}">
    <input type="hidden" name="qty" value="1" max="{{ $maxOrderQty }}" data-qty-input data-price="{{ $p['effective_price'] ?? $p['price'] }}" data-max-qty="{{ $maxOrderQty }}">
  </form>

  <div class="split">
    <div>
      @php
        $gallery = ! empty($p['gallery_images']) ? $p['gallery_images'] : (! empty($p['image_url']) ? [$p['image_url']] : []);
        $galleryCount = count($gallery);
      @endphp
      <div class="thumb thumb--lg {{ $p['grad'] }} fc-buyer-main-photo {{ $galleryCount > 0 ? 'is-zoomable' : '' }}" id="fc-buyer-main-wrap">
        @if ($galleryCount > 0)
          <img id="fc-buyer-main-img" src="{{ cloudinary_url($gallery[0], 1200) }}" alt="{{ $p['name'] }}" class="fc-buyer-main-img" decoding="async">
          @if ($galleryCount > 1)
            <button type="button" class="fc-gallery-arrow fc-gallery-arrow--prev" id="fc-gallery-prev" aria-label="Foto sebelumnya">‹</button>
            <button type="button" class="fc-gallery-arrow fc-gallery-arrow--next" id="fc-gallery-next" aria-label="Foto berikutnya">›</button>
            <span class="fc-gallery-count-pill" id="fc-gallery-count-pill">1 / {{ $galleryCount }}</span>
          @endif
        @else
          <span class="fc-thumb-fallback-icon" aria-hidden="true">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
              <path d="M4 12h16a8 8 0 0 1-16 0Z"/><path d="M7 20h10"/><path d="M9 7V5M12 6V4M15 7V5"/>
            </svg>
          </span>
        @endif
        @if ($poSoldOut)
          <span class="quota-pill" style="background:#FEF2F2;color:#DC2626">Kuota PO habis</span>
        @elseif ($isPo)
          <span class="deadline-pill">{{ icon('clock', 12) }} {{ $p['deadline'] }}</span>
          <span class="quota-pill">Sisa {{ $p['quota'] }} porsi</span>
        @elseif ($isReadyLimited)
          <span class="quota-pill" style="background:var(--orange-50);color:var(--orange-600)">Hampir habis · {{ $readyQty }} porsi</span>
        @elseif ($isSoldOut)
          <span class="quota-pill" style="background:#FEF2F2;color:#DC2626">Stok habis</span>
        @else
          <span class="quota-pill" style="background:var(--green-50);color:var(--green-600)">Ready stock</span>
        @endif
      </div>

      @if ($galleryCount > 1)
        <div class="fc-gallery-thumbs" id="fc-gallery-thumbs">
          @foreach ($gallery as $gIdx => $gUrl)
            <button type="button" class="fc-gallery-thumb {{ $gIdx === 0 ? 'is-active' : '' }}" data-gallery-idx="{{ $gIdx }}" aria-label="Lihat foto {{ $gIdx + 1 }}">
              <img src="{{ cloudinary_url($gUrl, 240) }}" alt="{{ $p['name'] }} — foto {{ $gIdx + 1 }}" loading="lazy" decoding="async">
            </button>
          @endforeach
        </div>
      @endif

      <div class="card card--pad mt-16">
        <div class="between wrap" style="align-items:flex-start">
          <div>
            <span class="badge badge--ready">{{ $p['cat'] }}</span>
            <h1 class="page-title product-title" style="font-size:25px;margin-top:8px">{{ $p['name'] }}</h1>
            <div class="row small muted mt-8">
              @if (! empty($p['rating']))
                <span class="star">★</span> <b>{{ number_format((float) $p['rating'], 1) }}</b> ·
              @endif
              @if ((int) ($p['sold'] ?? 0) > 0)
                {{ (int) $p['sold'] }} terjual ·
              @else
                Menu baru ·
              @endif
              oleh <b>{{ $p['store'] }}</b>
            </div>
          </div>
          @if (! empty($p['has_active_promo_price']))
            <div style="text-align:right">
              <div class="fc-inline-promo-price" style="justify-content:flex-end;margin-bottom:2px">
                <span class="fc-price-strike" style="font-size:13px">{{ rp($p['original_price'] ?? $p['price']) }}</span>
                <span class="fc-discount-pill">-{{ (int) ($p['discount_percentage'] ?? 0) }}%</span>
              </div>
              <div class="price fc-price-promo" style="font-size:24px">{{ rp($p['effective_price'] ?? $p['price']) }}</div>
              <div class="tiny" style="color:#EA580C;font-weight:700">Harga Promo Hari Ini</div>
            </div>
          @else
            <div class="price" style="font-size:24px">{{ rp($p['effective_price'] ?? $p['price']) }}</div>
          @endif
        </div>
        <hr class="divider">
        <p class="small" style="line-height:1.7;color:#4b5063">{{ $p['desc'] }}</p>
        <div class="row wrap mt-16">
          <span class="badge badge--gray">{{ icon('pin', 12) }} {{ $p['pickup'] }}</span>
          @if (! empty($p['is_preorder']))
            <span class="badge badge--gray">{{ icon('clock', 12) }} {{ $p['deadline'] }}</span>
            <span class="badge badge--ready">Pre-order</span>
          @else
            <span class="badge badge--green">Ready Stock</span>
          @endif
        </div>
      </div>

      <div class="card mt-16">
        <div class="card-head"><h3>Ulasan pembeli</h3><span class="small muted">0 ulasan</span></div>
        <div class="card-body">
          <div class="small muted">Belum ada ulasan pembeli untuk menu ini.</div>
        </div>
      </div>
    </div>

    <aside class="stack">
      <div class="card card--pad">
        @if ($poSoldOut)
          <div class="between"><span class="badge badge--cancel"><span class="badge__dot"></span>Kuota PO Habis</span><span class="small muted">{{ $p['deadline'] }}</span></div>
          <div class="tiny muted mt-8">Kuota Pre-Order untuk menu ini sudah penuh. Pantau kembali sesi PO berikutnya.</div>
        @elseif ($isPo)
          <div class="between"><span class="badge badge--ready"><span class="badge__dot"></span>PO dibuka</span><span class="small muted">{{ $p['deadline'] }}</span></div>
          <div class="mt-16">
            <div class="between small"><span class="muted">Kuota terisi</span><b>{{ $used }} / {{ $p['totalQuota'] }} porsi</b></div>
            <div class="progress mt-8"><div class="progress__bar" style="width:{{ $pct }}%"></div></div>
            <div class="tiny muted mt-8">Tersisa {{ $p['quota'] }} porsi. Pesanan ditutup otomatis saat kuota habis.</div>
          </div>
          @if ($showLowAlert)
            <div class="po-low-alert mt-16">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#F97316" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:1px"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>
              <span>{{ $p['po_low_stock_message'] }} <b>(Tersisa {{ $p['quota'] }} porsi)</b></span>
            </div>
          @endif
        @elseif ($isReadyLimited)
          <div class="between"><span class="badge badge--wait"><span class="badge__dot"></span>Stok terbatas</span><span class="small muted">Tersisa {{ $readyQty }} porsi</span></div>
          <div class="po-low-alert mt-12">
            <span class="fc-status-dot fc-status-dot--warn" style="margin-top:5px" aria-hidden="true"></span>
            <span><b>Hampir habis · Tersisa {{ $readyQty }} porsi.</b> {{ $p['ready_low_stock_message'] ?: 'Segera pesan sebelum kuota habis.' }}</span>
          </div>
        @elseif (! $isSoldOut)
          <div class="between"><span class="badge badge--green"><span class="badge__dot"></span>Ready Stock</span><span class="small muted">Tersedia hari ini</span></div>
          <div class="tiny muted mt-8">Produk siap dipesan langsung tanpa menunggu jadwal Pre-Order.</div>
        @else
          <div class="between"><span class="badge badge--cancel"><span class="badge__dot"></span>Stok Habis</span><span class="small muted">Sementara tidak tersedia</span></div>
          <div class="tiny muted mt-8">Penjual menandai stok menu ini sedang habis.</div>
        @endif
        <hr class="divider">
        <div class="row" style="align-items:flex-start">{{ icon('pin', 18) }}<div><div class="small strong">{{ $p['pickup'] }}</div><div class="tiny muted">Jadwal dipilih saat checkout</div></div></div>
        <hr class="divider">
        <div class="row" style="align-items:flex-start">{{ icon('shield', 18) }}<div><div class="small strong">Pembayaran aman</div><div class="tiny muted">Dana e-wallet ditahan admin sampai pesanan selesai.</div></div></div>
      </div>

      @if (! empty($p['option_groups']))
        <div class="card card--pad">
          <div class="row" style="gap:8px;align-items:center">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#F97316" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex:none">
              <line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/>
              <line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/>
              <line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/>
              <line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>
            </svg>
            <h3 style="font-size:15px;font-weight:800;margin:0">Pilih Varian &amp; Tambahan</h3>
          </div>
          <p class="mt-4" style="font-size:13px;font-weight:500;color:#334155;margin-bottom:0">Klik kolom pilihan di bawah untuk memilih varian atau tambahan menu.</p>

          <div class="stack mt-16" style="gap:14px">
            @foreach ($p['option_groups'] as $group)
              @php
                $lowerName = mb_strtolower($group['name']);
                $iconType = match (true) {
                    str_contains($lowerName, 'pedas') || str_contains($lowerName, 'level') || str_contains($lowerName, 'sambal') => 'spicy',
                    str_contains($lowerName, 'porsi') || str_contains($lowerName, 'ukuran') || str_contains($lowerName, 'size') => 'portion',
                    str_contains($lowerName, 'topping') || str_contains($lowerName, 'tambahan') || str_contains($lowerName, 'ekstra') => 'topping',
                    default => 'other',
                };
                $oldOptId = (string) old('options.'.$group['id'], '');
                $selectedOpt = collect($group['options'])->first(fn ($o) => (string) $o['id'] === $oldOptId);
                $initialVal = $selectedOpt ? (string) $selectedOpt['id'] : '';
                $initialExtra = $selectedOpt ? (int) $selectedOpt['extra_price'] : 0;
                $initialLabel = $selectedOpt
                    ? ($selectedOpt['name'].($selectedOpt['extra_price'] > 0 ? ' (+'.rp($selectedOpt['extra_price']).')' : ''))
                    : ($group['is_required'] ? '— Klik untuk memilih '.$group['name'].' —' : 'Tanpa tambahan (Rp0)');
              @endphp
              <div class="field">
                <div class="between" style="margin-bottom:6px;gap:8px">
                  <label class="label row" style="gap:6px;margin:0;align-items:center;color:#0F172A;font-weight:600">
                    @if ($iconType === 'spicy')
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#EF4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex:none"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>
                    @elseif ($iconType === 'portion')
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#F97316" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex:none"><path d="M4 11h16a8 8 0 0 1-16 0Z"/><path d="M7 19h10"/><path d="M12 3v4"/><path d="M8 5v2"/><path d="M16 5v2"/></svg>
                    @elseif ($iconType === 'topping')
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10B981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex:none"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                    @else
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#F97316" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex:none"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                    @endif
                    <span>{{ $group['name'] }}@if ($group['is_required']) <span style="color:#EA580C">*</span>@endif</span>
                  </label>
                  @if ($group['is_required'])
                    <span class="fc-opt-badge fc-opt-badge--req">Wajib</span>
                  @else
                    <span class="fc-opt-badge fc-opt-badge--opt">Opsional</span>
                  @endif
                </div>

                <div class="fc-cdd" data-cdd>
                  <input
                    type="hidden"
                    name="options[{{ $group['id'] }}]"
                    form="add-form"
                    value="{{ $initialVal }}"
                    data-option-input
                    data-extra="{{ $initialExtra }}"
                    data-required="{{ $group['is_required'] ? '1' : '0' }}"
                    data-group-name="{{ $group['name'] }}">

                  <button type="button" class="fc-cdd-trigger {{ $initialVal !== '' ? 'has-value' : '' }}" data-cdd-trigger aria-expanded="false" aria-haspopup="listbox">
                    <span class="fc-cdd-trigger__label" data-cdd-label>{{ $initialLabel }}</span>
                    <span class="fc-cdd-trigger__chev" aria-hidden="true">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"/>
                      </svg>
                    </span>
                  </button>

                  <div class="fc-cdd-panel" data-cdd-panel role="listbox" hidden>
                    @if (! $group['is_required'])
                      <button
                        type="button"
                        class="fc-cdd-item {{ $initialVal === '' ? 'is-selected' : '' }}"
                        role="option"
                        aria-selected="{{ $initialVal === '' ? 'true' : 'false' }}"
                        data-cdd-option
                        data-value=""
                        data-extra="0"
                        data-label="Tanpa tambahan (Rp0)">
                        <span class="fc-cdd-item__text">Tanpa tambahan (Rp0)</span>
                        <span class="fc-cdd-item__right">
                          <svg class="fc-cdd-item__check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                      </button>
                    @endif

                    @foreach ($group['options'] as $opt)
                      @php
                        $isSel = (string) $opt['id'] === $initialVal;
                        $optLabel = $opt['name'].($opt['extra_price'] > 0 ? ' (+'.rp($opt['extra_price']).')' : '');
                      @endphp
                      <button
                        type="button"
                        class="fc-cdd-item {{ $isSel ? 'is-selected' : '' }}"
                        role="option"
                        aria-selected="{{ $isSel ? 'true' : 'false' }}"
                        data-cdd-option
                        data-value="{{ $opt['id'] }}"
                        data-extra="{{ (int) $opt['extra_price'] }}"
                        data-label="{{ $optLabel }}">
                        <span class="fc-cdd-item__text">{{ $opt['name'] }}</span>
                        <span class="fc-cdd-item__right">
                          @if ((int) $opt['extra_price'] > 0)
                            <span class="fc-cdd-item__extra">+{{ rp($opt['extra_price']) }}</span>
                          @endif
                          <svg class="fc-cdd-item__check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                      </button>
                    @endforeach
                  </div>
                  <div class="fc-cdd-error" data-cdd-error hidden></div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      @endif

      <div class="card card--pad buy-box">
        <div class="between"><span class="small muted">Harga satuan</span><strong id="unit-price-display">{{ rp($p['effective_price'] ?? $p['price']) }}</strong></div>
        <div class="between mt-8"><span class="small muted">Jumlah</span><div class="qty"><button type="button" data-qty-step="-1" @disabled($cannotOrder)>−</button><span data-qty-display>1</span><button type="button" data-qty-step="1" @disabled($cannotOrder)>+</button></div></div>
        <div class="summary-row summary-row--total mt-8"><span>Total Harga</span><strong data-qty-total>{{ rp($p['effective_price'] ?? $p['price']) }}</strong></div>
        @if ($storeClosed)
          <button class="fc-btn-closed btn--block btn--lg mt-16" type="button" disabled>Toko Sedang Tutup</button>
          <div class="tiny muted center mt-8">
            @if ($storeNextOpenLabel)
              Buka kembali: <b>{{ $storeNextOpenLabel }}</b>.
            @else
              Penjual sedang di luar jam aktif.
            @endif
          </div>
        @elseif ($isSoldOut)
          <button class="fc-btn-closed btn--block btn--lg mt-16" type="button" disabled>{{ $poSoldOut ? 'Kuota PO Habis' : 'Stok Habis' }}</button>
        @else
          <button class="btn btn--block btn--lg mt-16" type="submit" form="add-form">{{ icon('bag', 17) }} Tambah ke keranjang</button>
          <div class="tiny muted center mt-8">Biaya layanan {{ rp(\App\Models\Order::buyerServiceFee()) }} dihitung saat checkout.</div>
        @endif
      </div>

      <div class="card card--pad fc-seller-info-card">
        <a class="store-head" href="{{ route('buyer.store', $p['storeId']) }}" style="cursor:pointer">
          <div class="store-head__logo" style="overflow:hidden">
            @if (! empty($store['logo_url']))
              <img src="{{ cloudinary_url($store['logo_url'], 160) }}" alt="{{ $store['name'] }}" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover">
            @else
              {{ $store['initial'] ?? mb_strtoupper(mb_substr($store['name'], 0, 1)) }}
            @endif
          </div>
          <div class="grow"><div class="strong">{{ $store['name'] }}</div><div class="tiny muted">{{ $store['sold'] }} pesanan · bergabung {{ $store['since'] }}</div><span class="verified">{{ icon('shield', 13) }} Penjual terverifikasi</span></div>
          {{ icon('chevron', 18) }}
        </a>
        <div>
          @include('partials.seller-active-hours', [
            'activeStatus' => $store['active_status'] ?? [],
            'dropdownLabel' => 'Jam Aktif Penjual',
          ])
        </div>
        <form method="POST" action="{{ route('chat.start.product', $p['id']) }}">
          @csrf
          <button type="submit" class="fc-btn-primary-soft btn--block btn--sm">
            {{ icon('chat', 15) }} Chat Penjual
          </button>
        </form>
      </div>
    </aside>
  </div>

  <div class="buy-bar">
    <div><div class="tiny muted">Total <span data-qty-display>1</span> item</div><div class="price" data-qty-total>{{ rp($p['effective_price'] ?? $p['price']) }}</div></div>
    <div class="row">
      <div class="qty"><button type="button" data-qty-step="-1" @disabled($cannotOrder)>−</button><span data-qty-display>1</span><button type="button" data-qty-step="1" @disabled($cannotOrder)>+</button></div>
      @if ($storeClosed)
        <button class="fc-btn-closed" type="button" disabled>Toko Sedang Tutup</button>
      @elseif ($isSoldOut)
        <button class="fc-btn-closed" type="button" disabled>{{ $poSoldOut ? 'Kuota Habis' : 'Stok Habis' }}</button>
      @else
        <button class="btn" type="submit" form="add-form">{{ icon('bag', 16) }} Tambah</button>
      @endif
    </div>
  </div>
@endsection

@push('modals')
  <div id="fc-buyer-lightbox" class="fc-lightbox-backdrop" hidden>
    <button type="button" class="fc-lightbox-close" id="fc-lightbox-close" aria-label="Tutup pratinjau">&times;</button>
    <button type="button" class="fc-lightbox-nav fc-lightbox-nav--prev" id="fc-lightbox-prev" aria-label="Foto sebelumnya">‹</button>
    <div class="fc-lightbox-stage">
      <img id="fc-lightbox-img" class="fc-lightbox-img" src="" alt="{{ $p['name'] }}">
      <div id="fc-lightbox-counter" class="fc-lightbox-counter">1 / 1</div>
    </div>
    <button type="button" class="fc-lightbox-nav fc-lightbox-nav--next" id="fc-lightbox-next" aria-label="Foto berikutnya">›</button>
  </div>
@endpush

@push('scripts')
<script>
  (function () {
    var gallery = @json(! empty($p['gallery_images']) ? $p['gallery_images'] : (! empty($p['image_url']) ? [$p['image_url']] : []));
    if (!gallery.length) return;

    var mainWrap = document.getElementById('fc-buyer-main-wrap');
    var mainImg = document.getElementById('fc-buyer-main-img');
    var prevBtn = document.getElementById('fc-gallery-prev');
    var nextBtn = document.getElementById('fc-gallery-next');
    var countPill = document.getElementById('fc-gallery-count-pill');
    var thumbsWrap = document.getElementById('fc-gallery-thumbs');

    var lb = document.getElementById('fc-buyer-lightbox');
    var lbImg = document.getElementById('fc-lightbox-img');
    var lbCounter = document.getElementById('fc-lightbox-counter');
    var lbPrev = document.getElementById('fc-lightbox-prev');
    var lbNext = document.getElementById('fc-lightbox-next');
    var lbClose = document.getElementById('fc-lightbox-close');

    var activeIdx = 0;

    function setPhoto(idx) {
      if (!gallery.length) return;
      activeIdx = (idx + gallery.length) % gallery.length;
      if (mainImg) {
        mainImg.classList.add('is-fading');
        setTimeout(function () {
          mainImg.src = gallery[activeIdx];
          mainImg.classList.remove('is-fading');
        }, 120);
      }
      if (countPill) countPill.textContent = (activeIdx + 1) + ' / ' + gallery.length;
      if (thumbsWrap) {
        thumbsWrap.querySelectorAll('[data-gallery-idx]').forEach(function (btn) {
          btn.classList.toggle('is-active', parseInt(btn.getAttribute('data-gallery-idx'), 10) === activeIdx);
        });
      }
      if (lb && !lb.hidden && lbImg) {
        lbImg.src = gallery[activeIdx];
        if (lbCounter) lbCounter.textContent = (activeIdx + 1) + ' / ' + gallery.length;
      }
    }

    function openLightbox() {
      if (!lb || !lbImg) return;
      lbImg.src = gallery[activeIdx];
      if (lbCounter) lbCounter.textContent = (activeIdx + 1) + ' / ' + gallery.length;
      if (lbPrev) lbPrev.style.display = gallery.length > 1 ? '' : 'none';
      if (lbNext) lbNext.style.display = gallery.length > 1 ? '' : 'none';
      lb.hidden = false;
      document.body.style.overflow = 'hidden';
    }

    function closeLightbox() {
      if (!lb) return;
      lb.hidden = true;
      document.body.style.overflow = '';
    }

    if (prevBtn) prevBtn.addEventListener('click', function (e) { e.stopPropagation(); setPhoto(activeIdx - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function (e) { e.stopPropagation(); setPhoto(activeIdx + 1); });
    if (thumbsWrap) {
      thumbsWrap.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-gallery-idx]');
        if (!btn) return;
        setPhoto(parseInt(btn.getAttribute('data-gallery-idx'), 10) || 0);
      });
    }
    if (mainWrap) {
      mainWrap.addEventListener('click', function (e) {
        if (e.target.closest('button')) return;
        openLightbox();
      });
    }
    if (lbClose) lbClose.addEventListener('click', closeLightbox);
    if (lbPrev) lbPrev.addEventListener('click', function () { setPhoto(activeIdx - 1); });
    if (lbNext) lbNext.addEventListener('click', function () { setPhoto(activeIdx + 1); });
    if (lb) {
      lb.addEventListener('click', function (e) {
        if (e.target === lb) closeLightbox();
      });
    }
    document.addEventListener('keydown', function (e) {
      if (!lb || lb.hidden) return;
      if (e.key === 'Escape') closeLightbox();
      else if (e.key === 'ArrowLeft' && gallery.length > 1) setPhoto(activeIdx - 1);
      else if (e.key === 'ArrowRight' && gallery.length > 1) setPhoto(activeIdx + 1);
    });
  })();
</script>
@endpush

@push('scripts')
<script>
  (function () {
    var basePrice = {{ (int) ($p['effective_price'] ?? $p['price']) }};
    var addForm = document.getElementById('add-form');
    var qtyInput = document.querySelector('[data-qty-input]');
    var unitDisplay = document.getElementById('unit-price-display');
    var optionInputs = document.querySelectorAll('[data-option-input]');
    var dropdowns = document.querySelectorAll('[data-cdd]');
    var totalEls = document.querySelectorAll('[data-qty-total]');

    var maxQty = qtyInput ? (parseInt(qtyInput.dataset.maxQty, 10) || 20) : 20;

    function formatRp(n) {
      return 'Rp' + Number(n || 0).toLocaleString('id-ID');
    }

    function recalc() {
      var extra = 0;
      optionInputs.forEach(function (inp) {
        extra += parseInt(inp.dataset.extra || '0', 10) || 0;
      });

      var unit = basePrice + extra;
      var qty = qtyInput ? (parseInt(qtyInput.value, 10) || 1) : 1;
      if (qty > maxQty) {
        qty = maxQty;
        if (qtyInput) qtyInput.value = String(qty);
        document.querySelectorAll('[data-qty-display]').forEach(function (d) { d.textContent = String(qty); });
      }

      if (qtyInput) qtyInput.dataset.price = String(unit);
      if (unitDisplay) unitDisplay.textContent = formatRp(unit);
      totalEls.forEach(function (el) {
        el.textContent = formatRp(unit * qty);
      });
    }

    function closeAllDropdowns(exceptEl) {
      dropdowns.forEach(function (dd) {
        if (dd === exceptEl) return;
        dd.classList.remove('is-open');
        var trig = dd.querySelector('[data-cdd-trigger]');
        var panel = dd.querySelector('[data-cdd-panel]');
        if (trig) trig.setAttribute('aria-expanded', 'false');
        if (panel) panel.hidden = true;
      });
    }

    dropdowns.forEach(function (dd) {
      var trig = dd.querySelector('[data-cdd-trigger]');
      var panel = dd.querySelector('[data-cdd-panel]');
      var labelEl = dd.querySelector('[data-cdd-label]');
      var hiddenInput = dd.querySelector('[data-option-input]');
      var errEl = dd.querySelector('[data-cdd-error]');
      if (!trig || !panel || !hiddenInput) return;

      trig.addEventListener('click', function (e) {
        e.stopPropagation();
        var willOpen = !dd.classList.contains('is-open');
        closeAllDropdowns(dd);
        dd.classList.toggle('is-open', willOpen);
        trig.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        panel.hidden = !willOpen;
      });

      dd.querySelectorAll('[data-cdd-option]').forEach(function (optBtn) {
        optBtn.addEventListener('click', function () {
          var val = optBtn.getAttribute('data-value') || '';
          var extra = optBtn.getAttribute('data-extra') || '0';
          var label = optBtn.getAttribute('data-label') || '';

          hiddenInput.value = val;
          hiddenInput.dataset.extra = extra;
          if (labelEl) labelEl.textContent = label;
          trig.classList.toggle('has-value', val !== '');
          dd.classList.remove('has-error');
          if (errEl) { errEl.hidden = true; errEl.textContent = ''; }

          dd.querySelectorAll('[data-cdd-option]').forEach(function (b) {
            var selected = b === optBtn;
            b.classList.toggle('is-selected', selected);
            b.setAttribute('aria-selected', selected ? 'true' : 'false');
          });

          closeAllDropdowns(null);
          recalc();
        });
      });
    });

    document.addEventListener('click', function (e) {
      if (!e.target.closest('[data-cdd]')) closeAllDropdowns(null);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeAllDropdowns(null);
    });

    if (addForm) {
      addForm.addEventListener('submit', function (e) {
        var firstInvalid = null;
        dropdowns.forEach(function (dd) {
          var inp = dd.querySelector('[data-option-input]');
          var errEl = dd.querySelector('[data-cdd-error]');
          if (!inp) return;
          if (inp.dataset.required === '1' && !inp.value) {
            dd.classList.add('has-error');
            if (errEl) {
              errEl.textContent = 'Pilihan "' + (inp.dataset.groupName || 'Varian') + '" wajib dipilih.';
              errEl.hidden = false;
            }
            if (!firstInvalid) firstInvalid = dd;
          }
        });

        if (firstInvalid) {
          e.preventDefault();
          closeAllDropdowns(firstInvalid);
          firstInvalid.classList.add('is-open');
          var trig = firstInvalid.querySelector('[data-cdd-trigger]');
          var panel = firstInvalid.querySelector('[data-cdd-panel]');
          if (trig) trig.setAttribute('aria-expanded', 'true');
          if (panel) panel.hidden = false;
          firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      });
    }

    document.querySelectorAll('[data-qty-step]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        setTimeout(recalc, 0);
      });
    });

    recalc();
  })();
</script>
@endpush
