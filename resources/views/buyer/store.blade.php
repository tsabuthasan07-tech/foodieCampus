@extends('layouts.buyer')
@section('title', $store['name'].' — FoodieCampus')

@section('content')
  <a class="back-btn" href="{{ route('buyer.home') }}">{{ icon('arrowLeft', 16) }} Kembali</a>
  <div class="card card--pad fc-seller-info-card" style="background:linear-gradient(135deg,#f3f8f4,#fff)">
    <div class="between wrap" style="gap:12px">
      <div class="store-head">
        <div class="store-head__logo" style="overflow:hidden">
          @if (! empty($store['logo_url']))
            <img src="{{ $store['logo_url'] }}" alt="{{ $store['name'] }}" style="width:100%;height:100%;object-fit:cover">
          @else
            {{ $store['initial'] ?? mb_strtoupper(mb_substr($store['name'], 0, 1)) }}
          @endif
        </div>
        <div>
          <h1 class="page-title" style="font-size:23px">{{ $store['name'] }}</h1>
          <div class="small muted">{{ $store['desc'] }}</div>
          <div class="row mt-8"><span class="badge badge--green">{{ icon('shield', 12) }} Terverifikasi</span><span class="small muted">{{ (int) ($store['sold'] ?? 0) }} pesanan selesai</span></div>
        </div>
      </div>
      @if (! empty($items[0]['id']))
        <form method="POST" action="{{ route('chat.start.product', $items[0]['id']) }}">
          @csrf
          <button type="submit" class="fc-btn-primary-soft btn--sm">{{ icon('chat', 15) }} Chat Penjual</button>
        </form>
      @endif
    </div>
    @if (! empty($store['active_status']))
      <div>
        @include('partials.seller-active-hours', [
          'activeStatus' => $store['active_status'],
          'dropdownLabel' => 'Jam Aktif Penjual',
        ])
      </div>
    @endif
  </div>
  <div class="section-head mt-24"><h2 class="section-title">Menu dari {{ $store['name'] }}</h2><span class="small muted">{{ count($items) }} produk</span></div>
  <div class="product-grid">
    @foreach ($items as $p)<x-product-card :p="$p" />@endforeach
  </div>
@endsection
