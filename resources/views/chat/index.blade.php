@extends($layout)
@section('title', 'Obrolan — FoodieCampus')

@section('content')
  @php
    $isSellerMode = $mode === 'seller';
    $listRoute = $isSellerMode ? 'seller.chat.index' : 'buyer.chat.index';
    $showRoute = $isSellerMode ? 'seller.chat.show' : 'buyer.chat.show';

    $activeOtherName = '';
    $activeOtherSub = '';
    $activeInitial = 'U';
    $activeAvatarUrl = null;
    if ($activeConversation) {
        if ($isSellerMode) {
            $activeOtherName = $activeConversation->buyer?->name ?? 'Pembeli';
            $activeOtherSub = ! empty($activeConversation->buyer?->nim)
                ? 'Pembeli · NIM '.$activeConversation->buyer->nim
                : 'Pembeli Terverifikasi';
            $activeInitial = $activeConversation->buyer?->initial() ?? 'P';
        } else {
            $store = $activeConversation->seller?->store;
            $activeOtherName = $store?->name ?? ($activeConversation->seller?->name ?? 'Penjual');
            $activeOtherSub = 'Penjual · '.($activeConversation->seller?->shortName() ?? 'Toko Kampus');
            $activeInitial = mb_strtoupper(mb_substr($activeOtherName, 0, 1)) ?: 'T';
            $activeAvatarUrl = \App\Services\CloudinaryService::resolveUrl($store?->logo);
        }
    }
  @endphp

  <div class="page-head" style="margin-bottom:14px">
    <div>
      <div class="eyebrow">{{ $isSellerMode ? 'Komunikasi Pembeli' : 'Komunikasi Penjual' }}</div>
      <h1 class="page-title">Obrolan</h1>
      <p class="page-sub">Diskusikan pesanan dan sepakati titik temu serta jam serah terima langsung di sini.</p>
    </div>
  </div>

  @if ($isSellerMode)
    @php
      $myStoreModel = auth()->user()?->store;
      $myActiveStatus = $myStoreModel ? $myStoreModel->active_status : [];
      $myHasSchedule = (bool) ($myActiveStatus['has_schedule'] ?? false);
      $myIsActiveNow = (bool) ($myActiveStatus['is_active_now'] ?? false);
    @endphp
    <div class="fc-seller-hours-banner">
      <div class="fc-seller-hours-banner__left">
        <div class="fc-seller-hours-banner__icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#EA580C" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 7v5l3 2"/>
          </svg>
        </div>
        <div class="fc-seller-hours-banner__body">
          <div class="fc-seller-hours-banner__title-row">
            <strong>Jam Aktif Sesuai Jadwal Kuliah</strong>
            @if (! $myHasSchedule)
              <span class="fc-status-pill fc-status-pill--away">Belum Diatur</span>
            @elseif ($myIsActiveNow)
              <span class="fc-status-pill fc-status-pill--active">● Aktif Sekarang</span>
            @else
              <span class="fc-status-pill fc-status-pill--away">● Di Luar Jam Aktif</span>
            @endif
          </div>
          <p class="fc-seller-hours-banner__desc">
            Tentukan jam kosong kuliah Anda per hari agar pembeli tahu kapan chat cepat dibalas dan bisa janjian serah terima pesanan.
          </p>
        </div>
      </div>
      <a class="fc-btn-active-hours" href="{{ route('seller.store') }}#jam-aktif">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="9"/>
          <path d="M12 7v5l3 2"/>
        </svg>
        <span>Atur Jam Aktif</span>
        <span aria-hidden="true">→</span>
      </a>
    </div>
  @endif

  <div class="fc-chat-shell {{ $showMobileChat ? 'is-mobile-chat' : '' }}">
    {{-- Kolom Kiri: Daftar Percakapan --}}
    <aside class="fc-chat-sidebar">
      <div class="fc-chat-sidebar__head">
        <span>Daftar Obrolan</span>
        <span class="badge badge--gray">{{ $conversations->count() }}</span>
      </div>

      <div class="fc-chat-conv-list">
        @forelse ($conversations as $conv)
          @php
            $isActive = $activeConversation && $activeConversation->id === $conv->id;
            if ($isSellerMode) {
                $cName = $conv->buyer?->name ?? 'Pembeli';
                $cInitial = $conv->buyer?->initial() ?? 'P';
                $cAvatar = null;
            } else {
                $cStore = $conv->store; // Use store relation
                $cName = $cStore?->name ?? ($conv->seller?->name ?? 'Penjual');
                $cInitial = mb_strtoupper(mb_substr($cName, 0, 1)) ?: 'T';
                $cAvatar = \App\Services\CloudinaryService::resolveUrl($cStore?->logo);
            }
            $lastMsg = $conv->latestMessage;
            $previewText = $lastMsg
                ? ($lastMsg->type === 'meetup_proposal' ? '📍 Usulan titik temu' : ($lastMsg->type === 'order_context' ? '📦 ' . $lastMsg->body : $lastMsg->body))
                : 'Belum ada pesan. Mulai obrolan sekarang.';
            $timeLabel = $conv->last_message_at
                ? $conv->last_message_at->format('H:i')
                : ($conv->created_at?->format('H:i') ?? '');
            $unread = (int) ($conv->unread_count ?? 0);
            
            // Cek jumlah pesanan aktif
            $activeOrderCount = \App\Models\Order::where('buyer_id', $conv->buyer_id)
                ->where('store_id', $conv->store_id)
                ->whereIn('order_status', [0, 1, 2])
                ->count();
          @endphp

          <a href="{{ route($showRoute, $conv->id) }}" class="fc-chat-conv-item {{ $isActive ? 'is-active' : '' }}">
            <div class="fc-chat-avatar">
              @if ($cAvatar)
                <img src="{{ $cAvatar }}" alt="{{ $cName }}">
              @else
                <span>{{ $cInitial }}</span>
              @endif
            </div>
            <div class="fc-chat-conv-meta">
              <div class="fc-chat-conv-top">
                <strong class="fc-chat-conv-name">{{ $cName }}</strong>
                <span class="fc-chat-conv-time">{{ $timeLabel }}</span>
              </div>
              <div class="fc-chat-conv-tags">
                @if ($activeOrderCount > 0)
                  <span class="fc-chat-tag fc-chat-tag--order">
                    {{ $activeOrderCount }} Pesanan Aktif
                  </span>
                @elseif ($conv->product)
                  <span class="fc-chat-tag">Tanya Produk</span>
                @endif
              </div>
              <div class="fc-chat-conv-bottom">
                <span class="fc-chat-conv-preview">{{ $previewText }}</span>
                @if ($unread > 0)
                  <span class="fc-chat-unread-badge">{{ $unread }}</span>
                @endif
              </div>
            </div>
          </a>
        @empty
          <div class="empty" style="padding:36px 20px">
            <div class="empty__icon" style="background:#FFF7ED;color:#F97316">{{ icon('chat', 24) }}</div>
            <h3>Belum ada obrolan</h3>
            <p class="tiny muted">
              {{ $isSellerMode ? 'Obrolan dari pembeli akan muncul otomatis saat mereka bertanya atau membuat pesanan.' : 'Klik tombol "Chat Penjual" di halaman produk atau buat pesanan untuk mulai berdiskusi.' }}
            </p>
          </div>
        @endforelse
      </div>
    </aside>

    {{-- Kolom Kanan: Jendela Obrolan Aktif --}}
    <section class="fc-chat-main">
      @if ($activeConversation)
        @php
          $sellerStoreModel = $activeConversation->seller?->store;
          $sellerActiveStatus = $sellerStoreModel ? $sellerStoreModel->active_status : [
              'has_schedule' => false,
              'is_active_now' => false,
              'current_slot' => null,
              'active_until' => null,
              'next_slot_label' => null,
              'today_name' => '',
              'today_slots' => [],
              'schedule' => [],
              'schedule_note' => null,
          ];
          $todaySlots = $sellerActiveStatus['today_slots'] ?? [];
          $hasSchedule = (bool) ($sellerActiveStatus['has_schedule'] ?? false);
          $isSellerActiveNow = (bool) ($sellerActiveStatus['is_active_now'] ?? false);
          $activeUntil = $sellerActiveStatus['active_until'] ?? null;
          $nextSlotLabel = $sellerActiveStatus['next_slot_label'] ?? null;
          $scheduleMap = $sellerActiveStatus['schedule'] ?? [];
          $scheduleNote = $sellerActiveStatus['schedule_note'] ?? null;
          $todayName = $sellerActiveStatus['today_name'] ?? '';

          $combinedSubParts = [];
          if ($isSellerMode) {
              $combinedSubParts[] = 'Pembeli';
              $combinedSubParts[] = $activeConversation->buyer?->name ?? $activeOtherName;
          } else {
              $combinedSubParts[] = 'Penjual';
              $combinedSubParts[] = $activeConversation->seller?->name ?? 'Penjual';
          }
          if ($activeConversation->product) {
              $combinedSubParts[] = $activeConversation->product->name;
          }
          $combinedSubtitle = implode(' · ', array_filter($combinedSubParts));
        @endphp
        {{-- Header Pinned Ringkas (1 Baris) --}}
        <div class="fc-chat-header">
          <div class="fc-chat-header__bar">
            <div class="fc-chat-header__left">
              <a href="{{ route($listRoute, ['list' => 1]) }}" class="fc-chat-back-btn" aria-label="Kembali ke daftar obrolan">
                {{ icon('arrowLeft', 18) }}
              </a>
              <div class="fc-chat-header__avatar">
                @if ($activeAvatarUrl)
                  <img src="{{ $activeAvatarUrl }}" alt="{{ $activeOtherName }}">
                @else
                  <span>{{ $activeInitial }}</span>
                @endif
              </div>
              <div class="fc-chat-header__meta">
                <div class="fc-chat-header__line1">
                  <span class="fc-chat-header__name">{{ $activeOtherName }}</span>

                  @if (! $isSellerMode)
                    <div class="fc-hours-pop-wrap" id="fc-hours-pop-wrap">
                      <button type="button"
                              class="fc-hours-badge {{ ! $hasSchedule ? 'is-neutral' : ($isSellerActiveNow ? 'is-active' : 'is-away') }}"
                              id="fc-hours-pop-trigger"
                              aria-expanded="false"
                              aria-haspopup="true">
                        <span>• {{ ! $hasSchedule ? 'Jam Fleksibel' : ($isSellerActiveNow ? 'Aktif' : 'Di Luar Jam Aktif') }}</span>
                        <svg class="fc-hours-badge__chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                      </button>

                      <div class="fc-hours-popover" id="fc-hours-popover" role="dialog" aria-label="Jadwal Jam Aktif Penjual">
                        <div class="fc-hours-popover__head">
                          @if (! $hasSchedule)
                            <div class="fc-hours-popover__status is-neutral">● Jam aktif fleksibel</div>
                            <div class="tiny muted mt-4">Penjual belum mengatur jadwal jam aktif tetap.</div>
                          @elseif ($isSellerActiveNow)
                            <div class="fc-hours-popover__status is-active">● Sedang Aktif sampai {{ $activeUntil }}</div>
                          @else
                            <div class="fc-hours-popover__status is-away">● Di Luar Jam Aktif</div>
                            @if ($nextSlotLabel)
                              <div class="tiny muted mt-4">Buka kembali: <b>{{ $nextSlotLabel }}</b></div>
                            @endif
                            <div class="tiny muted mt-4">Penjual sedang tidak melayani pesanan di luar jam aktif (sedang kuliah, beristirahat, atau belum buka). Silakan pesan kembali saat toko buka.</div>
                          @endif
                        </div>

                        @if ($hasSchedule)
                          <div class="fc-hours-popover__list">
                            @foreach (\App\Models\Store::DAYS as $day)
                              @php $slots = $scheduleMap[$day] ?? []; @endphp
                              <div class="fc-hours-popover__row {{ $day === $todayName ? 'is-today' : '' }}">
                                <span class="fc-hours-popover__day">{{ $day }}{{ $day === $todayName ? ' (Hari ini)' : '' }}</span>
                                <span class="fc-hours-popover__slots">
                                  @if (! empty($slots))
                                    {{ implode(' · ', array_column($slots, 'label')) }}
                                  @else
                                    <span class="muted">—</span>
                                  @endif
                                </span>
                              </div>
                            @endforeach
                          </div>
                        @endif

                        @if ($scheduleNote)
                          <div class="fc-hours-popover__note">📝 {{ $scheduleNote }}</div>
                        @endif
                      </div>
                    </div>
                  @endif
                </div>
                <div class="fc-chat-header__sub" title="{{ $combinedSubtitle }}">{{ $combinedSubtitle }}</div>
              </div>
            </div>

            <div class="fc-chat-header__right">
              @php
                  // Ambil daftar pesanan aktif untuk buyer dan store ini
                  $activeOrders = \App\Models\Order::where('buyer_id', $activeConversation->buyer_id)
                      ->where('store_id', $activeConversation->store_id)
                      ->whereIn('order_status', [0, 1, 2]) // Pesanan aktif
                      ->latest()
                      ->get();
              @endphp

              @if ($activeOrders->count() > 1)
                <select class="fc-chat-order-switcher" onchange="window.location.href=this.value">
                  @foreach ($activeOrders as $o)
                    <option value="{{ route($isSellerMode ? 'seller.order' : 'buyer.order', $o->order_code) }}"
                            {{ $activeConversation->active_order_id === $o->id ? 'selected' : '' }}>
                      {{ $o->order_code }}
                    </option>
                  @endforeach
                </select>
              @elseif ($activeConversation->order)
                <a class="fc-chat-order-link"
                   href="{{ route($isSellerMode ? 'seller.order' : 'buyer.order', $activeConversation->order->order_code) }}"
                   title="Lihat Detail Pesanan">
                  {{ $activeConversation->order->order_code }} ↗
                </a>
              @elseif ($activeConversation->product)
                <a class="fc-chat-order-link"
                   href="{{ route('buyer.product', $activeConversation->product->id) }}"
                   title="Lihat Halaman Produk">
                  Lihat Produk ↗
                </a>
              @endif
            </div>
          </div>

          {{-- Strip Titik Temu: HANYA tampil jika sudah disepakati --}}
          <div id="fc-agreed-pill" class="fc-chat-agreed-strip {{ $activeConversation->agreed_location ? '' : 'is-hidden' }}">
            @if ($activeConversation->agreed_location)
              <span class="fc-chat-agreed-strip__text">📍 Titik temu disepakati: <b>{{ $activeConversation->agreed_location }}</b> · {{ $activeConversation->agreed_time }}</span>
            @endif
          </div>
        </div>

        {{-- Daftar Pesan --}}
        <div class="fc-chat-messages" id="fc-chat-messages">
          @forelse ($messages as $m)
            <div class="fc-msg-row {{ $m['is_mine'] ? 'is-mine' : 'is-other' }}" data-msg-id="{{ $m['id'] }}">
              @if ($m['type'] === 'meetup_proposal')
                @php
                  $meta = $m['metadata'] ?? [];
                  $status = $meta['status'] ?? 'pending';
                @endphp
                <div class="fc-meetup-card {{ $status === 'accepted' ? 'is-accepted' : '' }}" data-meetup-card="{{ $m['id'] }}">
                  <div class="fc-meetup-card__head">
                    <span>📍 Usulan Titik Temu</span>
                    <span class="fc-meetup-status {{ $status === 'accepted' ? 'is-accepted' : 'is-pending' }}" data-meetup-status="{{ $m['id'] }}">
                      {{ $status === 'accepted' ? '✓ Disepakati' : 'Menunggu' }}
                    </span>
                  </div>
                  <div class="fc-meetup-card__body">
                    <div class="fc-meetup-row">
                      <span class="fc-meetup-label">Lokasi / Gedung</span>
                      <strong>{{ $meta['location'] ?? '-' }}</strong>
                    </div>
                    @if (! empty($meta['landmark']))
                      <div class="fc-meetup-row">
                        <span class="fc-meetup-label">Patokan</span>
                        <span>{{ $meta['landmark'] }}</span>
                      </div>
                    @endif
                    <div class="fc-meetup-row">
                      <span class="fc-meetup-label">Jam Ketemuan</span>
                      <strong>{{ $meta['time'] ?? '-' }}</strong>
                    </div>
                  </div>
                  <div class="fc-meetup-card__foot" data-meetup-foot="{{ $m['id'] }}">
                    @if ($status === 'accepted')
                      <div class="fc-meetup-accepted-banner">✓ Disepakati bersama</div>
                    @elseif (! $m['is_mine'])
                      <button type="button" class="fc-meetup-accept-btn" data-accept-meetup="{{ $m['id'] }}">
                        ✓ Sepakati Lokasi Ini
                      </button>
                    @else
                      <span class="tiny muted">Menunggu lawan bicara menyepakati lokasi ini…</span>
                    @endif
                  </div>
                  <div class="fc-msg-time">{{ $m['time'] }}</div>
                </div>
              @else
                <div class="fc-msg-bubble">
                  <div class="fc-msg-text">{{ $m['body'] }}</div>
                  <div class="fc-msg-time">{{ $m['time'] }}</div>
                </div>
              @endif
            </div>
          @empty
            <div class="fc-chat-empty-msg" id="fc-chat-empty-msg">
              Belum ada pesan di obrolan ini. Sapa lawan bicaramu atau klik ikon pin <b>📍</b> untuk mengajukan titik temu!
            </div>
          @endforelse
        </div>

        {{-- Popover Form Ajukan Titik Temu --}}
        <div class="fc-meetup-popover" id="fc-meetup-popover" hidden>
          <div class="between" style="margin-bottom:10px">
            <strong class="fc-meetup-popover__title">📍 Ajukan Titik Temu</strong>
            <button type="button" class="fc-meetup-close-btn" id="fc-meetup-close-btn" aria-label="Tutup form">&times;</button>
          </div>
          <form id="fc-meetup-form" class="fc-meetup-form-grid">
            <div class="field">
              <label class="label" for="meetup-location">Lokasi / Gedung</label>
              <input class="input" id="meetup-location" name="location" type="text" maxlength="140" placeholder="Contoh: Gedung A · Lobby" required>
            </div>
            <div class="field">
              <label class="label" for="meetup-time">Jam Ketemuan</label>
              <input class="input" id="meetup-time" name="time" type="text" maxlength="80" placeholder="Contoh: Hari ini · 12.15 WIB" required>
            </div>
            <div class="field fc-meetup-field-full">
              <label class="label" for="meetup-landmark">Patokan (opsional)</label>
              <input class="input" id="meetup-landmark" name="landmark" type="text" maxlength="140" placeholder="Contoh: Dekat tangga utama / gerbang kanan">
            </div>
            @if (! empty($todaySlots))
              <div class="fc-quick-slots-wrap fc-meetup-field-full">
                <span class="tiny muted" style="font-weight:700">Jam aktif penjual hari ini ({{ $sellerActiveStatus['today_name'] }}):</span>
                <div class="fc-quick-slots-row">
                  @foreach ($todaySlots as $slot)
                    <button type="button" class="fc-quick-slot-chip" data-pick-slot="Hari ini, {{ $slot['label'] }}">
                      🕒 {{ $slot['label'] }}
                    </button>
                  @endforeach
                </div>
              </div>
            @endif
            <div class="row fc-meetup-field-full" style="justify-content:flex-end;gap:8px;margin-top:2px">
              <button type="button" class="btn btn--ghost btn--sm" id="fc-meetup-cancel-btn">Batal</button>
              <button type="submit" class="btn btn--sm" id="fc-meetup-submit-btn">Kirim Usulan Titik Temu</button>
            </div>
          </form>
        </div>

        {{-- Composer Pesan --}}
        <form class="fc-chat-composer" id="fc-chat-form" autocomplete="off">
          <button type="button" class="fc-composer-pin-btn" id="fc-meetup-toggle-btn" title="Ajukan Titik Temu" aria-label="Ajukan Titik Temu">
            {{ icon('pin', 18) }}
            <span class="fc-composer-pin-label">Titik Temu</span>
          </button>
          <input class="input fc-composer-input" id="fc-chat-input" name="body" type="text" maxlength="1500" placeholder="Tulis pesan..." required>
          <button type="submit" class="btn fc-composer-send-btn" id="fc-chat-send-btn" aria-label="Kirim pesan">
            {{ icon('send', 16) }}
            <span>Kirim</span>
          </button>
        </form>
      @else
        <div class="empty" style="margin:auto;padding:48px 24px">
          <div class="empty__icon" style="background:#FFF7ED;color:#F97316">{{ icon('chat', 28) }}</div>
          <h3>Pilih obrolan untuk mulai</h3>
          <p>Pilih salah satu percakapan di sebelah kiri untuk membaca pesan atau menyepakati titik temu.</p>
        </div>
      @endif
    </section>
  </div>
@endsection

@if ($activeConversation)
  @push('scripts')
  <script>
    (function () {
      var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      var sendUrl = @json(route('chat.messages.store', $activeConversation->id));
      var pollUrl = @json(route('chat.poll', $activeConversation->id));
      var acceptBaseUrl = @json(url('/chat/messages'));

      var msgBox = document.getElementById('fc-chat-messages');
      var chatForm = document.getElementById('fc-chat-form');
      var chatInput = document.getElementById('fc-chat-input');
      var sendBtn = document.getElementById('fc-chat-send-btn');
      var agreedPill = document.getElementById('fc-agreed-pill');

      var meetupToggleBtn = document.getElementById('fc-meetup-toggle-btn');
      var meetupPopover = document.getElementById('fc-meetup-popover');
      var meetupCloseBtn = document.getElementById('fc-meetup-close-btn');
      var meetupCancelBtn = document.getElementById('fc-meetup-cancel-btn');
      var meetupForm = document.getElementById('fc-meetup-form');
      var meetupSubmitBtn = document.getElementById('fc-meetup-submit-btn');

      if (!msgBox) return;

      var lastId = 0;
      msgBox.querySelectorAll('[data-msg-id]').forEach(function (el) {
        var id = parseInt(el.getAttribute('data-msg-id'), 10) || 0;
        if (id > lastId) lastId = id;
      });

      function scrollToBottom() {
        msgBox.scrollTop = msgBox.scrollHeight;
      }

      function escapeHtml(str) {
        return String(str || '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function updateAgreedPill(agreed) {
        if (!agreedPill || !agreed || !agreed.location) return;
        agreedPill.classList.remove('is-hidden');
        agreedPill.innerHTML = '<span class="fc-chat-agreed-strip__text">📍 Titik temu disepakati: <b>' + escapeHtml(agreed.location) + '</b> · ' + escapeHtml(agreed.time || '') + '</span>';
      }

      // Popover Jadwal Jam Aktif Penjual (Header)
      var hoursWrap = document.getElementById('fc-hours-pop-wrap');
      var hoursTrigger = document.getElementById('fc-hours-pop-trigger');
      if (hoursWrap && hoursTrigger) {
        function setHoursOpen(open) {
          hoursWrap.classList.toggle('is-open', open);
          hoursTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        hoursTrigger.addEventListener('click', function (e) {
          e.stopPropagation();
          setHoursOpen(!hoursWrap.classList.contains('is-open'));
        });
        document.addEventListener('click', function (e) {
          if (!hoursWrap.contains(e.target)) setHoursOpen(false);
        });
        document.addEventListener('keydown', function (e) {
          if (e.key === 'Escape') setHoursOpen(false);
        });
      }

      function markCardAccepted(messageId) {
        var card = msgBox.querySelector('[data-meetup-card="' + messageId + '"]');
        if (!card) return;
        card.classList.add('is-accepted');
        var statusEl = card.querySelector('[data-meetup-status="' + messageId + '"]');
        if (statusEl) {
          statusEl.classList.remove('is-pending');
          statusEl.classList.add('is-accepted');
          statusEl.textContent = '✓ Disepakati';
        }
        var footEl = card.querySelector('[data-meetup-foot="' + messageId + '"]');
        if (footEl) {
          footEl.innerHTML = '<div class="fc-meetup-accepted-banner">✓ Disepakati bersama</div>';
        }
      }

      function renderMessageNode(m) {
        var row = document.createElement('div');
        row.className = 'fc-msg-row ' + (m.is_mine ? 'is-mine' : 'is-other');
        row.setAttribute('data-msg-id', m.id);

        if (m.type === 'meetup_proposal') {
          var meta = m.metadata || {};
          var status = meta.status || 'pending';
          var isAcc = status === 'accepted';
          var landmarkHtml = meta.landmark
            ? '<div class="fc-meetup-row"><span class="fc-meetup-label">Patokan</span><span>' + escapeHtml(meta.landmark) + '</span></div>'
            : '';

          var footHtml = '';
          if (isAcc) {
            footHtml = '<div class="fc-meetup-accepted-banner">✓ Disepakati bersama</div>';
          } else if (!m.is_mine) {
            footHtml = '<button type="button" class="fc-meetup-accept-btn" data-accept-meetup="' + m.id + '">✓ Sepakati Lokasi Ini</button>';
          } else {
            footHtml = '<span class="tiny muted">Menunggu lawan bicara menyepakati lokasi ini…</span>';
          }

          row.innerHTML =
            '<div class="fc-meetup-card ' + (isAcc ? 'is-accepted' : '') + '" data-meetup-card="' + m.id + '">' +
              '<div class="fc-meetup-card__head">' +
                '<span>📍 Usulan Titik Temu</span>' +
                '<span class="fc-meetup-status ' + (isAcc ? 'is-accepted' : 'is-pending') + '" data-meetup-status="' + m.id + '">' +
                  (isAcc ? '✓ Disepakati' : 'Menunggu') +
                '</span>' +
              '</div>' +
              '<div class="fc-meetup-card__body">' +
                '<div class="fc-meetup-row"><span class="fc-meetup-label">Lokasi / Gedung</span><strong>' + escapeHtml(meta.location || '-') + '</strong></div>' +
                landmarkHtml +
                '<div class="fc-meetup-row"><span class="fc-meetup-label">Jam Ketemuan</span><strong>' + escapeHtml(meta.time || '-') + '</strong></div>' +
              '</div>' +
              '<div class="fc-meetup-card__foot" data-meetup-foot="' + m.id + '">' + footHtml + '</div>' +
              '<div class="fc-msg-time">' + escapeHtml(m.time || '') + '</div>' +
            '</div>';
        } else {
          row.innerHTML =
            '<div class="fc-msg-bubble">' +
              '<div class="fc-msg-text">' + escapeHtml(m.body) + '</div>' +
              '<div class="fc-msg-time">' + escapeHtml(m.time || '') + '</div>' +
            '</div>';
        }

        return row;
      }

      function appendMessage(m) {
        if (!m || !m.id) return;
        if (msgBox.querySelector('[data-msg-id="' + m.id + '"]')) return;

        var emptyNote = document.getElementById('fc-chat-empty-msg');
        if (emptyNote) emptyNote.remove();

        msgBox.appendChild(renderMessageNode(m));
        if (m.id > lastId) lastId = m.id;
        scrollToBottom();
      }

      // Kirim pesan teks via AJAX
      if (chatForm) {
        chatForm.addEventListener('submit', function (e) {
          e.preventDefault();
          var text = (chatInput.value || '').trim();
          if (!text) return;

          sendBtn.disabled = true;
          fetch(sendUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ type: 'text', body: text })
          })
            .then(function (r) { return r.json(); })
            .then(function (res) {
              if (res && res.ok && res.message) {
                chatInput.value = '';
                appendMessage(res.message);
              }
            })
            .catch(function () {})
            .finally(function () {
              sendBtn.disabled = false;
              chatInput.focus();
            });
        });
      }

      // Toggle Popover Ajukan Titik Temu
      function closeMeetupPopover() {
        if (meetupPopover) meetupPopover.hidden = true;
      }

      if (meetupToggleBtn && meetupPopover) {
        meetupToggleBtn.addEventListener('click', function () {
          meetupPopover.hidden = !meetupPopover.hidden;
          if (!meetupPopover.hidden) {
            var locInput = document.getElementById('meetup-location');
            if (locInput) locInput.focus();
          }
        });
      }
      if (meetupCloseBtn) meetupCloseBtn.addEventListener('click', closeMeetupPopover);
      if (meetupCancelBtn) meetupCancelBtn.addEventListener('click', closeMeetupPopover);

      // Quick-click jam aktif penjual hari ini untuk mengisi input Jam Ketemuan
      if (meetupPopover) {
        meetupPopover.addEventListener('click', function (e) {
          var chip = e.target.closest('[data-pick-slot]');
          if (!chip) return;
          var timeInput = document.getElementById('meetup-time');
          if (timeInput) {
            timeInput.value = chip.getAttribute('data-pick-slot') || '';
            timeInput.focus();
          }
        });
      }

      // Kirim Usulan Titik Temu via AJAX
      if (meetupForm) {
        meetupForm.addEventListener('submit', function (e) {
          e.preventDefault();
          var locationVal = (document.getElementById('meetup-location').value || '').trim();
          var landmarkVal = (document.getElementById('meetup-landmark').value || '').trim();
          var timeVal = (document.getElementById('meetup-time').value || '').trim();
          if (!locationVal || !timeVal) return;

          meetupSubmitBtn.disabled = true;
          fetch(sendUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
              type: 'meetup_proposal',
              location: locationVal,
              landmark: landmarkVal,
              time: timeVal
            })
          })
            .then(function (r) { return r.json(); })
            .then(function (res) {
              if (res && res.ok && res.message) {
                meetupForm.reset();
                closeMeetupPopover();
                appendMessage(res.message);
              }
            })
            .catch(function () {})
            .finally(function () {
              meetupSubmitBtn.disabled = false;
            });
        });
      }

      // Sepakati Titik Temu (Event Delegation)
      msgBox.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-accept-meetup]');
        if (!btn) return;
        var msgId = btn.getAttribute('data-accept-meetup');
        if (!msgId) return;

        btn.disabled = true;
        btn.textContent = 'Menyimpan…';

        fetch(acceptBaseUrl + '/' + encodeURIComponent(msgId) + '/accept', {
          method: 'PATCH',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          }
        })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res && res.ok) {
              markCardAccepted(msgId);
              if (res.agreed) updateAgreedPill(res.agreed);
            } else {
              btn.disabled = false;
              btn.textContent = '✓ Sepakati Lokasi Ini';
            }
          })
          .catch(function () {
            btn.disabled = false;
            btn.textContent = '✓ Sepakati Lokasi Ini';
          });
      });

      // Auto-Refresh Polling setiap 4 detik saat tab aktif
      var pollingBusy = false;
      function pollMessages() {
        if (document.hidden || pollingBusy) return;
        pollingBusy = true;

        fetch(pollUrl + '?after_id=' + encodeURIComponent(lastId), {
          headers: { 'Accept': 'application/json' }
        })
          .then(function (r) { return r.ok ? r.json() : null; })
          .then(function (res) {
            if (!res || !res.ok) return;
            if (Array.isArray(res.messages)) {
              res.messages.forEach(appendMessage);
            }
            if (res.proposal_statuses && typeof res.proposal_statuses === 'object') {
              Object.keys(res.proposal_statuses).forEach(function (id) {
                if (res.proposal_statuses[id] === 'accepted') {
                  markCardAccepted(id);
                }
              });
            }
            if (res.agreed) {
              updateAgreedPill(res.agreed);
            }
          })
          .catch(function () {})
          .finally(function () {
            pollingBusy = false;
          });
      }

      scrollToBottom();
      setInterval(pollMessages, 4000);
    })();
  </script>
  @endpush
@endif
