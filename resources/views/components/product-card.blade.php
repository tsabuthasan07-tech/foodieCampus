@props(['p'])
@php
  $isPo = (bool) ($p['is_preorder'] ?? false);
  $quota = (int) ($p['quota'] ?? 0);
  $isSoldOut = (bool) ($p['is_sold_out'] ?? false);
  $poSoldOut = $isPo && $quota <= 0;
  $storeIsOpen = (bool) ($p['store_is_open'] ?? true);
  $isUnavailable = $isSoldOut || $poSoldOut || ! $storeIsOpen;
  $unavailableLabel = ! $storeIsOpen ? 'Tutup' : 'Habis';
  $hasVariants = (int) ($p['option_groups_count'] ?? 0) > 0;

  $hasDiscount = ! empty($p['has_active_promo_price']);
  $effectivePrice = (int) ($p['effective_price'] ?? $p['price'] ?? 0);
  $originalPrice = (int) ($p['original_price'] ?? $p['price'] ?? 0);

  $soldRaw = (int) ($p['sold'] ?? 0);
  if ($soldRaw >= 1000) {
      $soldFormatted = rtrim(rtrim(number_format($soldRaw / 1000, 1, '.', ''), '0'), '.').'K+ terjual';
  } else {
      $soldFormatted = $soldRaw.' terjual';
  }
@endphp

<article class="fc-min-card">
  <a href="{{ route('buyer.product', $p['id']) }}" class="fc-min-card__media" aria-label="{{ $p['name'] }}">
    @if (! empty($p['image_url']))
      <img src="{{ cloudinary_url($p['image_url'], 500) }}" alt="{{ $p['name'] }}" loading="lazy" decoding="async">
    @else
      <span class="fc-thumb-fallback-icon" aria-hidden="true">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M4 12h16a8 8 0 0 1-16 0Z"/>
          <path d="M7 20h10"/>
          <path d="M9 7V5M12 6V4M15 7V5"/>
        </svg>
      </span>
    @endif

    <span class="fc-min-card__status {{ $isPo ? 'is-po' : 'is-ready' }}">
      {{ $isPo ? 'PO' : 'Ready' }}
    </span>
  </a>

  <div class="fc-min-card__body">
    <a href="{{ route('buyer.product', $p['id']) }}" class="fc-min-card__title" title="{{ $p['name'] }}">
      {{ $p['name'] }}
    </a>

    <div class="fc-min-card__meta-row">
      <div class="fc-min-card__prices">
        <span class="fc-min-card__price">{{ rp($effectivePrice) }}</span>
        @if ($hasDiscount && $originalPrice > $effectivePrice)
          <span class="fc-min-card__strike">{{ rp($originalPrice) }}</span>
        @endif
      </div>

      <div class="fc-min-card__sold">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="#F59E0B" stroke="#F59E0B" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
        </svg>
        <span>{{ $soldFormatted }}</span>
      </div>
    </div>

    <div class="fc-min-card__actions">
      <a href="{{ route('buyer.product', $p['id']) }}" class="fc-min-btn fc-min-btn--detail">Detail</a>

      @if ($isUnavailable)
        <button type="button" class="fc-min-btn fc-min-btn--disabled" disabled>{{ $unavailableLabel }}</button>
      @elseif ($hasVariants)
        <a href="{{ route('buyer.product', $p['id']) }}" class="fc-min-btn fc-min-btn--checkout">Checkout</a>
      @elseif (auth()->check())
        <form method="POST" action="{{ route('buyer.cart.add') }}" class="fc-min-card__checkout-form">
          @csrf
          <input type="hidden" name="id" value="{{ $p['id'] }}">
          <input type="hidden" name="qty" value="1">
          <input type="hidden" name="redirect_to" value="checkout">
          <button type="submit" class="fc-min-btn fc-min-btn--checkout">Checkout</button>
        </form>
      @else
        <a href="{{ route('login') }}" class="fc-min-btn fc-min-btn--checkout">Checkout</a>
      @endif
    </div>
  </div>
</article>
