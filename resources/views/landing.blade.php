@extends('layouts.guest')
@section('title', 'FoodieCampus — Marketplace F&B Mahasiswa')

@section('content')
  <header class="topbar">
    <div class="topbar__inner container">
      <a class="brand" href="{{ route('landing') }}">@include('partials.logo')</a>
      <div class="topbar__right">
        <a class="fc-nav-quiet-link" href="{{ route('login') }}">Masuk</a>
        <a class="btn btn--sm" href="{{ route('register') }}">Daftar</a>
      </div>
    </div>
  </header>

  <section class="hero">
    <div class="container hero__inner">
      <div class="hero__copy">
        <div class="eyebrow">Marketplace kuliner kampus</div>
        <h1>Makanan dari <span>mahasiswa</span>, untuk mahasiswa</h1>
        <p>Pesan pre-order atau ready stock langsung dari penjual di kampusmu. Sepakati titik temu lewat Obrolan, bayar dengan QRIS Escrow atau tunai COD saat serah terima.</p>
        <div class="hero__cta">
          <a class="btn btn--lg" href="{{ route('buyer.home') }}">Jelajahi menu {{ icon('chevron', 16) }}</a>
          <a class="btn btn--outline btn--lg" href="{{ route('register') }}">Mulai jualan</a>
        </div>
        <div class="hero__proof">
          <div><b>{{ number_format($totalUsers ?? 0, 0, ',', '.') }}</b><span>Mahasiswa terdaftar</span></div>
          <div><b>{{ number_format($activeSellers ?? 0, 0, ',', '.') }}</b><span>Toko aktif</span></div>
          <div><b>{{ number_format($totalProducts ?? 0, 0, ',', '.') }}</b><span>Menu tersedia</span></div>
        </div>
      </div>
      <div class="hero__art">
        <div class="hero__frame">
          <img src="{{ asset('food-hero.jpg') }}" alt="Hidangan mahasiswa FoodieCampus" />
        </div>
      </div>
    </div>
  </section>

  <main class="container" style="padding-bottom:48px">
    <div class="section-head" style="margin-top:40px">
      <div>
        <div class="eyebrow">{{ ($hasActivePromotions ?? false) ? 'Promosi hari ini' : 'Sedang buka PO' }}</div>
        <h2 class="section-title" style="font-size:22px;margin-top:2px">Menu pilihan hari ini</h2>
      </div>
      <a class="link" href="{{ route('buyer.search') }}">Lihat semua {{ icon('chevron', 14) }}</a>
    </div>
    <div class="product-grid">
      @foreach ($products as $p)
        <x-product-card :p="$p" />
      @endforeach
    </div>

    <div class="section" style="margin-top:48px">
      <div class="section-head">
        <div>
          <div class="eyebrow">Alur pemesanan</div>
          <h2 class="section-title" style="font-size:20px;margin-top:2px">Cara kerja FoodieCampus</h2>
        </div>
      </div>
      <div class="steps">
        <div class="step">
          <div class="step__num">01</div>
          <h3>Pilih menu pre-order atau ready stock</h3>
          <p>Pantau sisa kuota porsi, batas waktu PO, dan jadwal aktif penjual secara transparan.</p>
        </div>
        <div class="step">
          <div class="step__num">02</div>
          <h3>Pesan dan pilih metode bayar</h3>
          <p>Bayar dengan QRIS Escrow yang aman atau tunai COD langsung di titik temu kampus.</p>
        </div>
        <div class="step">
          <div class="step__num">03</div>
          <h3>Temui penjual di kampus</h3>
          <p>Sepakati jam dan lokasi serah terima lewat Obrolan, lalu ambil pesanan sesuai jadwalmu.</p>
        </div>
      </div>
    </div>

    <div class="promo" style="margin-top:48px">
      <div class="promo__content">
        <div class="fc-hero-kicker">Untuk penjual mahasiswa</div>
        <h2>Punya menu andalan? Buka tokomu hari ini</h2>
        <p>Kelola katalog, kuota PO, jadwal aktif, dan pencairan saldo bebas biaya transfer dari satu dashboard.</p>
        <a class="fc-hero-cta" href="{{ route('register') }}">Daftar sebagai penjual {{ icon('chevron', 16) }}</a>
      </div>
      <div class="fc-hero-slide__emblem" aria-hidden="true">
        <svg width="140" height="140" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="60" cy="60" r="52" stroke-dasharray="3 5" opacity="0.35"/>
          <path d="M26 62h68a34 34 0 0 1-68 0Z"/>
          <path d="M40 96h40"/>
          <path d="M46 44v-10M60 40v-12M74 44v-10"/>
        </svg>
      </div>
    </div>
  </main>

  @include('partials.footer')
@endsection
