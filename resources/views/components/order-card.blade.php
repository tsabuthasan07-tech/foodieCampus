@props(['o', 'mode' => 'buyer'])
@php
  $items = order_items($o);
  $first = $items[0] ?? null;
  $detail = match ($mode) {
      'admin' => route('admin.order', $o['id']),
      'seller' => route('seller.order', $o['id']),
      default => route('buyer.order', $o['id']),
  };
  $advanceLabels = ['Konfirmasi', 'Siap di titik temu', 'Selesaikan'];
  $advanceMsgs = ['Pesanan dikonfirmasi. Pembeli akan diberi tahu.', 'Pesanan siap di titik temu.', 'Pesanan selesai. Dana diteruskan ke saldo penjual.'];
@endphp
@if ($first)
  <div class="order-card">
    <div class="order-card__head">
      <div><div class="strong">{{ $o['id'] }}</div><div class="tiny muted">{{ $o['date'] }}{{ $mode === 'seller' ? ' · '.$o['buyer'] : '' }}</div></div>
      {{ status_badge($o['status']) }}
    </div>
    <div class="order-card__body">
      <div class="row">
        <div class="thumb {{ $first['p']['grad'] }} thumb--sm">@if (! empty($first['p']['image_url']))<img src="{{ $first['p']['image_url'] }}" alt="{{ $first['p']['name'] }}">@else<span>{{ $first['p']['emoji'] }}</span>@endif</div>
        <div class="grow">
          <div class="strong">{{ $first['p']['name'] }}{{ count($items) > 1 ? ' +'.(count($items) - 1).' lainnya' : '' }}</div>
          @if (! empty($first['selected_options']))
            <div class="variant-badges">
              @foreach ($first['selected_options'] as $opt)
                <span class="variant-badge">{{ $opt['group_name'] }}: {{ $opt['option_name'] }}</span>
              @endforeach
            </div>
          @endif
          <div class="tiny muted" style="margin-top:4px">{{ $o['pickup'] }} · {{ $o['time'] }}</div>
        </div>
        <div class="price">{{ rp(order_total($o)) }}</div>
      </div>
    </div>
    <div class="order-card__foot">
      <span class="tiny muted">{{ $o['method'] }} · {{ array_sum(array_column($items, 'qty')) }} item</span>
      <div class="row wrap" style="gap:6px">
        @if ($mode === 'seller')
          <a class="fc-btn-secondary btn--sm" href="{{ route('chat.order', $o['id']) }}">{{ icon('chat', 14) }} Chat Pembeli</a>
        @elseif ($mode === 'buyer')
          <a class="fc-btn-primary-soft btn--sm" href="{{ route('chat.order', $o['id']) }}">{{ icon('chat', 14) }} Chat Penjual</a>
        @endif
        <a class="fc-btn-secondary btn--sm" href="{{ $detail }}">Detail</a>
        @if ($mode === 'seller' && $o['status'] >= 0 && $o['status'] < 3 && ! ($o['is_disputed'] ?? false))
          <form method="POST" action="{{ route('seller.order.status', $o['id']) }}" style="display:contents">
            @csrf
            <button type="submit" class="fc-btn-success btn--sm">{{ $advanceLabels[$o['status']] }}</button>
          </form>
        @endif
      </div>
    </div>
  </div>
@endif
