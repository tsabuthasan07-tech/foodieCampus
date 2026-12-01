@extends('layouts.seller')
@section('title', 'Promosi — FoodieCampus')

@section('content')
  @php
    $pkgActive = $package && $package->is_active;
    $dailyQuota = (int) ($package?->daily_quota ?? 5);
    $unitPrice = (int) ($package?->price ?? 25000);
    $usedPct = $dailyQuota > 0 ? min(100, (int) round(($globalUsed / $dailyQuota) * 100)) : 100;
    $isFull = ! $pkgActive || $globalRemaining <= 0;
    $sellerAtLimit = $sellerRemaining <= 0;
    $hasEligible = $eligibleProducts->isNotEmpty();
    $badgeCls = $isFull ? 'is-full' : ($globalRemaining <= 1 ? 'is-low' : 'is-ok');
    $barColor = $isFull ? '#EF4444' : ($globalRemaining <= 1 ? '#F59E0B' : '#16A34A');
  @endphp

  <div class="page-head">
    <div>
      <div class="eyebrow">Pemasaran</div>
      <h1 class="page-title">Promosi Cepat-Cepatan</h1>
      <p class="page-sub">Promosikan 1 atau 2 produk sekaligus dalam satu paket lengkap dan satu pembayaran Midtrans.</p>
    </div>
  </div>

  {{-- Bilah Status Kuota Penjual Hari Ini --}}
  <div class="fc-promo-status-bar">
    <div class="row wrap" style="gap:10px;align-items:center">
      <span class="fc-promo-quota-pill {{ $sellerAtLimit ? 'is-full' : '' }}">
        Kuota Promosi Tokomu Hari Ini: <b>{{ $sellerUsedToday }} / {{ $maxSellerPerDay }} produk</b>
      </span>
      <span class="badge badge--gray">Reset harian 00.00 WIB · Cepat-cepatan</span>
    </div>
    <span class="tiny muted">Tanggal WIB: <b>{{ \Carbon\Carbon::parse($todayWib)->format('d M Y') }}</b></span>
  </div>

  {{-- 1 Kartu Hero Terpadu: Paket Promosi All-in-One --}}
  @if ($package)
    <div class="card fc-promo-hero-card mt-16">
      <div class="fc-promo-hero-head">
        <div>
          <span class="badge badge--ready" style="margin-bottom:8px">Paket Lengkap 3-in-1</span>
          <h2 style="font-size:21px;font-weight:800;margin:0;color:#0F172A">{{ $package->name }}</h2>
          <p class="small muted mt-6" style="max-width:640px;line-height:1.55">Satu paket lengkap: produkmu tampil di Banner Utama (Carousel) Beranda Pembeli, Seksi Promosi Landing Page, dan prioritas katalog pencarian sepanjang hari (hingga 23.59 WIB).</p>
        </div>
        <span class="fc-promo-slot-badge {{ $badgeCls }}" style="font-size:12.5px;padding:6px 14px">
          @if (! $pkgActive)
            Paket Nonaktif
          @elseif ($globalRemaining <= 0)
            Kuota Hari Ini Penuh
          @else
            Sisa {{ $globalRemaining }} / {{ $dailyQuota }} slot hari ini
          @endif
        </span>
      </div>

      {{-- 3 Benefit Penempatan Otomatis --}}
      <div class="fc-promo-benefits mt-16">
        <div class="fc-promo-benefit-chip">
          <span class="fc-thumb-fallback-icon" aria-hidden="true">{{ icon('megaphone', 16) }}</span>
          <div><strong>Banner Utama (Carousel) Beranda Pembeli</strong><div class="tiny muted">Tampil menonjol di hero banner beranda dengan foto editorial</div></div>
        </div>
        <div class="fc-promo-benefit-chip">
          <span class="fc-thumb-fallback-icon" aria-hidden="true">{{ icon('home', 16) }}</span>
          <div><strong>Seksi Promosi Landing Page</strong><div class="tiny muted">Ditampilkan eksklusif di bagian Menu pilihan hari ini halaman depan</div></div>
        </div>
        <div class="fc-promo-benefit-chip">
          <span class="fc-thumb-fallback-icon" aria-hidden="true">{{ icon('search', 16) }}</span>
          <div><strong>Prioritas Katalog &amp; Lencana Promosi</strong><div class="tiny muted">Diprioritaskan di katalog pencarian dengan lencana khusus</div></div>
        </div>
      </div>

      <div class="fc-promo-hero-foot mt-20">
        <div style="flex:1;min-width:220px">
          <div class="fc-promo-pkg-price">
            {{ rp($unitPrice) }} <small>/ produk / hari</small>
          </div>
          <div class="tiny muted mt-4">Bisa pilih 1 atau 2 produk sekaligus dalam 1 checkout Midtrans (tayang hingga 23.59 WIB).</div>
          <div class="fc-po-quota-track mt-10" style="max-width:340px">
            <div class="fc-po-quota-bar" style="width:{{ $usedPct }}%;background:{{ $barColor }}"></div>
          </div>
          <div class="tiny muted mt-4">{{ $globalUsed }} dari {{ $dailyQuota }} slot harian terisi</div>
        </div>

        <div class="fc-promo-hero-cta">
          @if (! $pkgActive)
            <button type="button" class="btn btn--ghost btn--lg" disabled>Paket Sedang Nonaktif</button>
          @elseif ($globalRemaining <= 0)
            <button type="button" class="btn btn--ghost btn--lg" disabled>Kuota Hari Ini Penuh</button>
          @elseif ($sellerAtLimit)
            <button type="button" class="btn btn--ghost btn--lg" disabled>Batas 2 Produk Tercapai</button>
          @elseif (! $hasEligible)
            <button type="button" class="btn btn--ghost btn--lg" disabled>Belum Ada Produk Aktif Tersedia</button>
          @else
            <button type="button" class="btn btn--lg" id="fc-open-allinone-modal" style="padding:12px 26px;border-radius:9999px">
              {{ icon('megaphone', 17) }} Ajukan Promosi
            </button>
          @endif
        </div>
      </div>
    </div>
  @endif

  {{-- Promo Aktif & Riwayat Pengajuan --}}
  <div class="card mt-20">
    <div class="card-head">
      <h3>Promo Aktif &amp; Riwayat Pengajuan</h3>
      <span class="small muted">{{ $myPromotions->count() }} riwayat</span>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Produk</th>
            <th>Paket</th>
            <th>Tanggal</th>
            <th class="num">Biaya</th>
            <th>Status</th>
            <th style="text-align:right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($myPromotions as $pr)
            @php
              $pGallery = $pr->product?->gallery_images ?? [];
              $pThumb = $pGallery[0] ?? null;
              $statusBadge = match ($pr->status) {
                  'pending_payment' => ['badge--wait', 'Menunggu Pembayaran'],
                  'pending_approval' => ['badge--ready', 'Menunggu Persetujuan Admin'],
                  'approved' => ['badge--done', 'Tayang Hari Ini'],
                  'rejected' => ['badge--cancel', 'Ditolak'],
                  default => ['badge--gray', 'Kedaluwarsa / Selesai'],
              };
            @endphp
            <tr>
              <td>
                <div class="row" style="gap:10px;align-items:center">
                  @if ($pThumb)
                    <img src="{{ $pThumb }}" alt="{{ $pr->product?->name }}" class="fc-mod-hist-thumb">
                  @else
                    <div class="thumb g1 fc-mod-hist-thumb"><span class="fc-thumb-fallback-icon" aria-hidden="true">{{ icon('box', 16) }}</span></div>
                  @endif
                  <div>
                    <div class="cell-main">{{ $pr->product?->name ?? 'Produk dihapus' }}</div>
                    @if ($pr->hasValidPromoPrice())
                      @php
                        $prType = $pr->resolvedDiscountType();
                        $prStrike = $pr->displayOriginalPrice();
                        $prSell = $pr->effectiveSellingPrice();
                        $prPct = $pr->discountPercentage();
                      @endphp
                      <div class="fc-inline-promo-price mt-4">
                        <span class="fc-price-strike">{{ rp($prStrike) }}</span>
                        <strong class="fc-price-promo">{{ rp($prSell) }}</strong>
                        <span class="fc-discount-pill">-{{ $prPct }}%</span>
                        <span class="tiny muted">{{ $prType === 'markup_discount' ? '(Harga Coret +'.$pr->markup_percentage.'%)' : '(Harga Promo)' }}</span>
                      </div>
                    @endif
                    @if ($pr->tagline)
                      <div class="tiny muted">“{{ $pr->tagline }}”</div>
                    @endif
                    @if ($pr->status === 'rejected' && $pr->rejection_reason)
                      <div class="tiny" style="color:#DC2626;margin-top:2px">Alasan: {{ $pr->rejection_reason }} (Dana dikembalikan)</div>
                    @endif
                  </div>
                </div>
              </td>
              <td><span class="badge badge--ready">{{ $pr->package?->name ?? 'All-in-One' }}</span></td>
              <td class="cell-sub">{{ $pr->promo_date?->format('d M Y') ?? '—' }}</td>
              <td class="num cell-main">{{ rp($pr->price_paid) }}</td>
              <td><span class="badge {{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span></td>
              <td style="text-align:right">
                @if ($pr->status === 'pending_payment')
                  <div class="row" style="justify-content:flex-end;gap:6px;flex-wrap:wrap">
                    @if ($pr->snap_token)
                      <button type="button"
                              class="fc-btn-primary btn--sm"
                              data-pay-snap="{{ $pr->snap_token }}"
                              data-confirm-url="{{ route('seller.promo.verify-payment', $pr->id) }}">
                        Bayar Sekarang
                      </button>
                    @endif
                    <button type="button"
                            class="fc-btn-primary-soft btn--sm"
                            data-check-promo-status
                            data-verify-url="{{ route('seller.promo.verify-payment', $pr->id) }}">
                      Cek Status Pembayaran
                    </button>
                    <form method="POST" action="{{ route('seller.promotions.cancel', $pr->id) }}" style="display:inline">
                      @csrf
                      <button type="submit" class="fc-btn-danger-soft btn--sm">Batalkan</button>
                    </form>
                  </div>
                @else
                  <span class="tiny muted">—</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="center muted" style="padding:28px 16px">Belum ada pengajuan promosi.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection

@push('modals')
  <div id="fc-promo-modal" class="fc-reject-modal-backdrop" hidden>
    <div class="fc-promo-modal-card" role="dialog" aria-modal="true" aria-labelledby="fc-promo-modal-title">
      <div class="between" style="margin-bottom:10px">
        <div>
          <div class="eyebrow" style="margin-bottom:2px">Paket Promosi All-in-One</div>
          <h3 id="fc-promo-modal-title" style="margin:0;font-size:17px;font-weight:800;color:#0F172A">
            Pilih {{ $maxSelectable >= 2 ? '1 atau 2' : '1' }} Produk untuk Dipromosikan
          </h3>
        </div>
        <button type="button" class="fc-meetup-close-btn" id="fc-promo-modal-close" aria-label="Tutup">&times;</button>
      </div>

      <div class="between" style="margin-bottom:10px">
        <span class="tiny muted">Harga satuan: <b>{{ rp($unitPrice) }} / produk / hari</b></span>
        <span class="badge badge--ready" id="fc-selected-count">0 / {{ $maxSelectable }} dipilih</span>
      </div>

      @php
        $minProductPrice = (int) config('foodiecampus.min_product_price', 5000);
        $commRate = \App\Models\Order::sellerCommissionRate();
      @endphp

      <form id="fc-promo-book-form" class="stack" style="gap:14px" data-min-price="{{ $minProductPrice }}" data-rate="{{ $commRate }}">
        <div class="fc-promo-pick-list" id="fc-promo-pick-list">
          @foreach ($eligibleProducts as $ep)
            @php
              $epThumb = ($ep->gallery_images)[0] ?? null;
              $epPrice = (int) $ep->price;
              $canRealDiscount = $epPrice > $minProductPrice;
            @endphp
            <div class="fc-promo-pick-wrap" data-pick-wrap data-product-id="{{ $ep->id }}" data-price="{{ $epPrice }}" data-name="{{ $ep->name }}">
              <label class="fc-promo-pick-item" data-pick-card>
                <input type="checkbox" name="product_ids[]" value="{{ $ep->id }}" data-pick-cb data-price="{{ $epPrice }}" data-name="{{ $ep->name }}">
                <span class="fc-promo-pick-check" aria-hidden="true">✓</span>
                @if ($epThumb)
                  <img src="{{ $epThumb }}" alt="{{ $ep->name }}" class="fc-promo-pick-thumb">
                @else
                  <div class="thumb g1 fc-promo-pick-thumb"><span class="fc-thumb-fallback-icon" aria-hidden="true">{{ icon('box', 16) }}</span></div>
                @endif
                <div style="min-width:0;flex:1">
                  <div class="small strong" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $ep->name }}</div>
                  <div class="tiny muted">{{ rp($epPrice) }} · {{ $ep->is_preorder ? 'Pre-Order' : 'Ready Stock' }}</div>
                </div>
              </label>

              {{-- Panel Pengaturan Diskon Independen Per Produk --}}
              <div class="fc-promo-item-cfg" data-discount-panel hidden>
                <div class="tiny strong" style="color:#0F172A;margin-bottom:6px">Atur Promo — {{ $ep->name }}</div>
                <div class="fc-promo-mode-pills" role="radiogroup" aria-label="Mode promo {{ $ep->name }}">
                  <label class="fc-promo-mode-pill is-active">
                    <input type="radio" name="discount_mode_{{ $ep->id }}" value="none" checked data-mode-radio>
                    <span>Harga Normal</span>
                  </label>
                  <label class="fc-promo-mode-pill">
                    <input type="radio" name="discount_mode_{{ $ep->id }}" value="real_discount" data-mode-radio>
                    <span>Harga Promo</span>
                  </label>
                  <label class="fc-promo-mode-pill">
                    <input type="radio" name="discount_mode_{{ $ep->id }}" value="markup_discount" data-mode-radio>
                    <span>Harga Coret</span>
                  </label>
                </div>

                <div class="mt-8" data-real-box hidden>
                  @if ($canRealDiscount)
                    <label class="tiny muted" for="promo-real-{{ $ep->id }}" style="display:block;margin-bottom:4px">Harga Promo (Rp) · min. {{ rp($minProductPrice) }} &amp; &lt; {{ rp($epPrice) }}</label>
                    <input class="input fc-bank-input" id="promo-real-{{ $ep->id }}" type="number" min="{{ $minProductPrice }}" max="{{ $epPrice - 1 }}" placeholder="Contoh: {{ max($minProductPrice, $epPrice - 2000) }}" data-real-input>
                  @else
                    <div class="fc-promo-cfg-warn">
                      Produk dengan harga normal {{ rp($epPrice) }} (≤ {{ rp($minProductPrice) }}) tidak memenuhi syarat Harga Promo. Gunakan Harga Normal atau Harga Coret.
                    </div>
                  @endif
                </div>

                <div class="mt-8" data-markup-box hidden>
                  <label class="tiny muted" for="promo-markup-{{ $ep->id }}" style="display:block;margin-bottom:4px">Persentase Kenaikan (%) · minimal 1% (bebas)</label>
                  <input class="input fc-bank-input" id="promo-markup-{{ $ep->id }}" type="number" min="1" placeholder="Contoh: 25" data-markup-input>
                  <div class="hint mt-4">Harga jual tetap normal, sistem menampilkan harga pembanding yang dicoret</div>
                </div>

                <div class="fc-price-sim-card mt-8" data-item-preview></div>

                <div class="mt-10">
                  <div class="between" style="margin-bottom:4px">
                    <label class="tiny muted" for="promo-tagline-{{ $ep->id }}">Tagline Promosi (Opsional)</label>
                    <span class="tiny muted" data-tagline-count style="font-variant-numeric:tabular-nums">0/80</span>
                  </div>
                  <input class="input fc-bank-input" id="promo-tagline-{{ $ep->id }}" type="text" maxlength="80" placeholder="Contoh: Hangat baru matang, stok terbatas!" data-tagline-input>
                </div>
              </div>
            </div>
          @endforeach
        </div>

        <div class="fc-promo-total-bar">
          <div>
            <div class="tiny muted">Total Pembayaran Midtrans</div>
            <strong id="fc-promo-total-display" style="font-size:18px;color:#0F172A">Rp0</strong>
          </div>
          <span class="tiny muted" id="fc-promo-total-note">Pilih minimal 1 produk</span>
        </div>

        <div class="alert alert--info" style="font-size:12px;line-height:1.5">
          {{ icon('clock', 15) }}
          <span>Slot dikunci <b>15 menit</b> untuk pembayaran via Midtrans. Setelah lunas, promosi ditinjau Admin terlebih dahulu sebelum tayang di <b>Banner Utama (Carousel) Beranda Pembeli, Seksi Promosi Landing Page &amp; Prioritas Katalog</b> hingga pukul <b>23.59 WIB</b>.</span>
        </div>

        <div class="row" style="justify-content:flex-end;gap:8px">
          <button type="button" class="fc-btn-secondary btn--sm" id="fc-promo-modal-cancel">Batal</button>
          <button type="submit" class="fc-btn-primary btn--sm" id="fc-promo-submit-btn" disabled>Bayar &amp; Kunci Slot</button>
        </div>
      </form>
    </div>
  </div>
  <div id="fc-promo-toast" class="fc-floating-toast" role="status" aria-live="polite"></div>
@endpush

@push('scripts')
  <script src="{{ config('midtrans.snap_js_url', 'https://app.sandbox.midtrans.com/snap/snap.js') }}"
          data-client-key="{{ config('midtrans.client_key') }}"></script>
  <script>
    (function () {
      var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      var storeUrl = @json(route('seller.promotions.store'));
      var unitPrice = {{ (int) $unitPrice }};
      var maxSelectable = {{ (int) $maxSelectable }};

      var openBtn = document.getElementById('fc-open-allinone-modal');
      var modal = document.getElementById('fc-promo-modal');
      var closeBtn = document.getElementById('fc-promo-modal-close');
      var cancelBtn = document.getElementById('fc-promo-modal-cancel');
      var form = document.getElementById('fc-promo-book-form');
      var pickList = document.getElementById('fc-promo-pick-list');
      var selectedCountEl = document.getElementById('fc-selected-count');
      var totalDisplay = document.getElementById('fc-promo-total-display');
      var totalNote = document.getElementById('fc-promo-total-note');
      var submitBtn = document.getElementById('fc-promo-submit-btn');
      var toastEl = document.getElementById('fc-promo-toast');
      var minPromoPrice = parseInt(form?.getAttribute('data-min-price') || '5000', 10) || 5000;
      var commRate = parseFloat(form?.getAttribute('data-rate') || '0.05') || 0.05;
      var allDiscountsValid = true;

      var toastTimer = null;
      function showToast(msg, ok) {
        if (!toastEl) return;
        if (toastTimer) clearTimeout(toastTimer);
        toastEl.classList.remove('is-show', 'is-error');
        void toastEl.offsetWidth;
        toastEl.textContent = (ok ? '✓ ' : '⚠ ') + msg;
        if (!ok) toastEl.classList.add('is-error');
        toastEl.classList.add('is-show');
        toastTimer = setTimeout(function () { toastEl.classList.remove('is-show'); }, 3500);
      }

      function formatRp(n) {
        return 'Rp' + Number(n || 0).toLocaleString('id-ID');
      }

      function getCheckedIds() {
        if (!pickList) return [];
        var ids = [];
        pickList.querySelectorAll('[data-pick-cb]:checked').forEach(function (cb) {
          ids.push(parseInt(cb.value, 10));
        });
        return ids;
      }

      function syncWrapDiscountUI(wrap) {
        var basePrice = parseInt(wrap.getAttribute('data-price') || '0', 10) || 0;
        var cb = wrap.querySelector('[data-pick-cb]');
        var panel = wrap.querySelector('[data-discount-panel]');
        if (!cb || !panel) return { valid: true, payload: null };

        panel.hidden = !cb.checked;
        if (!cb.checked) {
          return { valid: true, payload: null };
        }

        var checkedRadio = wrap.querySelector('[data-mode-radio]:checked');
        var mode = checkedRadio ? checkedRadio.value : 'none';

        wrap.querySelectorAll('.fc-promo-mode-pill').forEach(function (pill) {
          var r = pill.querySelector('[data-mode-radio]');
          pill.classList.toggle('is-active', Boolean(r && r.checked));
        });

        var realBox = wrap.querySelector('[data-real-box]');
        var markupBox = wrap.querySelector('[data-markup-box]');
        var realInput = wrap.querySelector('[data-real-input]');
        var markupInput = wrap.querySelector('[data-markup-input]');
        var taglineItemInput = wrap.querySelector('[data-tagline-input]');
        var taglineCountEl = wrap.querySelector('[data-tagline-count]');
        var previewEl = wrap.querySelector('[data-item-preview]');

        if (taglineCountEl && taglineItemInput) {
          taglineCountEl.textContent = taglineItemInput.value.length + '/80';
        }

        if (realBox) realBox.hidden = mode !== 'real_discount';
        if (markupBox) markupBox.hidden = mode !== 'markup_discount';

        var valid = true;
        var payload = {
          discount_type: mode,
          promo_price: null,
          markup_percentage: null,
          tagline: taglineItemInput ? taglineItemInput.value.trim() : ''
        };

        if (mode === 'none') {
          var commNone = Math.round(basePrice * commRate);
          var netNone = Math.max(0, basePrice - commNone);
          if (previewEl) {
            previewEl.innerHTML =
              '<div style="font-size:12px;color:#334155;line-height:1.5">Harga jual aktif: <strong>' + formatRp(basePrice) + '</strong> (harga normal)</div>' +
              '<div style="font-size:12px;color:#475569;margin-top:2px">Komisi 5%: <strong style="color:#DC2626">−' + formatRp(commNone) + '</strong> · Estimasi diterima bersih: <strong style="color:#047857">' + formatRp(netNone) + '</strong></div>';
          }
          return { valid: true, payload: payload };
        }

        if (mode === 'real_discount') {
          if (basePrice <= minPromoPrice || !realInput) {
            valid = false;
            if (previewEl) {
              previewEl.innerHTML = '<div class="fc-promo-cfg-warn">Produk dengan harga ≤ ' + formatRp(minPromoPrice) + ' tidak memenuhi syarat Harga Promo.</div>';
            }
            return { valid: false, payload: payload };
          }
          var rawReal = String(realInput.value || '').trim();
          var promoVal = rawReal !== '' ? parseInt(rawReal, 10) : NaN;
          if (isNaN(promoVal) || promoVal < minPromoPrice || promoVal >= basePrice) {
            valid = false;
            if (previewEl) {
              previewEl.innerHTML = '<div class="fc-promo-cfg-warn">Masukkan Harga Promo minimal ' + formatRp(minPromoPrice) + ' dan lebih murah dari ' + formatRp(basePrice) + '.</div>';
            }
            return { valid: false, payload: payload };
          }
          payload.promo_price = promoVal;
          var pctReal = Math.max(1, Math.min(99, Math.round(((basePrice - promoVal) / basePrice) * 100)));
          var commReal = Math.round(promoVal * commRate);
          var netReal = Math.max(0, promoVal - commReal);
          if (previewEl) {
            previewEl.innerHTML =
              '<div class="fc-inline-promo-price" style="margin-bottom:4px">' +
                '<span class="fc-price-strike">' + formatRp(basePrice) + '</span>' +
                '<strong class="fc-price-promo">' + formatRp(promoVal) + '</strong>' +
                '<span class="fc-discount-pill">-' + pctReal + '%</span>' +
              '</div>' +
              '<div style="font-size:12px;color:#475569">Komisi 5%: <strong style="color:#DC2626">−' + formatRp(commReal) + '</strong> · Estimasi diterima bersih: <strong style="color:#047857">' + formatRp(netReal) + '</strong></div>';
          }
          return { valid: true, payload: payload };
        }

        if (mode === 'markup_discount') {
          var rawPct = markupInput ? String(markupInput.value || '').trim() : '';
          var pctVal = rawPct !== '' ? parseInt(rawPct, 10) : NaN;
          if (isNaN(pctVal) || pctVal < 1) {
            valid = false;
            if (previewEl) {
              previewEl.innerHTML = '<div class="fc-promo-cfg-warn">Masukkan Persentase Kenaikan minimal 1%.</div>';
            }
            return { valid: false, payload: payload };
          }
          payload.markup_percentage = pctVal;
          var strikeVal = Math.round(basePrice * (1 + (pctVal / 100)));
          var pctBadge = Math.max(1, Math.min(99, Math.round(((strikeVal - basePrice) / strikeVal) * 100)));
          var commMarkup = Math.round(basePrice * commRate);
          var netMarkup = Math.max(0, basePrice - commMarkup);
          if (previewEl) {
            previewEl.innerHTML =
              '<div class="fc-inline-promo-price" style="margin-bottom:4px">' +
                '<span class="fc-price-strike">' + formatRp(strikeVal) + '</span>' +
                '<strong class="fc-price-promo">' + formatRp(basePrice) + '</strong>' +
                '<span class="fc-discount-pill">-' + pctBadge + '%</span>' +
              '</div>' +
              '<div style="font-size:12px;color:#475569">Harga jual aktif tetap ' + formatRp(basePrice) + ' · Komisi 5%: <strong style="color:#DC2626">−' + formatRp(commMarkup) + '</strong> · Estimasi diterima bersih: <strong style="color:#047857">' + formatRp(netMarkup) + '</strong></div>';
          }
          return { valid: true, payload: payload };
        }

        return { valid: valid, payload: payload };
      }

      function collectDiscountsPayload() {
        var discounts = {};
        var valid = true;
        if (!pickList) return { valid: true, discounts: discounts };
        pickList.querySelectorAll('[data-pick-wrap]').forEach(function (wrap) {
          var pid = wrap.getAttribute('data-product-id');
          var res = syncWrapDiscountUI(wrap);
          if (!res.valid) valid = false;
          if (res.payload && pid) {
            discounts[pid] = res.payload;
          }
        });
        return { valid: valid, discounts: discounts };
      }

      function syncSelectionUI() {
        if (!pickList) return;
        var ids = getCheckedIds();
        var count = ids.length;
        var atCap = count >= maxSelectable;

        pickList.querySelectorAll('[data-pick-card]').forEach(function (card) {
          var cb = card.querySelector('[data-pick-cb]');
          if (!cb) return;
          card.classList.toggle('is-selected', cb.checked);
          var shouldDisable = atCap && !cb.checked;
          cb.disabled = shouldDisable;
          card.classList.toggle('is-disabled', shouldDisable);
        });

        if (selectedCountEl) selectedCountEl.textContent = count + ' / ' + maxSelectable + ' dipilih';
        if (totalDisplay) totalDisplay.textContent = formatRp(count * unitPrice);
        if (totalNote) {
          totalNote.textContent = count > 0
            ? (count + ' produk × ' + formatRp(unitPrice))
            : 'Pilih minimal 1 produk';
        }
        var res = collectDiscountsPayload();
        allDiscountsValid = res.valid;
        if (submitBtn) submitBtn.disabled = count === 0 || !allDiscountsValid;
      }

      function verifyPromoPayment(verifyUrl, opts) {
        opts = opts || {};
        if (!opts.silent) {
          showToast('Memverifikasi pembayaran dengan Midtrans...', true);
        }
        return fetch(verifyUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken
          },
          body: JSON.stringify({})
        })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res && res.paid && res.redirect_url) {
              showToast('Pembayaran promosi terverifikasi! Mengalihkan...', true);
              window.location.replace(res.redirect_url);
              return res;
            }
            if (!opts.silent) {
              showToast((res && res.message) || 'Pembayaran masih menunggu penyelesaian di Midtrans.', false);
            }
            return res;
          })
          .catch(function () {
            if (!opts.silent) {
              showToast('Gagal memeriksa status pembayaran. Coba lagi sebentar.', false);
            }
          });
      }

      function launchSnap(snapToken, verifyUrl) {
        if (!snapToken || typeof window.snap === 'undefined') {
          showToast('Popup Midtrans Snap tidak tersedia. Halaman akan dimuat ulang.', false);
          setTimeout(function () { window.location.reload(); }, 1200);
          return;
        }
        window.snap.pay(snapToken, {
          onSuccess: function () {
            verifyPromoPayment(verifyUrl, { silent: false });
          },
          onPending: function () {
            verifyPromoPayment(verifyUrl, { silent: true });
          },
          onError: function () {
            showToast('Pembayaran gagal diproses oleh Midtrans. Silakan coba kembali.', false);
          },
          onClose: function () {
            verifyPromoPayment(verifyUrl, { silent: true });
          }
        });
      }

      document.addEventListener('click', function (e) {
        var checkBtn = e.target.closest('[data-check-promo-status]');
        if (!checkBtn) return;
        var verifyUrl = checkBtn.getAttribute('data-verify-url');
        if (!verifyUrl) return;
        var origText = checkBtn.textContent;
        checkBtn.disabled = true;
        checkBtn.innerHTML = '<span class="fc-spinner fc-spinner--sm" aria-hidden="true"></span> Memeriksa...';
        verifyPromoPayment(verifyUrl, { silent: false }).finally(function () {
          checkBtn.disabled = false;
          checkBtn.textContent = origText;
        });
      });

      function openModal() {
        if (!modal) return;
        if (pickList) {
          pickList.querySelectorAll('[data-pick-cb]').forEach(function (cb) {
            cb.checked = false;
            cb.disabled = false;
          });
          pickList.querySelectorAll('[data-mode-radio][value="none"]').forEach(function (r) { r.checked = true; });
          pickList.querySelectorAll('[data-real-input], [data-markup-input], [data-tagline-input]').forEach(function (inp) { inp.value = ''; });
          pickList.querySelectorAll('[data-tagline-count]').forEach(function (el) { el.textContent = '0/80'; });
        }
        syncSelectionUI();
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
      }

      function closeModal() {
        if (!modal) return;
        modal.hidden = true;
        document.body.style.overflow = '';
      }

      if (openBtn) openBtn.addEventListener('click', openModal);
      if (closeBtn) closeBtn.addEventListener('click', closeModal);
      if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
      if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal && !modal.hidden) closeModal(); });

      if (pickList) {
        pickList.addEventListener('change', syncSelectionUI);
        pickList.addEventListener('input', syncSelectionUI);
      }

      document.addEventListener('click', function (e) {
        var payBtn = e.target.closest('[data-pay-snap]');
        if (payBtn) {
          launchSnap(payBtn.getAttribute('data-pay-snap'), payBtn.getAttribute('data-confirm-url'));
        }
      });

      if (form) {
        form.addEventListener('submit', function (e) {
          e.preventDefault();
          var ids = getCheckedIds();
          if (!ids.length) {
            showToast('Pilih minimal 1 produk terlebih dahulu.', false);
            return;
          }

          var collected = collectDiscountsPayload();
          if (!collected.valid) {
            showToast('Periksa kembali pengaturan diskon pada produk yang dipilih.', false);
            return;
          }

          var origLabel = submitBtn.textContent;
          submitBtn.disabled = true;
          submitBtn.textContent = 'Mengunci Slot…';

          fetch(storeUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
              product_ids: ids,
              discounts: collected.discounts
            })
          })
            .then(function (r) {
              return r.json().then(function (json) { return { status: r.status, body: json }; });
            })
            .then(function (res) {
              if (res.status >= 200 && res.status < 300 && res.body && res.body.ok) {
                closeModal();
                launchSnap(res.body.snap_token, res.body.confirm_url);
              } else {
                showToast((res.body && res.body.message) || 'Gagal mengajukan promosi.', false);
              }
            })
            .catch(function () {
              showToast('Terjadi kendala jaringan. Silakan coba lagi.', false);
            })
            .finally(function () {
              submitBtn.disabled = false;
              submitBtn.textContent = origLabel;
            });
        });
      }
    })();
  </script>
@endpush
