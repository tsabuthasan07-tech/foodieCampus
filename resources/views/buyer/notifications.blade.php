@extends('layouts.buyer')
@section('title', 'Notifikasi — FoodieCampus')

@section('content')
  @php
    $filter = $filter ?? 'all';
    $counts = $counts ?? ['all' => 0, 'unread' => 0, 'orders' => 0, 'chat' => 0, 'reports' => 0];
    $emptyState = match ($filter) {
        'unread' => [
            'title' => 'Semua notifikasi sudah dibaca',
            'desc' => 'Tidak ada pemberitahuan baru yang belum terbaca saat ini.',
        ],
        'orders' => [
            'title' => 'Belum ada notifikasi pesanan',
            'desc' => 'Pembaruan status pesanan dan konfirmasi pembayaran Midtrans akan tampil di sini.',
        ],
        'chat' => [
            'title' => 'Belum ada notifikasi obrolan & titik temu',
            'desc' => 'Usulan serta kesepakatan titik temu dari penjual akan muncul di tab ini.',
        ],
        'reports' => [
            'title' => 'Belum ada notifikasi laporan',
            'desc' => 'Perkembangan tiket laporan atau keputusan mediasi Admin akan tampil di sini.',
        ],
        default => [
            'title' => 'Belum ada notifikasi saat ini.',
            'desc' => 'Pemberitahuan mengenai pesanan, obrolan, titik temu, dan laporan akan tampil di sini.',
        ],
    };
  @endphp

  <a class="back-btn" href="{{ route('buyer.home') }}">{{ icon('arrowLeft', 16) }} Kembali</a>

  <div class="between wrap" style="gap:12px">
    <div>
      <h1 class="page-title">Notifikasi</h1>
      <p class="page-sub">Pantau pembaruan pesanan, pembayaran, kesepakatan titik temu, dan laporan secara real-time.</p>
    </div>
    <button type="button"
            class="fc-btn-primary-soft btn--sm"
            id="fc-page-markall-btn"
            data-mark-all-url="{{ route('notifications.mark-all-read') }}"
            @disabled(($counts['unread'] ?? 0) <= 0)>
      {{ icon('check', 15) }} Tandai Semua Dibaca
    </button>
  </div>

  <div class="fc-filter-bar" style="margin-top:20px;margin-bottom:20px">
    <a href="{{ route('buyer.notifications', ['filter' => 'all']) }}" class="fc-filter-pill {{ $filter === 'all' ? 'is-active' : '' }}">
      <span>Semua</span>
      <span class="fc-filter-pill__count">{{ $counts['all'] }}</span>
    </a>
    <a href="{{ route('buyer.notifications', ['filter' => 'unread']) }}" class="fc-filter-pill {{ $filter === 'unread' ? 'is-active' : '' }}">
      <span>Belum Dibaca</span>
      <span class="fc-filter-pill__count" id="fc-notif-tab-unread-count">{{ $counts['unread'] }}</span>
    </a>
    <a href="{{ route('buyer.notifications', ['filter' => 'orders']) }}" class="fc-filter-pill {{ $filter === 'orders' ? 'is-active' : '' }}">
      <span>Pesanan</span>
      <span class="fc-filter-pill__count">{{ $counts['orders'] }}</span>
    </a>
    <a href="{{ route('buyer.notifications', ['filter' => 'chat']) }}" class="fc-filter-pill {{ $filter === 'chat' ? 'is-active' : '' }}">
      <span>Obrolan &amp; Titik Temu</span>
      <span class="fc-filter-pill__count">{{ $counts['chat'] }}</span>
    </a>
    <a href="{{ route('buyer.notifications', ['filter' => 'reports']) }}" class="fc-filter-pill {{ $filter === 'reports' ? 'is-active' : '' }}">
      <span>Laporan</span>
      <span class="fc-filter-pill__count">{{ $counts['reports'] }}</span>
    </a>
  </div>

  <div class="stack" style="gap:10px" id="fc-notif-page-list">
    @forelse ($notifications as $nf)
      <article class="fc-notif-card {{ $nf['is_unread'] ? 'is-unread' : '' }}"
               data-notif-id="{{ $nf['id'] }}"
               data-notif-read-url="{{ route('notifications.read', $nf['id']) }}"
               data-notif-unread="{{ $nf['is_unread'] ? '1' : '0' }}"
               @if (! empty($nf['action_url'])) data-notif-href="{{ $nf['action_url'] }}" @endif>
        <span class="fc-notif-item__icon fc-notif-item__icon--{{ $nf['tone'] }}">
          {{ icon($nf['icon'], 18) }}
        </span>

        <div class="fc-notif-card__content">
          <div class="between wrap" style="gap:8px">
            <div class="row wrap" style="gap:8px;align-items:center">
              <span class="fc-notif-cat-badge fc-notif-cat-badge--{{ $nf['tone'] }}">{{ $nf['category_label'] }}</span>
              @if ($nf['is_unread'])
                <span class="fc-notif-card__dot" aria-label="Belum dibaca"></span>
              @endif
            </div>
            <span class="tiny muted">{{ $nf['time_wib'] }}</span>
          </div>

          <h3 class="fc-notif-card__title mt-6">{{ $nf['title'] }}</h3>
          @if ($nf['body'] !== '')
            <p class="small muted mt-4" style="line-height:1.5;margin-bottom:0">{{ $nf['body'] }}</p>
          @endif

          <div class="between wrap mt-10" style="gap:8px">
            <span class="tiny muted">{{ $nf['time_relative'] }}</span>
            <div class="row wrap" style="gap:8px">
              @if ($nf['is_unread'])
                <button type="button"
                        class="fc-btn-secondary btn--sm"
                        data-notif-single-read
                        data-read-url="{{ route('notifications.read', $nf['id']) }}">
                  {{ icon('check', 13) }} Tandai dibaca
                </button>
              @endif
              @if (! empty($nf['action_url']))
                <a href="{{ $nf['action_url'] }}"
                   class="fc-btn-primary-soft btn--sm"
                   data-notif-open-link>
                  Buka Detail →
                </a>
              @endif
            </div>
          </div>
        </div>
      </article>
    @empty
      <div class="card">
        <div class="empty">
          <div class="empty__icon" style="background:#FFF7ED;color:#F97316">{{ icon('bell', 24) }}</div>
          <h3>{{ $emptyState['title'] }}</h3>
          <p>{{ $emptyState['desc'] }}</p>
        </div>
      </div>
    @endforelse
  </div>

  @if ($notifications->hasPages())
    <div class="between wrap mt-20" style="gap:10px">
      <div class="tiny muted">
        Menampilkan halaman <b>{{ $notifications->currentPage() }}</b> dari <b>{{ $notifications->lastPage() }}</b> ({{ $notifications->total() }} notifikasi)
      </div>
      <div class="row" style="gap:8px">
        @if ($notifications->onFirstPage())
          <button type="button" class="fc-btn-secondary btn--sm" disabled>← Sebelumnya</button>
        @else
          <a href="{{ $notifications->previousPageUrl() }}" class="fc-btn-secondary btn--sm">← Sebelumnya</a>
        @endif

        @if ($notifications->hasMorePages())
          <a href="{{ $notifications->nextPageUrl() }}" class="fc-btn-secondary btn--sm">Berikutnya →</a>
        @else
          <button type="button" class="fc-btn-secondary btn--sm" disabled>Berikutnya →</button>
        @endif
      </div>
    </div>
  @endif
@endsection

@push('scripts')
  <script>
    (function () {
      var csrfMeta = document.querySelector('meta[name="csrf-token"]');
      var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
      var pageMarkAll = document.getElementById('fc-page-markall-btn');

      function syncDropdownItem(id) {
        var ddItem = document.querySelector('.fc-notif-item[data-notif-id="' + id + '"]');
        if (ddItem) {
          ddItem.classList.remove('is-unread');
          ddItem.setAttribute('data-notif-unread', '0');
          var d = ddItem.querySelector('.fc-notif-item__dot');
          if (d) d.remove();
        }
      }

      if (pageMarkAll) {
        pageMarkAll.addEventListener('click', function () {
          var url = pageMarkAll.getAttribute('data-mark-all-url');
          if (!url) return;
          pageMarkAll.disabled = true;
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
              document.querySelectorAll('.fc-notif-card.is-unread, .fc-notif-item.is-unread').forEach(function (el) {
                el.classList.remove('is-unread');
                el.setAttribute('data-notif-unread', '0');
                var dot = el.querySelector('.fc-notif-card__dot, .fc-notif-item__dot');
                if (dot) dot.remove();
                var btn = el.querySelector('[data-notif-single-read]');
                if (btn) btn.remove();
              });
              if (typeof window.__fcUpdateUnreadBadges === 'function') {
                window.__fcUpdateUnreadBadges(0);
              }
            })
            .catch(function () { pageMarkAll.disabled = false; });
        });
      }

      // Tombol individual "Tandai dibaca" via AJAX tanpa layout jump
      document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-notif-single-read]');
        if (!btn) return;
        e.stopPropagation();

        var card = btn.closest('.fc-notif-card');
        var url = btn.getAttribute('data-read-url');
        var id = card ? card.getAttribute('data-notif-id') : '';
        if (!url) return;

        btn.disabled = true;
        fetch(url, {
          method: 'PATCH',
          headers: {
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          }
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (card) {
              card.classList.remove('is-unread');
              card.setAttribute('data-notif-unread', '0');
              var dot = card.querySelector('.fc-notif-card__dot');
              if (dot) dot.remove();
            }
            btn.remove();
            if (id) syncDropdownItem(id);
            if (typeof window.__fcUpdateUnreadBadges === 'function' && typeof data.unread_count === 'number') {
              window.__fcUpdateUnreadBadges(data.unread_count);
            }
          })
          .catch(function () { btn.disabled = false; });
      });

      // Klik tombol "Buka Detail" pada kartu belum dibaca -> tandai dibaca lalu navigasi
      document.addEventListener('click', function (e) {
        var link = e.target.closest('[data-notif-open-link]');
        if (!link) return;
        var card = link.closest('.fc-notif-card');
        if (!card || card.getAttribute('data-notif-unread') !== '1') return;

        e.preventDefault();
        var href = link.getAttribute('href') || '#';
        var url = card.getAttribute('data-notif-read-url');
        fetch(url, {
          method: 'PATCH',
          headers: {
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          }
        })
          .catch(function () {})
          .finally(function () { window.location.href = href; });
      });
    })();
  </script>
@endpush
