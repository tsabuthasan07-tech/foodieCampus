@extends('layouts.buyer')
@section('title', 'Detail Pesanan '.$o['id'].' — FoodieCampus')

@section('content')
  <a class="back-btn" href="{{ route('buyer.orders') }}">{{ icon('arrowLeft', 16) }} Kembali</a>
  <div class="between wrap" style="gap:10px">
    <div><h1 class="page-title">{{ $o['id'] }}</h1><p class="page-sub">{{ $o['date'] }} · {{ $o['method'] }}</p></div>
    <div class="row" style="gap:8px">
      <a class="fc-btn-primary-soft btn--sm" href="{{ route('chat.order', $o['id']) }}">{{ icon('chat', 15) }} Chat Penjual</a>
      {{ status_badge($o['status']) }}
    </div>
  </div>
  <div class="split mt-16">
    <div class="stack">
      <div class="card card--pad">
        <h3 style="font-size:15px;font-weight:600">Status pesanan</h3>
        <x-timeline :o="$o" />
      </div>
      <div class="card">
        <div class="card-head"><h3>Item pesanan</h3><span class="small muted">{{ array_sum(array_column(order_items($o), 'qty')) }} item</span></div>
        <div class="card-body"><x-order-lines :o="$o" :show-store="true" /></div>
      </div>
    </div>
    <div class="stack">
      <div class="card card--pad">
        <div class="between">
          <h3 style="font-size:15px;font-weight:600">Titik temu</h3>
          <a class="link" href="{{ route('chat.order', $o['id']) }}">Atur di Obrolan</a>
        </div>
        <div class="fc-meetup-map-banner mt-16"><span class="fc-meetup-map-banner__pin">{{ icon('pin', 14) }} {{ $o['pickup'] }}</span></div>
        <div class="small strong mt-16">{{ $o['pickup'] }}</div>
        <div class="tiny muted">{{ $o['time'] }}</div>
        <a class="fc-btn-primary-soft btn--block btn--sm mt-12" href="{{ route('chat.order', $o['id']) }}">{{ icon('chat', 15) }} Chat Penjual &amp; Sepakati Titik Temu</a>
        <hr class="divider">
        <div class="between"><span class="small muted">Pembayaran</span>{{ pay_badge($o) }}</div>
        @if ($o['is_pure_cod'] ?? false)
          <div class="alert alert--info mt-10" style="font-size:12px">
            {{ icon('wallet', 15) }}
            <span><b>Total Tunai yang Dibayarkan: {{ rp($o['remaining_cash'] ?: $o['total_amount']) }}</b> (termasuk biaya layanan {{ rp($o['service_fee'] ?: \App\Models\Order::buyerServiceFee()) }})</span>
          </div>
        @endif
      </div>

      @if (($o['awaiting_handover_confirm'] ?? false) && ! ($o['is_disputed'] ?? false) && $o['status'] === 2)
        <div class="card card--pad" style="border:1.5px solid #A7F3D0;background:#F0FDF4">
          <div class="between wrap" style="gap:8px">
            <h3 style="font-size:15px;font-weight:800;color:#065F46">Konfirmasi Serah Terima COD</h3>
            <span class="badge badge--done">Bukti Diunggah</span>
          </div>
          <p class="small mt-8" style="color:#047857;line-height:1.5">
            Penjual telah mengunggah foto bukti serah terima pada <b>{{ $o['handover_submitted_at'] }}</b>. Periksa foto di bawah dan konfirmasi jika kamu sudah menerima pesanan (otomatis selesai pada <b>{{ $o['handover_auto_complete_at'] }}</b>).
          </p>
          @if (! empty($o['handover_photo_url']))
            <div class="mt-12">
              <button type="button" class="fc-audit-thumb" data-fc-lightbox-src="{{ $o['handover_photo_url'] }}" data-fc-lightbox-caption="Bukti Serah Terima COD — {{ $o['id'] }}">
                <img src="{{ $o['handover_photo_url'] }}" alt="Foto bukti serah terima {{ $o['id'] }}" style="max-width:100%;max-height:200px">
                <span class="fc-audit-thumb__hint">{{ icon('eye', 14) }} Klik untuk perbesar</span>
              </button>
            </div>
          @endif
          <div class="row wrap mt-16" style="gap:8px">
            <form method="POST" action="{{ route('buyer.order.confirm-handover', $o['id']) }}" style="flex:1">
              @csrf
              <button type="submit" class="fc-btn-success btn--block">{{ icon('check', 16) }} Pesanan Diterima</button>
            </form>
            <button type="button" class="fc-btn-danger-soft" onclick="document.getElementById('fc-open-dispute-modal')?.click();">
              {{ icon('alert', 15) }} Laporkan Masalah
            </button>
          </div>
        </div>
      @endif

      @include('partials.order-dispute-card', ['o' => $o, 'role' => 'buyer'])
    </div>
  </div>
@endsection
