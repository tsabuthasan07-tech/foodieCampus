@extends('layouts.seller')
@section('title', 'Atur Pre-order — FoodieCampus')

@section('content')
  <a class="back-btn" href="{{ route('seller.products') }}">{{ icon('arrowLeft', 16) }} Kembali ke produk</a>
  <div class="page-head">
    <div>
      <div class="eyebrow">Pre-order</div>
      <h1 class="page-title">{{ $singleMode ? 'Atur PO Produk' : 'Produk Pre-Order Aktif' }}</h1>
      <p class="page-sub">
        {{ $singleMode ? 'Atur status Pre-Order dan kuota porsi untuk produk ini. Titik temu disepakati langsung lewat Obrolan.' : 'Klik salah satu produk di bawah untuk membuka dan mengelola pengaturan Pre-Order.' }}
      </p>
    </div>
    @if (! $singleMode)
      <span class="badge badge--green">{{ count($poProducts) }} PO aktif</span>
    @endif
  </div>

  @if (! count($poProducts))
    <div class="card">
      <div class="empty">
        <div class="empty__icon" style="background:#FFF7ED;color:#F97316">{{ icon('clock', 26) }}</div>
        <h3>Belum ada produk Pre-Order yang aktif</h3>
        <p>Semua produkmu saat ini berstatus Ready Stock. Pilih produk dari daftar untuk mengaktifkan Pre-Order.</p>
        <a class="btn btn--sm mt-8" href="{{ route('seller.products') }}">Pilih Produk untuk Buka PO</a>
      </div>
    </div>
  @else
    <div class="po-acc-list" id="po-acc-list">
      @foreach ($poProducts as $p)
        @php
          $isPo = (bool) ($p['is_preorder'] ?? false);
          $orderedQty = (int) ($p['ordered_qty'] ?? 0);
          $totalQuota = (int) ($p['totalQuota'] ?? 0);
          $remaining = max(0, $totalQuota - $orderedQty);
          $pct = $totalQuota > 0 ? round(($remaining / $totalQuota) * 100) : 0;
          $barColor = $remaining <= 0 ? '#EF4444' : ($pct <= 30 ? '#F59E0B' : '#15803D');
        @endphp

        <div class="po-acc-card {{ $singleMode ? 'is-open' : '' }}" data-po-card data-ordered="{{ $orderedQty }}">
          {{-- Header Accordion --}}
          <div class="po-acc-head" data-po-toggle>
            <div class="row" style="gap:12px;min-width:0;flex:1">
              @if (! empty($p['image_url']))
                <img class="po-acc-thumb" src="{{ $p['image_url'] }}" alt="{{ $p['name'] }}">
              @else
                <div class="thumb {{ $p['grad'] }} thumb--sm" style="width:48px;height:48px;min-width:48px;border-radius:12px;flex-shrink:0"><span>{{ $p['emoji'] }}</span></div>
              @endif
              <div style="min-width:0;flex:1">
                <div class="strong" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $p['name'] }}</div>
                <div class="tiny muted">{{ $p['cat'] }} · {{ rp($p['price']) }}</div>
                <div class="row wrap mt-4" style="gap:8px">
                  @if ($isPo)
                    <span class="badge badge--green">PO Aktif</span>
                  @else
                    <span class="badge badge--gray">Ready Stock</span>
                  @endif
                  <span class="tiny muted" data-po-head-summary><b>{{ $remaining }} / {{ $totalQuota }}</b> porsi tersisa ({{ $orderedQty }} dipesan)</span>
                </div>
              </div>
            </div>
            <span class="po-acc-chevron fc-dropdown-circle" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </span>
          </div>

          {{-- Isi Accordion Smooth 2 Lapis --}}
          <div class="po-accordion-body">
            <div class="po-accordion-inner">
              <div class="po-accordion-content">
                <form method="POST" action="{{ route('seller.preorder.update', $p['id']) }}">
                  @csrf
                  @method('PUT')
                  <div class="split">
                    <div class="stack">
                      <div class="card card--pad">
                        <h3 style="font-size:15px;font-weight:800">Periode &amp; Kuota Pre-order</h3>
                        <div class="form-grid mt-16">
                          <div class="field"><label class="label">Waktu buka</label><input class="input" type="datetime-local" name="open" value="2026-11-03T08:00"></div>
                          <div class="field"><label class="label">Tenggat PO</label><input class="input" type="datetime-local" name="close" value="2026-11-03T20:00"></div>
                        </div>
                        <div class="field mt-16">
                          <label class="label">Kuota porsi</label>
                          <input class="input" type="number" name="quota" min="0" max="1000" value="{{ old('quota', $totalQuota) }}" placeholder="20" data-po-quota-input>
                          <div class="hint" data-po-quota-hint>Sisa kuota saat ini: {{ $remaining }} dari {{ $totalQuota }} porsi ({{ $orderedQty }} sudah dipesan).</div>
                        </div>

                        <hr class="divider">

                        {{-- Pesan Saat Porsi Hampir Habis --}}
                        <h4 style="font-size:14px;font-weight:800;margin:0 0 10px">Pesan Saat Porsi Hampir Habis</h4>
                        <div class="form-grid">
                          <div class="field">
                            <label class="label">Muncul jika sisa porsi ≤</label>
                            <input class="input" type="number" name="po_low_stock_threshold" min="1" max="1000" value="{{ old('po_low_stock_threshold', $p['po_low_stock_threshold'] ?? 5) }}" data-po-threshold-input>
                          </div>
                          <div class="field">
                            <label class="label">Teks pesan untuk pembeli</label>
                            <input class="input" type="text" name="po_low_stock_message" maxlength="160" value="{{ old('po_low_stock_message', $p['po_low_stock_message'] ?? '') }}" placeholder="Contoh: Buruan order! Porsi tinggal sedikit lagi sebelum PO ditutup." data-po-msg-input>
                          </div>
                        </div>
                        <div class="po-low-alert mt-12" data-po-msg-preview style="display:{{ ! empty($p['po_low_stock_message']) ? 'flex' : 'none' }}">
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#F97316" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:1px"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>
                          <span data-po-msg-preview-text>{{ $p['po_low_stock_message'] ?? '' }} (Tersisa {{ $remaining }} porsi)</span>
                        </div>
                      </div>

                      <div class="alert alert--info">
                        {{ icon('chat', 16) }}
                        <span>Titik temu &amp; jam serah terima kini disepakati langsung dengan pembeli melalui menu <a class="link" href="{{ route('seller.chat.index') }}"><b>Obrolan</b></a> setelah pesanan masuk.</span>
                      </div>
                    </div>

                    <div class="stack">
                      <div class="card card--pad">
                        <h3 style="font-size:15px;font-weight:800">Pengaturan</h3>
                        <div class="between mt-16">
                          <div><div class="small strong">Aktifkan pre-order</div><div class="tiny muted">Matikan jika produk tersedia sebagai Ready Stock</div></div>
                          <label class="switch">
                            <input type="hidden" name="is_preorder" value="0">
                            <input type="checkbox" name="is_preorder" value="1" @checked(old('is_preorder', $isPo))>
                            <span></span>
                          </label>
                        </div>
                        <hr class="divider">
                        <div class="between"><div><div class="small strong">Batas 1 pembeli</div><div class="tiny muted">Maks. 2 porsi per pesanan</div></div><label class="switch"><input type="checkbox"><span></span></label></div>
                        <hr class="divider">
                        <div class="field">
                          <label class="label">Estimasi porsi tersisa</label>
                          <div class="progress mt-8">
                            <div class="po-progress-bar" data-po-bar style="width:{{ $pct }}%;background:{{ $barColor }}"></div>
                          </div>
                          <div class="tiny muted mt-8" data-po-avail-text>{{ $remaining }} dari {{ $totalQuota }} porsi tersedia ({{ $pct }}%).</div>
                        </div>
                      </div>

                      <div class="card card--pad">
                        <button class="fc-btn-primary btn--block btn--lg" type="submit">{{ icon('check', 17) }} Simpan pengaturan PO</button>
                        @if ($isPo)
                          <button class="fc-btn-danger-soft btn--block mt-8" type="submit" name="close_now" value="1">Tutup pre-order sekarang</button>
                        @endif
                      </div>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @endif
@endsection

@push('scripts')
<script>
  (function () {
    var list = document.getElementById('po-acc-list');
    if (!list) return;

    // Accordion buka satu per satu secara halus
    list.querySelectorAll('[data-po-toggle]').forEach(function (head) {
      head.addEventListener('click', function () {
        var card = head.closest('[data-po-card]');
        if (!card) return;
        var willOpen = !card.classList.contains('is-open');
        list.querySelectorAll('[data-po-card].is-open').forEach(function (other) {
          if (other !== card) other.classList.remove('is-open');
        });
        card.classList.toggle('is-open', willOpen);
      });
    });

    // Real-time kalkulasi Estimasi Porsi Tersisa saat Kuota Porsi diubah
    list.querySelectorAll('[data-po-card]').forEach(function (card) {
      var ordered = parseInt(card.getAttribute('data-ordered'), 10) || 0;
      var quotaInput = card.querySelector('[data-po-quota-input]');
      var bar = card.querySelector('[data-po-bar]');
      var hint = card.querySelector('[data-po-quota-hint]');
      var avail = card.querySelector('[data-po-avail-text]');
      var headSummary = card.querySelector('[data-po-head-summary]');
      var msgInput = card.querySelector('[data-po-msg-input]');
      var msgPreview = card.querySelector('[data-po-msg-preview]');
      var msgPreviewText = card.querySelector('[data-po-msg-preview-text]');

      if (!quotaInput || !bar) return;

      function syncLowMsgPreview(sisa) {
        if (!msgInput || !msgPreview || !msgPreviewText) return;
        var txt = msgInput.value.trim();
        if (!txt) {
          msgPreview.style.display = 'none';
          return;
        }
        msgPreview.style.display = 'flex';
        msgPreviewText.textContent = txt + ' (Tersisa ' + sisa + ' porsi)';
      }

      function syncQuota() {
        var total = Math.max(0, parseInt(quotaInput.value, 10) || 0);
        var sisa = Math.max(0, total - ordered);
        var pct = total > 0 ? Math.round((sisa / total) * 100) : 0;
        var color = sisa <= 0 ? '#EF4444' : (pct <= 30 ? '#F59E0B' : '#15803D');

        bar.style.width = pct + '%';
        bar.style.backgroundColor = color;

        if (hint) {
          hint.textContent = 'Sisa kuota saat ini: ' + sisa + ' dari ' + total + ' porsi (' + ordered + ' sudah dipesan).';
        }
        if (avail) {
          avail.textContent = sisa + ' dari ' + total + ' porsi tersedia (' + pct + '%).';
        }
        if (headSummary) {
          headSummary.innerHTML = '<b>' + sisa + ' / ' + total + '</b> porsi tersisa (' + ordered + ' dipesan)';
        }
        syncLowMsgPreview(sisa);
      }

      quotaInput.addEventListener('input', syncQuota);
      quotaInput.addEventListener('change', syncQuota);
      if (msgInput) {
        msgInput.addEventListener('input', function () {
          var total = Math.max(0, parseInt(quotaInput.value, 10) || 0);
          syncLowMsgPreview(Math.max(0, total - ordered));
        });
      }
    });
  })();
</script>
@endpush
