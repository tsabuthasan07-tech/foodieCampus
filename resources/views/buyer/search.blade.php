@extends('layouts.buyer')
@section('title', 'Cari Menu — FoodieCampus')

@section('content')
  <a class="back-btn" href="{{ route('buyer.home') }}">{{ icon('arrowLeft', 16) }} Kembali</a>
  <h1 class="page-title">Jelajahi menu</h1>
  <p class="page-sub">Cari berdasarkan nama produk atau toko</p>

  <form class="searchbar mt-16" method="GET" action="{{ route('buyer.search') }}">
    {{ icon('search', 18) }}
    @if ($cat !== 'Semua')<input type="hidden" name="cat" value="{{ $cat }}">@endif
    <input class="input" name="q" value="{{ $q }}" placeholder="Cari menu atau toko" autocomplete="off">
  </form>

  <div class="chips mt-12">
    @foreach ($categories as $c)
      <a class="chip {{ $cat === $c ? 'active' : '' }}" href="{{ route('buyer.search', array_filter(['cat' => $c === 'Semua' ? null : $c, 'q' => $q])) }}">{{ category_icon($c) }}<span>{{ $c }}</span></a>
    @endforeach
  </div>

  <div class="between mt-16">
    <span class="small muted" style="font-variant-numeric:tabular-nums"><b>{{ count($list) }}</b> produk ditemukan{{ $q !== '' ? ' untuk "'.$q.'"' : '' }}</span>
    <div class="fc-select-wrap fc-select-wrap--inline">
      <select class="select" style="width:auto;padding:8px 46px 8px 12px;font-size:12px"><option>Terdekat</option><option>Harga terendah</option><option>Rating tertinggi</option><option>Segera tutup</option></select>
      <span class="fc-dropdown-circle fc-dropdown-circle--sm" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
      </span>
    </div>
  </div>

  @if (count($list))
    <div class="product-grid mt-16">
      @foreach ($list as $p)<x-product-card :p="$p" />@endforeach
    </div>
  @else
    <div class="card mt-16"><div class="empty">
      <div class="empty__icon">{{ icon('search', 26) }}</div>
      <h3>Tidak ada produk</h3>
      <p>Coba kata kunci lain atau ubah kategori.</p>
      <a class="btn btn--soft btn--sm" href="{{ route('buyer.search') }}">Reset filter</a>
    </div></div>
  @endif
@endsection
