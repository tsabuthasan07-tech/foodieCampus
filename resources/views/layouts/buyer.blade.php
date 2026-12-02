{{-- Layout pembeli: topbar + bottom nav mobile --}}
@extends('layouts.app')

@section('body')
  @php
    $active = match (true) {
        request()->routeIs('buyer.home', 'buyer.product', 'buyer.store') => 'home',
        request()->routeIs('buyer.search') => 'search',
        request()->routeIs('buyer.orders', 'buyer.order', 'buyer.status') => 'orders',
        request()->routeIs('buyer.chat.*') => 'chat',
        request()->routeIs('buyer.profile', 'buyer.notifications') => 'profile',
        default => '',
    };
    $cartCount = 0;
    $buyerUnreadChatCount = 0;
    $unreadNotifCount = 0;
    $headerNotifications = [];
    if (auth()->check()) {
        $navCounters = \App\Support\CacheHelper::buyerNavCounters((int) auth()->id());
        $cartCount = $navCounters['cart_count'];
        $buyerUnreadChatCount = $navCounters['unread_chat'];
        $unreadNotifCount = $navCounters['unread_notif'];

        try {
            $authUser = auth()->user();
            $headerNotifications = $authUser->notifications()
                ->latest('created_at')
                ->limit(7)
                ->get()
                ->map(fn ($n) => \App\Support\NotificationPresenter::format($n))
                ->all();
        } catch (\Throwable) {
        }
    }
    $unreadBadgeText = $unreadNotifCount > 9 ? '9+' : (string) $unreadNotifCount;

    $isChatRoute = request()->routeIs('buyer.chat.*');
    $isNotifRoute = request()->routeIs('buyer.notifications');
    $isCartRoute = request()->routeIs('buyer.cart', 'buyer.checkout', 'buyer.payment');
    $initial = data_get(demo_user(), 'initial', 'D');
    $bottomNav = [
        ['home', 'buyer.home', 'Jelajahi', 'home', 0],
        ['search', 'buyer.search', 'Cari', 'search', 0],
        ['orders', 'buyer.orders', 'Pesanan', 'receipt', 0],
        ['chat', 'buyer.chat.index', 'Obrolan', 'chat', $buyerUnreadChatCount],
        ['profile', 'buyer.profile', 'Profil', 'user', 0],
    ];
  @endphp

  <header class="topbar">
    <div class="topbar__inner container">
      <a class="brand" href="{{ route('buyer.home') }}">@include('partials.logo')</a>
      <nav class="topnav">
        <a class="{{ $active === 'home' ? 'active' : '' }}" href="{{ route('buyer.home') }}">Jelajahi</a>
        <a class="{{ $active === 'orders' ? 'active' : '' }}" href="{{ route('buyer.orders') }}">Pesanan</a>
        <a class="{{ $active === 'profile' ? 'active' : '' }}" href="{{ route('buyer.profile') }}">Profil</a>
      </nav>
      <div class="topbar__right">
        {{-- 1. + Buka Toko / Jadi Penjual --}}
        @include('partials.role-switch')

        {{-- 2. Obrolan --}}
        <a class="icon-btn fc-nav-icon-btn {{ $isChatRoute ? 'is-active' : '' }}" href="{{ route('buyer.chat.index') }}" aria-label="Obrolan" title="Obrolan">
          {{ icon('chat', 20) }}@if ($buyerUnreadChatCount)<span class="fc-notif-badge">{{ $buyerUnreadChatCount > 9 ? '9+' : $buyerUnreadChatCount }}</span>@endif
        </a>

        {{-- 3. Notifikasi (Dropdown Real-DB) --}}
        <div class="fc-notif-wrap" id="fc-notif-dropdown-wrap">
          <button type="button"
                  class="icon-btn fc-nav-icon-btn {{ $isNotifRoute ? 'is-active' : '' }}"
                  id="fc-notif-trigger"
                  aria-label="Notifikasi"
                  title="Notifikasi"
                  aria-expanded="false"
                  aria-haspopup="true">
            {{ icon('bell', 20) }}
            <span class="fc-notif-badge {{ $unreadNotifCount > 0 ? '' : 'is-hidden' }}" id="fc-notif-bell-badge" data-unread-badge>{{ $unreadBadgeText }}</span>
          </button>

          <div class="fc-notif-menu" id="fc-notif-menu" role="menu" aria-label="Daftar Notifikasi">
            <div class="fc-notif-menu__head">
              <div class="row" style="gap:8px;align-items:center">
                <span class="fc-notif-menu__title">Notifikasi</span>
                <span class="fc-notif-menu__count {{ $unreadNotifCount > 0 ? '' : 'is-hidden' }}" id="fc-notif-head-badge" data-unread-count-pill>{{ $unreadNotifCount }} baru</span>
              </div>
              <button type="button"
                      class="fc-notif-markall {{ $unreadNotifCount > 0 ? '' : 'is-hidden' }}"
                      id="fc-notif-markall-btn"
                      data-mark-all-url="{{ route('notifications.mark-all-read') }}">
                Tandai semua dibaca
              </button>
            </div>

            <div class="fc-notif-menu__list" id="fc-notif-menu-list">
              @forelse ($headerNotifications as $nf)
                <a href="{{ $nf['action_url'] ?: route('buyer.notifications') }}"
                   class="fc-notif-item {{ $nf['is_unread'] ? 'is-unread' : '' }}"
                   data-notif-id="{{ $nf['id'] }}"
                   data-notif-read-url="{{ route('notifications.read', $nf['id']) }}"
                   data-notif-unread="{{ $nf['is_unread'] ? '1' : '0' }}">
                  <span class="fc-notif-item__icon fc-notif-item__icon--{{ $nf['tone'] }}">
                    {{ icon($nf['icon'], 16) }}
                  </span>
                  <div class="fc-notif-item__body">
                    <div class="fc-notif-item__title">{{ $nf['title'] }}</div>
                    @if ($nf['body'] !== '')
                      <div class="fc-notif-item__snippet">{{ \Illuminate\Support\Str::limit($nf['body'], 85) }}</div>
                    @endif
                    <div class="fc-notif-item__time">{{ $nf['time_relative'] }} · {{ $nf['time_wib'] }}</div>
                  </div>
                  @if ($nf['is_unread'])
                    <span class="fc-notif-item__dot" aria-label="Belum dibaca"></span>
                  @endif
                </a>
              @empty
                <div class="fc-notif-empty">
                  <div class="fc-notif-empty__icon">{{ icon('bell', 22) }}</div>
                  <div class="small strong">Belum ada notifikasi saat ini.</div>
                  <div class="tiny muted mt-4">Pembaruan pesanan, obrolan, dan laporan akan tampil di sini.</div>
                </div>
              @endforelse
            </div>

            <div class="fc-notif-menu__foot">
              <a href="{{ route('buyer.notifications') }}" class="fc-notif-menu__all">Lihat semua notifikasi →</a>
            </div>
          </div>
        </div>

        {{-- 4. Keranjang (Shopping Bag SVG) --}}
        <a class="icon-btn fc-nav-icon-btn {{ $isCartRoute ? 'is-active' : '' }}" href="{{ route('buyer.cart') }}" aria-label="Keranjang" title="Keranjang">
          {{ icon('bag', 20) }}@if ($cartCount)<span class="cart-count">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>@endif
        </a>

        {{-- 5. Avatar Pengguna --}}
        <a class="avatar" href="{{ route('buyer.profile') }}" aria-label="Profil" title="Profil">{{ $initial }}</a>
      </div>
    </div>
  </header>

  <main class="container buyer-main page-enter" style="flex: 1 0 auto">
    @yield('content')
  </main>

  @if (! $isChatRoute)
    @include('partials.footer')
  @endif

  <nav class="bottom-nav">
    @foreach ($bottomNav as [$key, $routeName, $label, $ic, $badge])
      <a class="{{ $active === $key ? 'active' : '' }}" href="{{ route($routeName) }}" style="position:relative">
        {{ icon($ic, 20) }}
        @if ($badge)<span class="chat-nav-badge chat-nav-badge--mobile">{{ $badge }}</span>@endif
        <span>{{ $label }}</span>
      </a>
    @endforeach
  </nav>

  @push('scripts')
    <script>
      (function () {
        if (window.__fcNotifDropdownBound) return;
        window.__fcNotifDropdownBound = true;

        var wrap = document.getElementById('fc-notif-dropdown-wrap');
        var trigger = document.getElementById('fc-notif-trigger');
        var markAllBtn = document.getElementById('fc-notif-markall-btn');
        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

        function updateUnreadBadges(count) {
          var bellBadge = document.getElementById('fc-notif-bell-badge');
          var headBadge = document.getElementById('fc-notif-head-badge');
          var pageMarkAll = document.getElementById('fc-page-markall-btn');

          if (bellBadge) {
            if (count > 0) {
              bellBadge.textContent = count > 9 ? '9+' : String(count);
              bellBadge.classList.remove('is-hidden');
            } else {
              bellBadge.textContent = '0';
              bellBadge.classList.add('is-hidden');
            }
          }
          if (headBadge) {
            if (count > 0) {
              headBadge.textContent = count + ' baru';
              headBadge.classList.remove('is-hidden');
            } else {
              headBadge.classList.add('is-hidden');
            }
          }
          if (markAllBtn) {
            markAllBtn.classList.toggle('is-hidden', count <= 0);
          }
          if (pageMarkAll) {
            pageMarkAll.disabled = count <= 0;
          }
          var unreadTabCount = document.getElementById('fc-notif-tab-unread-count');
          if (unreadTabCount) {
            unreadTabCount.textContent = String(Math.max(0, count));
          }
        }
        window.__fcUpdateUnreadBadges = updateUnreadBadges;

        function setOpen(open) {
          if (!wrap || !trigger) return;
          wrap.classList.toggle('is-open', open);
          trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        if (trigger && wrap) {
          trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            setOpen(!wrap.classList.contains('is-open'));
          });

          document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target)) setOpen(false);
          });

          document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') setOpen(false);
          });
        }

        if (markAllBtn) {
          markAllBtn.addEventListener('click', function () {
            var url = markAllBtn.getAttribute('data-mark-all-url');
            if (!url) return;
            markAllBtn.disabled = true;
            fetch(url, {
              method: 'POST',
              headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
              }
            })
              .then(function (r) { return r.json(); })
              .then(function () {
                document.querySelectorAll('.fc-notif-item.is-unread, .fc-notif-card.is-unread').forEach(function (el) {
                  el.classList.remove('is-unread');
                  el.setAttribute('data-notif-unread', '0');
                  var dot = el.querySelector('.fc-notif-item__dot, .fc-notif-card__dot');
                  if (dot) dot.remove();
                  var singleBtn = el.querySelector('[data-notif-single-read]');
                  if (singleBtn) singleBtn.remove();
                });
                updateUnreadBadges(0);
              })
              .catch(function () {})
              .finally(function () { markAllBtn.disabled = false; });
          });
        }

        // Klik item di dropdown -> tandai dibaca via AJAX lalu navigasi
        document.addEventListener('click', function (e) {
          var item = e.target.closest('.fc-notif-item[data-notif-read-url]');
          if (!item) return;
          if (item.getAttribute('data-notif-unread') !== '1') return;

          e.preventDefault();
          var targetHref = item.getAttribute('href') || '#';
          var readUrl = item.getAttribute('data-notif-read-url');
          item.classList.remove('is-unread');
          item.setAttribute('data-notif-unread', '0');
          var dot = item.querySelector('.fc-notif-item__dot');
          if (dot) dot.remove();

          fetch(readUrl, {
            method: 'PATCH',
            headers: {
              'X-CSRF-TOKEN': csrfToken,
              'X-Requested-With': 'XMLHttpRequest',
              'Accept': 'application/json'
            }
          })
            .then(function (r) { return r.json(); })
            .then(function (data) {
              if (typeof data.unread_count === 'number') updateUnreadBadges(data.unread_count);
            })
            .catch(function () {})
            .finally(function () {
              window.location.href = targetHref;
            });
        });
      })();
    </script>
  @endpush
@endsection
