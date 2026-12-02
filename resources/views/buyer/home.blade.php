@extends('layouts.buyer')
@section('title', 'Jelajahi — FoodieCampus')

@section('content')
  <div class="fc-home-head">
    <div>
      <div class="eyebrow">Katalog kampus</div>
      <h1 class="page-title home-title mt-4">Menu hari ini</h1>
      <p class="page-sub">Pre-order dan ready stock langsung dari mahasiswa penjual di kampus</p>
    </div>
  </div>

  <form class="searchbar mt-16" method="GET" action="{{ route('buyer.search') }}">
    {{ icon('search', 18) }}
    <input class="input" name="q" placeholder="Cari menu atau toko" autocomplete="off">
  </form>

  <div class="chips mt-12">
    @foreach ($categories as $c)
      <a class="chip {{ $c === 'Semua' ? 'active' : '' }}" href="{{ route('buyer.search', ['cat' => $c]) }}">{{ category_icon($c) }}<span>{{ $c }}</span></a>
    @endforeach
  </div>

  @php
    $heroPromos = isset($homepageBanners) ? $homepageBanners->filter(fn ($b) => $b->product !== null)->values() : collect();
    $totalHeroSlides = 1 + $heroPromos->count();
  @endphp

  {{-- Full-Orange Hero Editorial Carousel (Slide 1 Default + Slides 2..N Promosi Aktif Hari Ini) --}}
  <div class="fc-hero-carousel fc-hero-orange {{ $totalHeroSlides >= 2 ? 'has-multi-slides' : '' }} mt-20" id="fc-hero-carousel" data-slide-count="{{ $totalHeroSlides }}" aria-roledescription="carousel" aria-label="Sorotan dan promosi FoodieCampus">
    <div class="fc-hero-track" id="fc-hero-track">
      {{-- Slide 1: Default Banner --}}
      <div class="fc-hero-slide fc-hero-slide--default">
        <div class="fc-hero-left-scrim" aria-hidden="true"></div>
        <div class="fc-hero-slide__content">
          <div class="fc-hero-eyebrow">Pre-order kampus · FoodieCampus</div>
          <h2 class="fc-hero-title">Pesan hari ini, ambil sesuai jadwal kuliah</h2>
          <p class="fc-hero-tagline">Sepakati titik temu lewat Obrolan. Bayar lewat QRIS Escrow atau tunai COD saat serah terima.</p>
          <a class="fc-hero-cta" href="{{ route('buyer.search') }}">Lihat Menu {{ icon('chevron', 15) }}</a>
        </div>
        <div class="fc-hero-slide__emblem" aria-hidden="true">
          <svg width="160" height="160" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="60" cy="60" r="52" stroke-dasharray="3 5" opacity="0.4"/>
            <path d="M26 62h68a34 34 0 0 1-68 0Z"/>
            <path d="M40 96h40"/>
            <path d="M46 44v-10M60 40v-12M74 44v-10"/>
          </svg>
        </div>
      </div>

      {{-- Slides 2..N: Promosi Aktif Hari Ini --}}
      @foreach ($heroPromos as $banner)
        @php
          $bProd = $banner->product;
          $bGallery = $bProd?->gallery_images ?? [];
          $bImg = $bGallery[0] ?? null;
          $bTagline = trim((string) ($banner->tagline ?? ''));
          if ($bTagline === '' && ! empty($bProd?->description)) {
              $bTagline = \Illuminate\Support\Str::limit(trim(strip_tags((string) $bProd->description)), 90);
          }
          $bHasPromoPrice = $banner->hasValidPromoPrice((int) ($bProd->price ?? 0));
          $bStrikePrice = $banner->displayOriginalPrice((int) ($bProd->price ?? 0));
          $bSellPrice = $banner->effectiveSellingPrice((int) ($bProd->price ?? 0));
          $bDiscountPct = $bHasPromoPrice ? $banner->discountPercentage((int) ($bProd->price ?? 0)) : 0;
          $starburstLabel = ($bHasPromoPrice && $bDiscountPct > 0) ? "DISKON {$bDiscountPct}%" : 'MENU PILIHAN';
        @endphp
        <div class="fc-hero-slide fc-hero-slide--promo">
          @if ($bImg)
            <div class="fc-hero-photo-wrap" style="-webkit-mask-image: linear-gradient(to right, transparent 0%, transparent 8%, black 48%, black 100%); mask-image: linear-gradient(to right, transparent 0%, transparent 8%, black 48%, black 100%);">
              <img class="fc-hero-photo-img" src="{{ cloudinary_url($bImg, 1200) }}" alt="{{ $bProd->name }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async" draggable="false">
              <div class="fc-hero-photo-overlay" aria-hidden="true"></div>
            </div>
          @endif

          <div class="fc-hero-left-scrim" aria-hidden="true"></div>

          {{-- Tilted Starburst Badge --}}
          <div class="fc-hero-starburst" aria-hidden="true">
            <svg viewBox="0 0 100 100" class="fc-hero-starburst__svg">
              <polygon points="50,3 57,15 70,7 72,21 85,19 81,32 95,35 85,46 97,54 84,61 92,72 78,74 80,87 67,83 63,96 53,87 45,97 38,86 27,93 25,79 11,81 15,67 3,63 12,53 2,45 14,38 6,27 20,25 18,12 31,16 36,3 45,12" fill="#FBBF24" stroke="#FFFFFF" stroke-width="2" stroke-linejoin="round"/>
            </svg>
            <span class="fc-hero-starburst__text">{{ $starburstLabel }}</span>
          </div>

          <div class="fc-hero-slide__content">
            <div class="fc-hero-eyebrow">Sorotan Hari Ini • {{ $bProd->store?->name ?? 'Toko Kampus' }}</div>
            <h2 class="fc-hero-title">{{ $bProd->name }}</h2>
            @if ($bTagline !== '')
              <p class="fc-hero-tagline">{{ $bTagline }}</p>
            @endif
            <div class="fc-hero-price-row">
              @if ($bHasPromoPrice)
                <strong class="fc-hero-price-main">{{ rp($bSellPrice) }}</strong>
                <span class="fc-hero-price-strike">{{ rp($bStrikePrice) }}</span>
              @else
                <strong class="fc-hero-price-main">{{ rp($bProd->price) }}</strong>
              @endif
            </div>
            <a class="fc-hero-cta" href="{{ route('buyer.product', $bProd->id) }}">Lihat Menu {{ icon('chevron', 15) }}</a>
          </div>
        </div>
      @endforeach
    </div>

    @if ($totalHeroSlides >= 2)
      <button type="button" class="fc-hero-arrow fc-hero-arrow--prev" id="fc-hero-prev" aria-label="Slide sebelumnya">‹</button>
      <button type="button" class="fc-hero-arrow fc-hero-arrow--next" id="fc-hero-next" aria-label="Slide berikutnya">›</button>

      <div class="fc-hero-dots" id="fc-hero-dots" role="tablist" aria-label="Navigasi slide promosi">
        @for ($i = 0; $i < $totalHeroSlides; $i++)
          <button type="button"
                  class="fc-hero-dot {{ $i === 0 ? 'is-active' : '' }}"
                  data-hero-dot="{{ $i }}"
                  aria-label="Slide {{ $i + 1 }}"
                  aria-selected="{{ $i === 0 ? 'true' : 'false' }}"></button>
        @endfor
      </div>
    @endif
  </div>

  {{-- Filter Bar Katalog Pembeli --}}
  <div class="fc-filter-bar" role="navigation" aria-label="Filter katalog menu">
    <a class="fc-filter-pill {{ $filter === 'all' ? 'is-active' : '' }}" href="{{ route('buyer.home') }}">
      Semua <span class="fc-filter-count">{{ $filterCounts['all'] }}</span>
    </a>
    <a class="fc-filter-pill {{ $filter === 'preorder' ? 'is-active' : '' }}" href="{{ route('buyer.home', ['filter' => 'preorder']) }}">
      Pre-Order <span class="fc-filter-count">{{ $filterCounts['preorder'] }}</span>
    </a>
    <a class="fc-filter-pill {{ $filter === 'ready' ? 'is-active' : '' }}" href="{{ route('buyer.home', ['filter' => 'ready']) }}">
      Ready Stock <span class="fc-filter-count">{{ $filterCounts['ready'] }}</span>
    </a>
    <a class="fc-filter-pill {{ $filter === 'low_stock' ? 'is-active' : '' }}" href="{{ route('buyer.home', ['filter' => 'low_stock']) }}">
      Hampir Habis <span class="fc-filter-count">{{ $filterCounts['low_stock'] }}</span>
    </a>
    <a class="fc-filter-pill {{ $filter === 'active_seller' ? 'is-active' : '' }}" href="{{ route('buyer.home', ['filter' => 'active_seller']) }}">
      Penjual Aktif <span class="fc-filter-count">{{ $filterCounts['active_seller'] }}</span>
    </a>
  </div>

  @if ($filter !== 'all')
    {{-- Tampilan Grid Terpadu saat Filter Tertentu Dipilih --}}
    <section class="section">
      <div class="section-head">
        <div>
          <h2 class="section-title">{{ $filteredHeading }} ({{ count($filteredProducts) }} produk)</h2>
          <p class="small muted">Menampilkan menu sesuai filter yang dipilih.</p>
        </div>
        <a class="link" href="{{ route('buyer.home') }}">Reset filter</a>
      </div>

      @if (count($filteredProducts))
        <div class="product-grid">
          @foreach ($filteredProducts as $p)<x-product-card :p="$p" />@endforeach
        </div>
      @else
        <div class="card">
          <div class="empty">
            <div class="empty__icon" style="background:#FFF7ED;color:#F97316">{{ icon('search', 24) }}</div>
            <h3>Belum ada menu pada filter ini</h3>
            <p>Coba pilih filter lain atau lihat semua menu yang tersedia saat ini.</p>
            <a class="btn btn--soft btn--sm mt-8" href="{{ route('buyer.home') }}">Lihat semua menu</a>
          </div>
        </div>
      @endif
    </section>
  @else
    {{-- Bagian 1: Lagi buka PO (Ketat hanya produk Pre-Order aktif) --}}
    <section class="section">
      <div class="section-head">
        <div>
          <h2 class="section-title">Lagi buka PO</h2>
          <p class="small muted">Pre-order aktif dengan kuota porsi terbatas</p>
        </div>
        @if (count($poProducts))
          <a class="link" href="{{ route('buyer.home', ['filter' => 'preorder']) }}">Lihat semua {{ icon('chevron', 13) }}</a>
        @endif
      </div>

      @if (count($poProducts))
        <div class="product-grid">
          @foreach ($poProducts as $p)<x-product-card :p="$p" />@endforeach
        </div>
      @else
        <div class="card card--pad">
          <div class="small muted center">Belum ada produk Pre-Order yang sedang dibuka saat ini.</div>
        </div>
      @endif
    </section>

    {{-- Bagian 2: Segera tutup (Sembunyikan bersih jika tidak ada produk mendesak) --}}
    @if (count($urgentProducts))
      <section class="section">
        <div class="section-head">
          <div>
            <h2 class="section-title">Segera tutup</h2>
            <p class="small muted">Sisa kuota PO atau stok terbatas, jangan sampai kehabisan</p>
          </div>
          <a class="link" href="{{ route('buyer.home', ['filter' => 'low_stock']) }}">Lihat semua {{ icon('chevron', 13) }}</a>
        </div>
        <div class="product-grid">
          @foreach ($urgentProducts as $p)<x-product-card :p="$p" />@endforeach
        </div>
      </section>
    @endif

    {{-- Bagian 3: Semua Menu / Ready Stock --}}
    <section class="section">
      <div class="section-head">
        <div>
          <h2 class="section-title">Semua Menu / Ready Stock</h2>
          <p class="small muted">Menu siap pesan langsung tanpa menunggu jadwal PO</p>
        </div>
        <a class="link" href="{{ route('buyer.search') }}">Jelajahi katalog {{ icon('chevron', 13) }}</a>
      </div>

      @if (count($readyProducts))
        <div class="product-grid">
          @foreach ($readyProducts as $p)<x-product-card :p="$p" />@endforeach
        </div>
      @else
        <div class="card card--pad">
          <div class="small muted center">Belum ada menu Ready Stock saat ini.</div>
        </div>
      @endif
    </section>
  @endif

  <div class="card card--pad mt-24 fc-trust-bar">
    <div class="between wrap">
      <div class="row" style="gap:12px">
        <div class="fc-trust-bar__icon" aria-hidden="true">{{ icon('shield', 18) }}</div>
        <div>
          <div class="strong" style="font-weight:600">Komunitas kampus terverifikasi</div>
          <div class="small muted">Setiap penjual terverifikasi dengan NIM dan email resmi kampus</div>
        </div>
      </div>
      <span class="fc-trust-bar__meta">QRIS Escrow · COD Tunai</span>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      var carousel = document.getElementById('fc-hero-carousel');
      var track = document.getElementById('fc-hero-track');
      if (!carousel || !track) return;

      var slideCount = parseInt(carousel.getAttribute('data-slide-count') || '1', 10);
      if (slideCount < 2) return;

      var dots = Array.prototype.slice.call(carousel.querySelectorAll('[data-hero-dot]'));
      var index = 0;
      var timer = null;
      var AUTO_MS = 5000;

      function goTo(nextIdx) {
        index = ((nextIdx % slideCount) + slideCount) % slideCount;
        track.style.transform = 'translateX(-' + (index * 100) + '%)';
        dots.forEach(function (dot, i) {
          var active = i === index;
          dot.classList.toggle('is-active', active);
          dot.setAttribute('aria-selected', active ? 'true' : 'false');
        });
      }

      function startAuto() {
        stopAuto();
        timer = setInterval(function () { goTo(index + 1); }, AUTO_MS);
      }
      function stopAuto() {
        if (timer) { clearInterval(timer); timer = null; }
      }

      dots.forEach(function (dot) {
        dot.addEventListener('click', function () {
          var target = parseInt(dot.getAttribute('data-hero-dot') || '0', 10);
          goTo(target);
          startAuto();
        });
      });

      var prevBtn = document.getElementById('fc-hero-prev');
      var nextBtn = document.getElementById('fc-hero-next');
      if (prevBtn) prevBtn.addEventListener('click', function () { goTo(index - 1); startAuto(); });
      if (nextBtn) nextBtn.addEventListener('click', function () { goTo(index + 1); startAuto(); });

      carousel.addEventListener('mouseenter', stopAuto);
      carousel.addEventListener('mouseleave', startAuto);
      carousel.addEventListener('focusin', stopAuto);
      carousel.addEventListener('focusout', startAuto);

      var startX = 0;
      var startY = 0;
      var dragging = false;

      function onStart(x, y, target) {
        if (target && target.closest('a, button')) return;
        startX = x;
        startY = y;
        dragging = true;
        stopAuto();
      }

      function onEnd(endX) {
        if (!dragging) return;
        dragging = false;
        var dx = endX - startX;
        if (Math.abs(dx) >= 45) {
          goTo(dx < 0 ? index + 1 : index - 1);
        }
        startAuto();
      }

      carousel.addEventListener('touchstart', function (e) {
        if (e.touches.length !== 1) return;
        onStart(e.touches[0].clientX, e.touches[0].clientY, e.target);
      }, { passive: true });

      carousel.addEventListener('touchend', function (e) {
        if (!dragging) return;
        var touch = e.changedTouches && e.changedTouches[0];
        onEnd(touch ? touch.clientX : startX);
      }, { passive: true });

      carousel.addEventListener('mousedown', function (e) {
        if (e.button !== 0) return;
        onStart(e.clientX, e.clientY, e.target);
      });
      window.addEventListener('mouseup', function (e) {
        if (!dragging) return;
        onEnd(e.clientX);
      });

      startAuto();
    })();
  </script>
@endpush
