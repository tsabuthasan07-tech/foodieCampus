@props(['p'])
@php
  $hasVariants = (int) ($p['option_groups_count'] ?? 0) > 0;
  $isPo = (bool) ($p['is_preorder'] ?? false);
  $quota = (int) ($p['quota'] ?? 0);
  $totalQuota = max($quota, (int) ($p['totalQuota'] ?? 0));
  $quotaPct = $totalQuota > 0 ? (int) round(($quota / $totalQuota) * 100) : 0;
  $barColor = ($quota <= 0 || $quotaPct <= 25)
      ? '#EF4444'
      : 'linear-gradient(90deg, #FB923C 0%, #EA580C 100%)';

  $readyQty = (int) ($p['ready_stock_qty'] ?? 0);
  $isReadyLimited = (bool) ($p['is_ready_limited'] ?? false);
  $isSoldOut = (bool) ($p['is_sold_out'] ?? false);
  $poSoldOut = $isPo && $quota <= 0;
  $showPoLowAlert = (bool) ($p['show_low_stock_alert'] ?? false);

  $customLowMsg = trim((string) ($p['ready_low_stock_message'] ?? ''));
  $compactLowLabel = ($customLowMsg !== '' && mb_strlen($customLowMsg) <= 36)
      ? "Sisa {$readyQty} porsi · {$customLowMsg}"
      : "Sisa {$readyQty} porsi · Cepat habis";
@endphp
<article class="product-card" data-href="{{ route('buyer.product', $p['id']) }}" role="link" tabindex="0">
  <div class="thumb {{ $p['grad'] }}">
    @if (! empty($p['image_url']))
      <img src="{{ $p['image_url'] }}" alt="{{ $p['name'] }}" loading="lazy">
    @else
      <span class="fc-thumb-fallback-icon" aria-hidden="true">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M4 12h16a8 8 0 0 1-16 0Z"/>
          <path d="M7 20h10"/>
          <path d="M9 7V5M12 6V4M15 7V5"/>
        </svg>
      </span>
    @endif

    @if (! empty($p['is_promoted']))
      <span class="fc-promoted-badge">Promosi</span>
    @endif
    @if ($poSoldOut)
      <span class="quota-pill" style="background:#FEF2F2;color:#DC2626">Kuota PO habis</span>
    @elseif ($isPo)
      <span class="deadline-pill">{{ icon('clock', 12) }} PO · {{ $p['deadline'] }}</span>
    @elseif ($isSoldOut)
      <span class="quota-pill" style="background:#FEF2F2;color:#DC2626">Stok habis</span>
    @endif
  </div>

  <div class="product-card__body">
    <div class="product-name">{{ $p['name'] }}</div>
    <div class="product-store">{{ $p['store'] }}</div>

    {{-- Blok Status / Kuota Ringkas --}}
    @if ($isPo)
      <div class="fc-po-quota-box">
        <div class="fc-po-quota-row">
          <span class="fc-po-quota-label">Kuota PO</span>
          <strong class="fc-po-quota-val">Sisa {{ $quota }}/{{ $totalQuota }}</strong>
        </div>
        <div class="fc-po-quota-track">
          <div class="fc-po-quota-bar" style="width:{{ $quotaPct }}%;background:{{ $barColor }}"></div>
        </div>
        @if ($showPoLowAlert)
          <div class="fc-po-urgent-pill" title="{{ $p['po_low_stock_message'] }}">
            <span class="fc-status-dot fc-status-dot--warn" aria-hidden="true"></span>
            <span>{{ $p['po_low_stock_message'] }}</span>
          </div>
        @endif
      </div>
    @elseif ($isReadyLimited)
      <div class="fc-low-stock-pill" title="{{ $customLowMsg ?: $compactLowLabel }}">
        <span class="fc-status-dot fc-status-dot--warn" aria-hidden="true"></span>
        <span class="fc-low-stock-pill__text">{{ $compactLowLabel }}</span>
      </div>
    @elseif ($isSoldOut)
      <span class="fc-ready-micro-pill fc-ready-micro-pill--out">
        <span class="fc-status-dot fc-status-dot--out" aria-hidden="true"></span>
        <span>Stok habis</span>
      </span>
    @else
      <span class="fc-ready-micro-pill">
        <span class="fc-status-dot fc-status-dot--ok" aria-hidden="true"></span>
        <span>Ready stock</span>
      </span>
    @endif

    @if ($hasVariants)
      <span class="card-variant-pill">
        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/>
          <line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/>
          <line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/>
        </svg>
        Ada pilihan varian
      </span>
    @endif

    <div class="product-card__footer">
      <div class="product-foot">
        @if (! empty($p['has_active_promo_price']))
          <div class="fc-card-promo-price">
            <div class="fc-card-promo-price__top">
              <span class="fc-price-strike">{{ rp($p['original_price'] ?? $p['price']) }}</span>
              <span class="fc-discount-pill">-{{ (int) ($p['discount_percentage'] ?? 0) }}%</span>
            </div>
            <div class="price fc-price-promo">{{ rp($p['effective_price'] ?? $p['price']) }}</div>
          </div>
        @else
          <div class="price">{{ rp($p['effective_price'] ?? $p['price']) }}</div>
        @endif
        <div class="product-meta">
          @if (! empty($p['rating']))
            <span class="star">★</span>{{ number_format((float) $p['rating'], 1) }}
          @elseif ((int) ($p['sold'] ?? 0) > 0)
            <span class="tiny muted">{{ (int) $p['sold'] }} terjual</span>
          @else
            <span class="tiny muted">Baru</span>
          @endif
        </div>
      </div>
      @if ($isSoldOut)
        <span class="card-variant-cta card-variant-cta--disabled" aria-disabled="true">
          {{ $poSoldOut ? 'Kuota PO Habis' : 'Stok Habis' }}
        </span>
      @elseif ($hasVariants)
        <a class="card-variant-cta" href="{{ route('buyer.product', $p['id']) }}">
          Pilih Varian
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
        </a>
      @else
        <a class="card-variant-cta" href="{{ route('buyer.product', $p['id']) }}">
          Lihat &amp; Pesan
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
        </a>
      @endif
    </div>
  </div>
</article>
