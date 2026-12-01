@extends('layouts.seller')
@section('title', 'Pesanan Masuk — FoodieCampus')

@section('content')
  <div class="page-head">
    <div><div class="eyebrow">{{ $storeName ?? 'Toko Saya' }}</div><h1 class="page-title">Pesanan masuk</h1><p class="page-sub">Konfirmasi dan perbarui status pesanan secara real-time.</p></div>
    <span class="badge badge--ready">{{ $activeCount }} pesanan aktif</span>
  </div>
  <div class="tabs">
    @foreach ($tabs as [$k, $l])
      <a class="tab {{ $tab === $k ? 'active' : '' }}" href="{{ route('seller.orders', ['tab' => $k]) }}">{{ $l }} <span class="muted">({{ count(array_filter($all, fn ($o) => $o['status'] === $k)) }})</span></a>
    @endforeach
  </div>
  <div class="stack mt-16">
    @forelse ($list as $o)
      <x-order-card :o="$o" mode="seller" />
    @empty
      <div class="card"><div class="empty">
        <div class="empty__icon">{{ icon('receipt', 26) }}</div>
        <h3>Tidak ada pesanan di tab ini</h3>
        <p>Pesanan baru akan muncul otomatis saat pembeli memesan.</p>
      </div></div>
    @endforelse
  </div>
@endsection
