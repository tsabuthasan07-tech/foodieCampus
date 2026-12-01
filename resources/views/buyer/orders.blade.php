@extends('layouts.buyer')
@section('title', 'Pesanan Saya — FoodieCampus')

@section('content')
  <h1 class="page-title">Pesanan saya</h1>
  <p class="page-sub">Pantau status pre-order dan riwayat transaksimu</p>
  <div class="tabs mt-16">
    @foreach ([['all', 'Semua'], ['active', 'Aktif'], ['done', 'Selesai']] as [$k, $l])
      <a class="tab {{ $tab === $k ? 'active' : '' }}" href="{{ route('buyer.orders', $k === 'all' ? [] : ['tab' => $k]) }}">{{ $l }}</a>
    @endforeach
  </div>
  <div class="stack mt-16">
    @forelse ($list as $o)
      <x-order-card :o="$o" mode="buyer" />
    @empty
      <div class="card"><div class="empty">
        <div class="empty__icon">{{ icon('receipt', 26) }}</div>
        <h3>Belum ada pesanan</h3>
        <p>Pesanan yang kamu buat akan muncul di sini.</p>
        <a class="btn btn--sm" href="{{ route('buyer.search') }}">Cari menu</a>
      </div></div>
    @endforelse
  </div>
@endsection
