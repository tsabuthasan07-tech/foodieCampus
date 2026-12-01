@extends('layouts.admin')
@section('title', 'Promosi & Kuota Harian — FoodieCampus')

@section('content')
  <div class="page-head">
    <div>
      <div class="eyebrow">Pemasaran &amp; Kuota Harian</div>
      <h1 class="page-title">Promosi &amp; Kuota Harian</h1>
      <p class="page-sub">Kelola harga, kuota harian cepat-cepatan (reset 00.00 WIB), dan persetujuan promosi penjual.</p>
    </div>
    <span class="badge badge--wait">{{ $counts['pending_approval'] }} menunggu persetujuan</span>
  </div>

  @if ($errors->any())
    <div class="alert alert--red" style="margin-bottom:16px">
      {{ icon('alert', 16) }}
      <span>{{ $errors->first() }}</span>
    </div>
  @endif

  {{-- Bagian 1: Pengaturan Paket Promosi All-in-One --}}
  <div class="section-head" style="margin-top:4px">
    <div>
      <h2 class="section-title">Pengaturan Paket Promosi All-in-One</h2>
      <p class="small muted">Tanggal aktif WIB: {{ \Carbon\Carbon::parse($todayWib)->format('d M Y') }} · 1 paket mencakup Banner Utama (Carousel) Beranda Pembeli, Seksi Promosi Landing Page &amp; Prioritas Katalog</p>
    </div>
  </div>

  @if ($package)
    <form class="card card--pad mt-12" method="POST" action="{{ route('admin.promotions.packages.update', $package->id) }}">
      @csrf
      @method('PATCH')
      <div class="between wrap" style="gap:10px;align-items:center">
        <div>
          <strong style="font-size:16px;color:#0F172A">{{ $package->name }}</strong>
          <div class="tiny muted mt-4">{{ $package->description }}</div>
        </div>
        <span class="badge {{ $globalUsedToday >= $package->daily_quota ? 'badge--cancel' : 'badge--ready' }}">
          {{ $globalUsedToday }} / {{ $package->daily_quota }} slot terisi hari ini
        </span>
      </div>

      <div class="form-grid mt-16" style="gap:14px">
        <div class="field">
          <label class="label" for="quota-{{ $package->id }}">Kuota Total per Hari (Slot Produk)</label>
          <input class="input" id="quota-{{ $package->id }}" name="daily_quota" type="number" min="0" max="50" value="{{ $package->daily_quota }}" required>
        </div>
        <div class="field">
          <label class="label" for="price-{{ $package->id }}">Harga per Produk / Hari (Rp)</label>
          <input class="input" id="price-{{ $package->id }}" name="price" type="number" min="1000" max="5000000" step="500" value="{{ $package->price }}" required>
        </div>
      </div>

      <div class="between mt-16" style="padding-top:12px;border-top:1px solid #F1F5F9">
        <label class="fc-day-toggle-wrap">
          <span class="fc-lock-switch">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked($package->is_active)>
            <span class="fc-lock-switch__track"></span>
          </span>
          <span class="fc-day-toggle-label">Paket Aktif</span>
        </label>
        <button type="submit" class="fc-btn-primary btn--sm">Simpan Pengaturan</button>
      </div>
    </form>
  @endif

  {{-- Bagian 2: Persetujuan Promosi --}}
  <div class="section-head mt-24">
    <div>
      <h2 class="section-title">Persetujuan Promosi</h2>
      <p class="small muted">Promosi yang sudah lunas menunggu tinjauan sebelum tayang hingga pukul 23.59 WIB.</p>
    </div>
  </div>

  <div class="fc-promo-filter-bar mt-12">
    <a class="fc-promo-filter-pill {{ $filter === 'pending_approval' ? 'is-active' : '' }}" href="{{ route('admin.promotions', ['status' => 'pending_approval']) }}">
      <span>Menunggu Persetujuan</span>
      <span class="fc-promo-filter-pill__count">{{ $counts['pending_approval'] }}</span>
    </a>
    <a class="fc-promo-filter-pill {{ $filter === 'approved' ? 'is-active' : '' }}" href="{{ route('admin.promotions', ['status' => 'approved']) }}">
      <span>Tayang Hari Ini</span>
      <span class="fc-promo-filter-pill__count">{{ $counts['approved'] }}</span>
    </a>
    <a class="fc-promo-filter-pill {{ $filter === 'rejected' ? 'is-active' : '' }}" href="{{ route('admin.promotions', ['status' => 'rejected']) }}">
      <span>Ditolak</span>
      <span class="fc-promo-filter-pill__count">{{ $counts['rejected'] }}</span>
    </a>
    <a class="fc-promo-filter-pill {{ $filter === 'all' ? 'is-active' : '' }}" href="{{ route('admin.promotions', ['status' => 'all']) }}">
      <span>Semua</span>
      <span class="fc-promo-filter-pill__count">{{ $counts['all'] }}</span>
    </a>
  </div>

  @if ($promotions->isEmpty())
    <div class="card">
      <div class="empty">
        <div class="empty__icon" style="background:var(--green-50);color:var(--green)">{{ icon('check', 26) }}</div>
        <h3>Tidak ada pengajuan promosi</h3>
        <p>Belum ada data promosi pada filter ini.</p>
      </div>
    </div>
  @else
    <div class="fc-promo-approval-list">
      @foreach ($promotions as $pr)
        @php
          $pGallery = $pr->product?->gallery_images ?? [];
          $pThumb = $pGallery[0] ?? null;
          $productUrl = $pr->product ? route('admin.products.show', $pr->product->id) : null;
          $submittedWib = $pr->created_at?->timezone('Asia/Jakarta')->format('d M, H.i') ?? '—';
          $cleanTagline = trim((string) ($pr->tagline ?? ''));
          $statusPill = match ($pr->status) {
              'pending_approval' => ['fc-promo-status-pill--amber', 'Menunggu Persetujuan'],
              'approved' => ['fc-promo-status-pill--green', 'Tayang Hari Ini'],
              'rejected' => ['fc-promo-status-pill--red', 'Ditolak'],
              default => ['fc-promo-status-pill--gray', 'Kedaluwarsa'],
          };
        @endphp

        <article class="fc-promo-card">
          {{-- Tier 1: Header / Body --}}
          <div class="fc-promo-card__head">
            <div class="fc-promo-card__product">
              @if ($productUrl)
                <a href="{{ $productUrl }}" target="_blank" rel="noopener noreferrer" class="fc-promo-card__thumb" title="Buka halaman produk di tab baru">
                  @if ($pThumb)
                    <img src="{{ $pThumb }}" alt="{{ $pr->product?->name }}">
                  @else
                    <span class="fc-promo-card__thumb-fallback" aria-hidden="true">{{ icon('box', 20) }}</span>
                  @endif
                </a>
              @else
                <div class="fc-promo-card__thumb">
                  <span class="fc-promo-card__thumb-fallback" aria-hidden="true">{{ icon('box', 20) }}</span>
                </div>
              @endif

              <div class="fc-promo-card__info">
                @if ($productUrl)
                  <a href="{{ $productUrl }}" target="_blank" rel="noopener noreferrer" class="fc-promo-card__title" title="Buka halaman produk di tab baru">
                    <span>{{ $pr->product?->name ?? 'Produk dihapus' }}</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                  </a>
                @else
                  <div class="fc-promo-card__title">{{ $pr->product?->name ?? 'Produk dihapus' }}</div>
                @endif

                <div class="fc-promo-card__sub">
                  <strong>{{ $pr->store?->name ?? 'Toko' }}</strong>
                  <span>·</span>
                  <span>Diajukan {{ $submittedWib }} WIB</span>
                </div>

                @if ($pr->hasValidPromoPrice())
                  @php
                    $prType = $pr->resolvedDiscountType();
                    $prStrike = $pr->displayOriginalPrice();
                    $prSell = $pr->effectiveSellingPrice();
                    $prPct = $pr->discountPercentage();
                  @endphp
                  <div class="fc-inline-promo-price mt-6">
                    <span class="tiny muted" style="font-weight:600">
                      {{ $prType === 'markup_discount' ? 'Harga Dinaikkan (+'.$pr->markup_percentage.'%):' : 'Diskon Beneran:' }}
                    </span>
                    <span class="fc-price-strike">{{ rp($prStrike) }}</span>
                    <span class="tiny muted">→</span>
                    <strong class="fc-price-promo">{{ rp($prSell) }}</strong>
                    <span class="fc-discount-pill">-{{ $prPct }}%</span>
                  </div>
                @else
                  <div class="tiny muted mt-4">Mode diskon: Tanpa Diskon (harga normal {{ rp($pr->product?->price ?? 0) }})</div>
                @endif

                @if ($cleanTagline !== '')
                  <div class="fc-promo-card__tagline">
                    <strong>Tagline:</strong> “{{ $cleanTagline }}”
                  </div>
                @endif
              </div>
            </div>

            <span class="fc-promo-status-pill {{ $statusPill[0] }}">
              <span class="fc-promo-status-pill__dot" aria-hidden="true"></span>
              <span>{{ $statusPill[1] }}</span>
            </span>
          </div>

          {{-- Tier 2: Footer Bar --}}
          <div class="fc-promo-card__foot">
            <div class="fc-promo-card__meta">
              <span class="fc-promo-card__pkg">{{ $pr->package?->name ?? 'Paket Promosi All-in-One' }}</span>
              <span class="fc-promo-card__sep">·</span>
              <strong class="fc-promo-card__price">{{ rp($pr->price_paid) }}</strong>
              @if ($pr->payment_status === 'paid')
                <span class="fc-promo-card__paid">✓ Lunas</span>
              @elseif ($pr->payment_status === 'refunded')
                <span class="fc-promo-card__refund">✕ Refund</span>
              @else
                <span class="fc-promo-card__unpaid">{{ ucfirst((string) $pr->payment_status) }}</span>
              @endif
            </div>

            <div class="fc-promo-card__actions">
              @if ($pr->status === 'pending_approval')
                <button type="button"
                        class="fc-btn-danger-soft fc-promo-act-btn"
                        data-promo-reject-open
                        data-action="{{ route('admin.promotions.reject', $pr->id) }}"
                        data-label="{{ $pr->product?->name }} ({{ $pr->store?->name }} · {{ $pr->package?->name }})">
                  Tolak
                </button>
                <form method="POST" action="{{ route('admin.promotions.approve', $pr->id) }}" style="display:contents">
                  @csrf
                  @method('PATCH')
                  <button type="submit" class="fc-btn-success fc-promo-act-btn">Setujui &amp; tayangkan</button>
                </form>
              @elseif ($pr->status === 'approved')
                <span class="fc-promo-decision-meta is-approved">Tayang s/d 23.59 WIB</span>
              @elseif ($pr->status === 'rejected')
                <span class="fc-promo-decision-meta is-rejected">
                  {{ $pr->rejection_reason ? 'Alasan: '.$pr->rejection_reason : 'Pengajuan ditolak (slot dilepas)' }}
                </span>
              @endif
            </div>
          </div>
        </article>
      @endforeach
    </div>
  @endif
@endsection

@push('modals')
  <div id="fc-promo-reject-modal" class="fc-promo-reject-modal" role="dialog" aria-modal="true" aria-labelledby="fc-promo-reject-title" aria-hidden="true">
    <div class="fc-promo-reject-modal__backdrop" data-promo-reject-close></div>
    <div class="fc-promo-reject-modal__card">
      <div class="between" style="margin-bottom:10px">
        <h3 id="fc-promo-reject-title" style="margin:0;font-size:16px;font-weight:800;color:#0F172A">Tolak Pengajuan Promosi</h3>
        <button type="button" class="fc-meetup-close-btn" data-promo-reject-close aria-label="Tutup">&times;</button>
      </div>
      <p class="small muted" id="fc-promo-reject-desc" style="margin:0 0 14px;line-height:1.5"></p>
      <form id="fc-promo-reject-form" method="POST" action="">
        @csrf
        @method('PATCH')
        <div class="field">
          <label class="label" for="fc-promo-reject-reason">Alasan Penolakan (Wajib)</label>
          <textarea class="textarea" id="fc-promo-reject-reason" name="rejection_reason" rows="3" minlength="5" maxlength="255" required placeholder="Contoh: Tagline mengandung klaim berlebihan atau foto produk kurang jelas."></textarea>
          <div class="hint">Penolakan otomatis menandai refund dana dan melepas kembali 1 slot kuota harian.</div>
        </div>
        <div class="row mt-16" style="justify-content:flex-end;gap:8px">
          <button type="button" class="fc-btn-secondary btn--sm" data-promo-reject-close>Batal</button>
          <button type="submit" class="fc-btn-danger btn--sm">Tolak Promosi</button>
        </div>
      </form>
    </div>
  </div>
@endpush

@push('scripts')
<script>
  (function () {
    var modal = document.getElementById('fc-promo-reject-modal');
    var form = document.getElementById('fc-promo-reject-form');
    var desc = document.getElementById('fc-promo-reject-desc');
    var reasonInput = document.getElementById('fc-promo-reject-reason');

    if (!modal || !form) return;

    function openModal(action, label) {
      form.action = action;
      if (desc) desc.textContent = 'Menolak promosi: ' + label;
      if (reasonInput) reasonInput.value = '';
      modal.classList.add('is-open');
      modal.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
      if (reasonInput) setTimeout(function () { reasonInput.focus(); }, 80);
    }

    function closeModal() {
      modal.classList.remove('is-open');
      modal.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
    }

    document.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-promo-reject-open]');
      if (btn) {
        openModal(btn.getAttribute('data-action') || '', btn.getAttribute('data-label') || '');
        return;
      }
      if (e.target.closest('[data-promo-reject-close]')) {
        closeModal();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
    });
  })();
</script>
@endpush
