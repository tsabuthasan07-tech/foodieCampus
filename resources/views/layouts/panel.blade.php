{{-- Shell panel (sidebar) dipakai bersama oleh layout penjual dan admin. Butuh variabel $role. --}}
@extends('layouts.app')

@section('body')
  @php
    $isSeller = $role === 'seller';
    $user = demo_user();

    $sellerActiveCount = 0;
    $sellerUnreadChatCount = 0;
    if ($isSeller && auth()->check()) {
        $storeId = \App\Models\Store::where('user_id', auth()->id())->value('id');
        if ($storeId) {
            $sellerActiveCount = \App\Models\Order::where('store_id', $storeId)
                ->whereBetween('order_status', [0, 2])
                ->count();
        }
        $sellerUnreadChatCount = chat_unread_count('seller');
    }

    // [pola route aktif, route tujuan, label, ikon, badge]
    $nav = $isSeller
        ? [
            [['seller.dashboard'], 'seller.dashboard', 'Dashboard', 'grid', 0],
            [['seller.orders', 'seller.order'], 'seller.orders', 'Pesanan', 'receipt', $sellerActiveCount],
            [['seller.products*'], 'seller.products', 'Produk', 'box', 0],
            [['seller.preorder'], 'seller.preorder', 'Pre-order', 'clock', 0],
            [['seller.chat.*'], 'seller.chat.index', 'Obrolan', 'chat', $sellerUnreadChatCount],
            [['seller.earnings'], 'seller.earnings', 'Pendapatan', 'wallet', 0],
            [['seller.promo'], 'seller.promo', 'Promosi', 'megaphone', 0],
            [['seller.store'], 'seller.store', 'Profil Toko', 'user', 0],
        ]
        : [
            [['admin.dashboard'], 'admin.dashboard', 'Dashboard', 'grid', 0],
            [['admin.verify'], 'admin.verify', 'Verifikasi Akun', 'shield', \App\Models\User::where('seller_verification_status', 'pending')->count()],
            [['admin.bank-verifications*'], 'admin.bank-verifications', 'Verifikasi Rekening', 'wallet', \App\Models\Store::where('bank_verification_status', 'pending')->count()],
            [['admin.users'], 'admin.users', 'Pengguna', 'users', 0],
            [['admin.categories'], 'admin.categories', 'Kategori', 'tag', 0],
            [['admin.moderation'], 'admin.moderation', 'Moderasi Produk', 'box', \App\Models\Product::where('moderation_status', 'pending')->count()],
            [['admin.promotions*'], 'admin.promotions', 'Promosi', 'megaphone', \App\Models\Promotion::where('status', 'pending_approval')->count()],
            [['admin.transactions', 'admin.order'], 'admin.transactions', 'Transaksi', 'receipt', 0],
            [['admin.disputes*'], 'admin.disputes', 'Sengketa', 'alert', \App\Models\Dispute::where('status', 'open')->count()],
            [['admin.payouts*'], 'admin.payouts', 'Pencairan Dana', 'wallet', \App\Models\Withdrawal::where('status', 'pending')->count()],
        ];

    $homeRoute = $isSeller ? 'seller.dashboard' : 'admin.dashboard';
    $name = data_get($user, 'name', $isSeller ? 'Penjual' : 'Admin Kampus');
    $sub = data_get($user, 'sub', $isSeller ? 'Penjual' : 'Administrator platform');
    $initial = data_get($user, 'initial', $isSeller ? 'P' : 'A');
  @endphp

  <div class="shell">
    <div id="fc-panel-drawer-backdrop" class="fc-panel-drawer-backdrop" hidden></div>
    <aside class="sidebar" id="fc-panel-sidebar" aria-label="Navigasi panel">
      <div class="sidebar__brand between">
        <a class="brand" href="{{ route($homeRoute) }}">@include('partials.logo')</a>
        <button type="button" class="fc-panel-drawer-close" id="fc-panel-drawer-close" aria-label="Tutup menu">✕</button>
      </div>
      <div>
        <div class="side-role">{{ $isSeller ? 'Penjual' : 'Admin' }}</div>
        <nav class="side-nav">
          @foreach ($nav as [$patterns, $routeName, $label, $ic, $badge])
            <a class="side-link {{ request()->routeIs(...$patterns) ? 'active' : '' }}" href="{{ route($routeName) }}">
              {{ icon($ic, 16) }}<span>{{ $label }}</span>@if ($badge)<span class="count">{{ $badge }}</span>@endif
            </a>
          @endforeach
        </nav>
      </div>
      <div class="side-foot">
        <div class="side-user">
          <div class="avatar avatar--sm">{{ $initial }}</div>
          <div class="grow"><div class="side-user__name">{{ $name }}</div><div class="side-user__role">{{ $sub }}</div></div>
        </div>
        @include('partials.role-switch')
        <form method="POST" action="{{ route('logout') }}" style="display:contents">
          @csrf
          <button class="fc-btn-danger-soft btn--sm" type="submit">{{ icon('logout', 16) }} Keluar</button>
        </form>
      </div>
    </aside>

    <div class="shell-main">
      <header class="mobile-head">
        <button type="button" class="icon-btn fc-panel-drawer-toggle" id="fc-panel-drawer-open" aria-label="Buka menu navigasi" aria-controls="fc-panel-sidebar" aria-expanded="false">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <a class="brand" href="{{ route($homeRoute) }}">@include('partials.logo')</a>
        <div style="margin-left:auto">@include('partials.role-switch')</div>
        <div class="avatar avatar--sm">{{ $initial }}</div>
      </header>
      <div class="mobile-tabs">
        @foreach ($nav as [$patterns, $routeName, $label, $ic, $badge])
          <a class="{{ request()->routeIs(...$patterns) ? 'active' : '' }}" href="{{ route($routeName) }}">{{ icon($ic, 15) }}{{ $label }}</a>
        @endforeach
      </div>
      <main class="content page-enter">
        @yield('content')
      </main>
    </div>
  </div>

  @push('scripts')
    <script>
      (function () {
        var sidebar = document.getElementById('fc-panel-sidebar');
        var backdrop = document.getElementById('fc-panel-drawer-backdrop');
        var openBtn = document.getElementById('fc-panel-drawer-open');
        var closeBtn = document.getElementById('fc-panel-drawer-close');
        if (!sidebar || !backdrop || !openBtn) return;

        function setOpen(open) {
          sidebar.classList.toggle('is-open', open);
          backdrop.hidden = !open;
          openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
          document.body.style.overflow = open ? 'hidden' : '';
        }

        openBtn.addEventListener('click', function () { setOpen(true); });
        if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });
        backdrop.addEventListener('click', function () { setOpen(false); });
        document.addEventListener('keydown', function (e) {
          if (e.key === 'Escape' && sidebar.classList.contains('is-open')) setOpen(false);
        });
      })();
    </script>
  @endpush
@endsection
