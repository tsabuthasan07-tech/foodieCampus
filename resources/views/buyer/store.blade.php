@extends('layouts.buyer')
@section('title', $store['name'].' — FoodieCampus')

@section('content')
  <a class="back-btn" href="{{ route('buyer.home') }}">{{ icon('arrowLeft', 16) }} Kembali</a>
  <div class="card card--pad fc-seller-info-card" style="background:linear-gradient(135deg,#f3f8f4,#fff)">
    <div class="between wrap" style="gap:12px">
      <div class="store-head">
        <div class="store-head__logo" style="overflow:hidden">
          @if (! empty($store['logo_url']))
            <img src="{{ cloudinary_url($store['logo_url'], 160) }}" alt="{{ $store['name'] }}" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover">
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
          'compact' => true,
        ])
      </div>
    @endif
  </div>

  @php
    $storeCategories = collect($items)
        ->pluck('cat')
        ->filter(fn ($c) => is_string($c) && trim($c) !== '')
        ->unique()
        ->values()
        ->all();
  @endphp

  <div class="section-head mt-24">
    <h2 class="section-title">Menu dari {{ $store['name'] }}</h2>
    <span class="small muted" id="fc-store-menu-count">{{ count($items) }} produk</span>
  </div>

  @if (count($storeCategories) > 0)
    <div class="chips mt-12" id="fc-store-cat-chips" role="tablist" aria-label="Filter kategori menu toko">
      <button type="button" class="chip active" data-store-cat="Semua">{{ category_icon('Semua') }}<span>Semua</span></button>
      @foreach ($storeCategories as $c)
        <button type="button" class="chip" data-store-cat="{{ $c }}">{{ category_icon($c) }}<span>{{ $c }}</span></button>
      @endforeach
    </div>
  @endif

  <div class="product-grid mt-16" id="fc-store-product-grid">
    @foreach ($items as $p)
      <div data-store-product-cat="{{ $p['cat'] ?? 'Lainnya' }}">
        <x-product-card :p="$p" />
      </div>
    @endforeach
  </div>

  @push('scripts')
    <script>
      (function () {
        var chipsWrap = document.getElementById('fc-store-cat-chips');
        var grid = document.getElementById('fc-store-product-grid');
        var countEl = document.getElementById('fc-store-menu-count');
        if (!chipsWrap || !grid) return;

        chipsWrap.addEventListener('click', function (e) {
          var chip = e.target.closest('[data-store-cat]');
          if (!chip) return;
          var chosen = chip.getAttribute('data-store-cat') || 'Semua';

          chipsWrap.querySelectorAll('[data-store-cat]').forEach(function (c) {
            c.classList.toggle('active', c === chip);
          });

          var visible = 0;
          grid.querySelectorAll('[data-store-product-cat]').forEach(function (item) {
            var match = chosen === 'Semua' || item.getAttribute('data-store-product-cat') === chosen;
            item.style.display = match ? '' : 'none';
            if (match) visible++;
          });

          if (countEl) countEl.textContent = visible + ' produk';
        });
      })();
    </script>
  @endpush
@endsection
