{{-- Daftar item pesanan + ringkasan harga. $showStore: tampilkan nama toko di sub-judul --}}
@props(['o', 'showStore' => false])
@foreach (order_items($o) as $x)
  <div class="list-item">
    <div class="thumb {{ $x['p']['grad'] }} thumb--sm">@if (! empty($x['p']['image_url']))<img src="{{ $x['p']['image_url'] }}" alt="{{ $x['p']['name'] }}">@else<span>{{ $x['p']['emoji'] }}</span>@endif</div>
    <div class="grow">
      <div class="strong">{{ $x['p']['name'] }}</div>
      <div class="tiny muted">{{ $x['qty'] }} × {{ rp($x['p']['price']) }}{{ $showStore ? ' · '.$x['p']['store'] : '' }}</div>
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
<div class="summary mt-16">
  <div class="summary-row"><span>Subtotal</span><strong>{{ rp(order_subtotal($o)) }}</strong></div>
  <div class="summary-row"><span>Biaya layanan</span><strong>{{ rp($o['service_fee'] ?? \App\Models\Order::buyerServiceFee()) }}</strong></div>
  <div class="summary-row summary-row--total"><span>Total</span><strong>{{ rp(order_total($o)) }}</strong></div>
</div>
