@props(['o'])
<div class="timeline mt-16">
  @foreach (\App\Support\Demo::orderSteps() as $i => $st)
    @php $cls = ($i < $o['status'] || $o['status'] >= 3) ? 'done' : ($i === $o['status'] ? 'current' : ''); @endphp
    <div class="tl-item {{ $cls }}">
      <div class="tl-dot">@if ($cls === 'done'){{ icon('check', 12) }}@endif</div>
      <div class="tl-body"><div class="tl-title">{{ $st['title'] }}</div><div class="tl-sub">{{ $st['sub'] }}</div></div>
    </div>
  @endforeach
</div>
