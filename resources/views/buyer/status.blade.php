@extends('layouts.buyer')
@section('title', 'Status Pesanan — FoodieCampus')

@section('content')
  @php $done = $o['status'] >= 3; @endphp
  <div style="max-width:720px;margin:0 auto">
    <div class="center" style="padding:10px 0 22px">
      <div class="empty__icon" style="margin:0 auto 12px;width:70px;height:70px;background:{{ $done ? 'var(--green-50)' : 'var(--orange-50)' }};color:{{ $done ? 'var(--green)' : 'var(--orange-600)' }}">{{ icon($done ? 'check' : 'receipt', 30) }}</div>
      <div class="eyebrow">{{ $done ? 'Transaksi selesai' : 'Pesanan aktif' }}</div>
      <h1 class="page-title" style="font-size:26px;margin-top:4px">{{ $done ? 'Terima kasih sudah memesan!' : 'Pesanan berhasil dibuat' }}</h1>
      <p class="page-sub">{{ $o['id'] }} · {{ $o['method'] }} · {{ $o['time'] }}</p>
    </div>

    <div class="card card--pad">
      <div class="between"><h3 style="font-size:15px;font-weight:800">Status pesanan</h3>{{ status_badge($o['status']) }}</div>
      <x-timeline :o="$o" />
    </div>

    <div class="split mt-16">
      <div class="card card--pad">
        <div class="between"><h3 style="font-size:15px;font-weight:800">Titik temu</h3><span class="badge badge--gray">{{ $o['time'] }}</span></div>
        <div class="fc-meetup-map-banner mt-16"><span class="fc-meetup-map-banner__pin">{{ icon('pin', 14) }} {{ $o['pickup'] }}</span></div>
        <div class="row mt-16" style="align-items:flex-start">{{ icon('pin', 17) }}<div><div class="small strong">{{ $o['pickup'] }}</div><div class="tiny muted">Tunjukkan kode pesanan {{ $o['id'] }} saat mengambil.</div></div></div>
        <hr class="divider">
        <div class="between">
          <div class="row"><div class="avatar avatar--sm">{{ mb_strtoupper(mb_substr($o['store'] ?? 'T', 0, 1)) }}</div><div><div class="small strong">{{ $o['seller'] ?? 'Penjual' }} · {{ $o['store'] ?? 'Toko Kampus' }}</div><div class="tiny muted">Penjual terverifikasi</div></div></div>
          <a class="fc-btn-primary-soft btn--sm" href="{{ route('chat.order', $o['id']) }}">{{ icon('chat', 14) }} Chat Penjual</a>
        </div>
      </div>

      <div class="card card--pad">
        <h3 style="font-size:15px;font-weight:800">Rincian pesanan</h3>
        <div class="list mt-8">
          @foreach (order_items($o) as $x)
            <div class="list-item">
              <div class="thumb {{ $x['p']['grad'] }} thumb--xs">@if (! empty($x['p']['image_url']))<img src="{{ $x['p']['image_url'] }}" alt="{{ $x['p']['name'] }}">@else<span>{{ $x['p']['emoji'] }}</span>@endif</div>
              <div class="grow"><div class="small strong">{{ $x['p']['name'] }}</div><div class="tiny muted">{{ $x['qty'] }} × {{ rp($x['p']['price']) }}</div></div>
              <b class="small">{{ rp($x['p']['price'] * $x['qty']) }}</b>
            </div>
          @endforeach
        </div>
        <div class="summary mt-16">
          <div class="summary-row"><span>Subtotal</span><strong>{{ rp(order_subtotal($o)) }}</strong></div>
          <div class="summary-row"><span>Biaya layanan</span><strong>{{ rp($o['service_fee'] ?? \App\Models\Order::buyerServiceFee()) }}</strong></div>
          <div class="summary-row summary-row--total"><span>Total</span><strong>{{ rp(order_total($o)) }}</strong></div>
        </div>
        <div class="between mt-16"><span class="small muted">Pembayaran</span>{{ pay_badge($o) }}</div>
        <a class="btn btn--block btn--lg mt-16" href="{{ route('buyer.order', $o['id']) }}">Lihat detail pesanan</a>
      </div>
    </div>

    <div class="alert alert--warn mt-16">{{ icon('alert', 16) }}<span>Pembatalan sepihak oleh pembeli dinonaktifkan setelah pesanan dikonfirmasi penjual. Hubungi admin jika ada kendala.</span></div>
  </div>
@endsection
