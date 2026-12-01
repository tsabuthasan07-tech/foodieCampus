@extends('layouts.admin')
@section('title', 'Kategori — FoodieCampus')

@section('content')
  <div class="page-head"><div><div class="eyebrow">Konten</div><h1 class="page-title">Kategori</h1><p class="page-sub">Daftar kategori aktif yang digunakan penjual untuk mengelompokkan produk.</p></div></div>
  <div class="card">
    <div class="card-head"><h3>Daftar kategori</h3><span class="small muted">{{ count($categories) }} kategori</span></div>
    <div class="card-body"><div class="list">
      @forelse ($categories as $c)
        <div class="list-item">
          <div class="list-item__icon" style="background:var(--orange-50);color:var(--orange-600)">{{ category_icon($c['name']) }}</div>
          <div class="grow"><div class="small strong">{{ $c['name'] }}</div><div class="tiny muted">{{ $c['count'] }} produk aktif</div></div>
          <span class="badge {{ $c['active'] ? 'badge--green' : 'badge--gray' }}">{{ $c['active'] ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
      @empty
        <div class="small muted center" style="padding:24px 12px">Belum ada kategori terdaftar.</div>
      @endforelse
    </div></div>
  </div>
@endsection
