@extends('layouts.admin')
@section('title', 'Audit Sengketa '.$d['ticket_code'].' — FoodieCampus')

@section('content')
  @php
    $pillClass = match ($d['status_tone'] ?? 'amber') {
        'green' => 'fc-dsp-pill--green',
        'blue' => 'fc-dsp-pill--blue',
        'gray' => 'fc-dsp-pill--gray',
        default => 'fc-dsp-pill--amber',
    };
    $defaultStrikeTarget = $d['reporter_role'] === 'buyer' ? 'seller' : 'buyer';
  @endphp

  <a class="back-btn" href="{{ route('admin.disputes') }}">{{ icon('arrowLeft', 16) }} Kembali ke Daftar Sengketa</a>

  <div class="between wrap" style="gap:12px">
    <div>
      <div class="eyebrow">Audit 3-Lapis · Read-Only</div>
      <h1 class="page-title">{{ $d['ticket_code'] }}</h1>
      <p class="page-sub">Pesanan {{ $d['order'] }} · {{ rp($d['amount']) }} · Dilaporkan {{ $d['created_at'] }}</p>
    </div>
    <div class="row wrap" style="gap:8px;align-items:center">
      @if ($d['strike_applied'])
        <span class="badge badge--cancel">+1 Strike Diberikan</span>
      @endif
      <span class="fc-dsp-pill {{ $pillClass }}">{{ $d['status_label'] }}</span>
    </div>
  </div>

  <div class="split mt-16">
    {{-- Kolom Kiri: 3 Lapisan Audit --}}
    <div class="stack">
      {{-- LAYER 1: Laporan & Bukti Foto --}}
      <section class="card card--pad fc-audit-layer">
        <div class="between wrap" style="gap:8px">
          <div class="row" style="gap:8px;align-items:center">
            <span class="fc-audit-layer__num">Lapis 1</span>
            <h2 style="font-size:15px;font-weight:800">Laporan &amp; Bukti Foto</h2>
          </div>
          <span class="tiny muted">{{ $d['created_at'] }}</span>
        </div>

        <div class="form-grid mt-16">
          <div class="fc-audit-party">
            <div class="tiny muted">Pelapor ({{ $d['reporter_role_label'] }})</div>
            <div class="strong mt-4">{{ $d['reporter_name'] }}</div>
            <div class="tiny muted mt-4">Peran: {{ $d['reporter_role_label'] }}</div>
          </div>
          <div class="fc-audit-party">
            <div class="tiny muted">Pihak Terlapor</div>
            <div class="strong mt-4">{{ $d['reported_name'] }}</div>
            <div class="tiny muted mt-4">
              Pembeli: {{ $d['buyer_name'] }} (Strike: {{ $d['buyer_strike_count'] }}{{ ! $d['buyer_cod_allowed'] ? ' · COD Diblokir' : '' }})
            </div>
          </div>
        </div>

        <div class="mt-16">
          <div class="tiny muted">Kategori Masalah</div>
          <div class="strong mt-4">{{ $d['category'] }}</div>
        </div>

        <div class="mt-12">
          <div class="tiny muted">Kronologi Laporan</div>
          <div class="fc-audit-quote mt-4" style="white-space:pre-line">{{ $d['description'] }}</div>
        </div>

        <div class="mt-16">
          <div class="tiny muted">Lampiran Bukti Foto</div>
          @if (! empty($d['evidence_url']))
            <div class="mt-8">
              <button type="button" class="fc-audit-thumb" data-fc-lightbox-src="{{ $d['evidence_url'] }}" data-fc-lightbox-caption="Bukti Foto Laporan — {{ $d['ticket_code'] }}">
                <img src="{{ $d['evidence_url'] }}" alt="Bukti foto {{ $d['ticket_code'] }}">
                <span class="fc-audit-thumb__hint">{{ icon('eye', 14) }} Klik untuk perbesar</span>
              </button>
            </div>
          @else
            <div class="small muted mt-4">Pelapor tidak melampirkan bukti foto.</div>
          @endif
        </div>
      </section>

      {{-- LAYER 2: Timeline Otomatis Pesanan & Log Audit --}}
      <section class="card card--pad fc-audit-layer">
        <div class="between wrap" style="gap:8px">
          <div class="row" style="gap:8px;align-items:center">
            <span class="fc-audit-layer__num">Lapis 2</span>
            <h2 style="font-size:15px;font-weight:800">Timeline Otomatis Pesanan &amp; Log Audit</h2>
          </div>
          <span class="badge badge--gray">{{ count($timeline) }} peristiwa</span>
        </div>

        <ol class="fc-audit-timeline mt-16">
          @foreach ($timeline as $ev)
            <li class="fc-audit-timeline__item fc-audit-timeline__item--{{ $ev['tone'] }}">
              <span class="fc-audit-timeline__dot"></span>
              <div class="fc-audit-timeline__content">
                <div class="between wrap" style="gap:6px">
                  <span class="small strong">{{ $ev['title'] }}</span>
                  <span class="tiny muted">{{ $ev['time'] }}</span>
                </div>
                <div class="small muted mt-4" style="line-height:1.45">{{ $ev['detail'] }}</div>
                @if (! empty($ev['photo_url']))
                  <button type="button" class="fc-btn-secondary btn--sm mt-8" data-fc-lightbox-src="{{ $ev['photo_url'] }}" data-fc-lightbox-caption="Foto Serah Terima — {{ $d['order'] }}">
                    {{ icon('eye', 13) }} Lihat Foto Serah Terima
                  </button>
                @endif
              </div>
            </li>
          @endforeach
        </ol>
      </section>

      {{-- LAYER 3: Log Obrolan Pesanan (Read-Only) --}}
      <section class="card card--pad fc-audit-layer">
        <div class="between wrap" style="gap:8px">
          <div class="row" style="gap:8px;align-items:center">
            <span class="fc-audit-layer__num">Lapis 3</span>
            <h2 style="font-size:15px;font-weight:800">Log Obrolan Pesanan (Read-Only)</h2>
          </div>
          <span class="badge badge--gray">{{ count($chatLog) }} pesan</span>
        </div>

        @if (count($chatLog))
          <div class="fc-audit-chat mt-16">
            @foreach ($chatLog as $msg)
              <div class="fc-audit-chat__msg {{ $msg['is_seller'] ? 'is-seller' : 'is-buyer' }}">
                <div class="between wrap" style="gap:8px">
                  <div class="row" style="gap:6px;align-items:center">
                    <span class="small strong">{{ $msg['sender_name'] }}</span>
                    <span class="fc-audit-role-badge {{ $msg['is_seller'] ? 'is-seller' : 'is-buyer' }}">{{ $msg['role_label'] }}</span>
                  </div>
                  <span class="tiny muted">{{ $msg['time'] }}</span>
                </div>

                @if ($msg['type'] === 'meetup_proposal')
                  @php
                    $meta = $msg['metadata'] ?? [];
                    $mStatus = $meta['status'] ?? 'pending';
                  @endphp
                  <div class="fc-audit-meetup mt-8">
                    <div class="between wrap" style="gap:6px">
                      <span class="tiny strong" style="color:var(--brand)">{{ icon('pin', 13) }} Usulan Titik Temu</span>
                      <span class="badge {{ $mStatus === 'accepted' ? 'badge--green' : 'badge--wait' }}">
                        {{ $mStatus === 'accepted' ? 'Disepakati' : 'Menunggu' }}
                      </span>
                    </div>
                    <div class="small strong mt-4">{{ $meta['location'] ?? '—' }}</div>
                    @if (! empty($meta['landmark']))
                      <div class="tiny muted">Patokan: {{ $meta['landmark'] }}</div>
                    @endif
                    <div class="tiny muted">Jam: {{ $meta['meetup_time'] ?? '—' }}</div>
                  </div>
                @else
                  <div class="small mt-6" style="white-space:pre-line;line-height:1.5">{{ $msg['body'] }}</div>
                @endif
              </div>
            @endforeach
          </div>
        @else
          <div class="small muted mt-16">Belum ada riwayat percakapan pada pesanan ini.</div>
        @endif
      </section>
    </div>

    {{-- Kolom Kanan: Ringkasan Pesanan & Panel Keputusan Admin --}}
    <div class="stack">
      @if ($o)
        <div class="card card--pad">
          <div class="between">
            <h3 style="font-size:15px;font-weight:800">Ringkasan Pesanan</h3>
            <a class="link" href="{{ route('admin.order', $o['id']) }}">Detail Order</a>
          </div>
          <div class="between mt-12"><span class="small muted">Kode Pesanan</span><b class="small">{{ $o['id'] }}</b></div>
          <div class="between mt-8"><span class="small muted">Toko</span><b class="small">{{ $o['store'] }}</b></div>
          <div class="between mt-8"><span class="small muted">Pembeli</span><b class="small">{{ $o['buyer_name'] }}</b></div>
          <div class="between mt-8"><span class="small muted">Metode Bayar</span><span class="badge badge--gray">{{ $o['method'] }}</span></div>
          <div class="between mt-8"><span class="small muted">Status Bayar</span>{{ pay_badge($o) }}</div>
          <div class="between mt-8"><span class="small muted">Total Transaksi</span><b class="small">{{ rp($o['total_amount']) }}</b></div>
          <hr class="divider">
          <div class="tiny muted">Titik Temu: <b>{{ $o['pickup'] }}</b> ({{ $o['time'] }})</div>
        </div>
      @endif

      @if ($d['status'] === 'open')
        <div class="card card--pad" id="panel-keputusan-admin">
          <h3 style="font-size:15px;font-weight:800">Panel Keputusan Admin</h3>
          <p class="tiny muted mt-4">Keputusan bersifat final, otomatis memperbarui status escrow &amp; saldo penjual, serta mengirim notifikasi ke Pembeli dan Penjual.</p>

          <form method="POST" action="{{ route('admin.disputes.resolve', $d['id']) }}" class="stack mt-16" style="gap:12px">
            @csrf
            @method('PATCH')

            <div class="stack" style="gap:8px">
              <label class="fc-decision-opt">
                <input type="radio" name="resolution_action" value="release_to_seller" {{ old('resolution_action') === 'release_to_seller' ? 'checked' : '' }} required>
                <div>
                  <div class="small strong" style="color:var(--green)">Cairkan Dana ke Penjual</div>
                  <div class="tiny muted">Pesanan ditandai selesai dan pendapatan bersih masuk ke Saldo Tersedia penjual.</div>
                </div>
              </label>

              <label class="fc-decision-opt">
                <input type="radio" name="resolution_action" value="refund_to_buyer" {{ old('resolution_action') === 'refund_to_buyer' ? 'checked' : '' }} required>
                <div>
                  <div class="small strong" style="color:#1d4ed8">Kembalikan Dana (Refund) ke Pembeli</div>
                  <div class="tiny muted">Pesanan dibatalkan/refund dan dikecualikan dari saldo penjual.</div>
                </div>
              </label>

              <label class="fc-decision-opt">
                <input type="radio" name="resolution_action" value="dismissed" {{ old('resolution_action') === 'dismissed' ? 'checked' : '' }} required>
                <div>
                  <div class="small strong">Tolak Laporan (Lanjutkan Pesanan)</div>
                  <div class="tiny muted">Laporan ditutup dan status pesanan dikembalikan ke status sebelumnya.</div>
                </div>
              </label>
            </div>
            @error('resolution_action')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror

            @php
              $buyerStrikeNow = (int) ($orderModel?->buyer?->strike_count ?? 0);
              $sellerStrikeNow = (int) ($orderModel?->store?->strike_count ?? 0);
              $oldDuration = old('strike_duration', 'auto');
              $durationLabels = [
                  'auto' => 'Otomatis sesuai level (Default 3 hari)',
                  '7d' => 'Pembekuan 7 Hari (Kasus Berat)',
                  'permanent' => 'Bekukan Permanen (Pelanggaran Fatal)',
              ];
            @endphp

            <div class="fc-strike-box">
              <label class="row" style="gap:8px;cursor:pointer;align-items:flex-start">
                <input type="checkbox" name="apply_strike" value="1" id="fc-apply-strike-cb" {{ old('apply_strike') ? 'checked' : '' }} style="margin-top:3px">
                <div>
                  <div class="small strong" style="color:var(--red)">Berikan Strike kepada pihak pelanggar</div>
                  <div class="tiny muted">Sistem sanksi 3-tier otomatis menyesuaikan peran &amp; riwayat strike pihak pelanggar.</div>
                </div>
              </label>

              <div id="fc-strike-target-wrap" class="mt-12" style="{{ old('apply_strike') ? '' : 'display:none' }}">
                <div class="tiny strong muted" style="margin-bottom:6px">Target Sanksi Strike:</div>
                <div class="row wrap" style="gap:14px">
                  <label class="row small" style="gap:6px;cursor:pointer">
                    <input type="radio" name="strike_target" value="seller" {{ old('strike_target', $defaultStrikeTarget) === 'seller' ? 'checked' : '' }}>
                    <span>Penjual ({{ $d['seller_name'] }} · {{ $sellerStrikeNow }}/3)</span>
                  </label>
                  <label class="row small" style="gap:6px;cursor:pointer">
                    <input type="radio" name="strike_target" value="buyer" {{ old('strike_target', $defaultStrikeTarget) === 'buyer' ? 'checked' : '' }}>
                    <span>Pembeli ({{ $d['buyer_name'] }} · {{ $buyerStrikeNow }}/3)</span>
                  </label>
                </div>

                {{-- Dynamic Role-Aware Sanction Preview Box --}}
                <div id="fc-sanction-preview"
                     class="mt-10"
                     data-buyer-strike="{{ $buyerStrikeNow }}"
                     data-seller-strike="{{ $sellerStrikeNow }}"
                     style="background:#FFFFFF;border:1px solid #FECACA;border-radius:10px;padding:10px 12px;font-size:12.5px;line-height:1.45">
                  <div class="strong" id="fc-sanction-level" style="color:#B91C1C"></div>
                  <div class="tiny muted mt-4" id="fc-sanction-consequence" style="color:#475569"></div>
                </div>

                {{-- Durasi Pembekuan (.fc-custom-select) --}}
                <div class="field mt-10">
                  <label class="label" style="font-size:12px">Durasi Pembekuan (Opsional / Override)</label>
                  <input type="hidden" name="strike_duration" id="fc-strike-duration-input" value="{{ $oldDuration }}">
                  <div class="fc-custom-select" id="fc-strike-duration-select">
                    <button type="button" class="fc-custom-select__trigger" id="fc-strike-duration-trigger" aria-expanded="false" aria-haspopup="listbox">
                      <span class="fc-custom-select__left">
                        <span id="fc-strike-duration-display" class="fc-custom-select__text">{{ $durationLabels[$oldDuration] ?? $durationLabels['auto'] }}</span>
                      </span>
                      <span class="fc-dropdown-circle fc-custom-select__chevron" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                      </span>
                    </button>
                    <div class="fc-custom-select__menu" role="listbox">
                      <div class="fc-custom-select__menu-inner">
                        <div class="fc-custom-select__card">
                          @foreach ($durationLabels as $dKey => $dLabel)
                            <button type="button"
                                    role="option"
                                    class="fc-custom-select__opt {{ $oldDuration === $dKey ? 'is-selected' : '' }}"
                                    data-value="{{ $dKey }}">
                              <span>{{ $dLabel }}</span>
                              <span class="fc-custom-select__check" aria-hidden="true">✓</span>
                            </button>
                          @endforeach
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="field">
              <label class="label" for="fc-admin-notes">Catatan Keputusan Admin <span style="color:var(--red)">*</span></label>
              <textarea class="textarea" id="fc-admin-notes" name="admin_notes" rows="4" required minlength="5" maxlength="1000" placeholder="Tuliskan dasar pertimbangan dari bukti foto, timeline, dan log obrolan...">{{ old('admin_notes') }}</textarea>
              @error('admin_notes')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
            </div>

            <button type="submit" class="fc-btn-primary btn--block btn--lg">{{ icon('shield', 16) }} Simpan Keputusan Final</button>
          </form>
        </div>
      @else
        <div class="card card--pad">
          <div class="between wrap" style="gap:8px">
            <h3 style="font-size:15px;font-weight:800">Keputusan Final Admin</h3>
            <span class="fc-dsp-pill {{ $pillClass }}">{{ $d['status_label'] }}</span>
          </div>
          <div class="tiny muted mt-8">Diputuskan oleh <b>{{ $d['resolver_name'] ?? 'Admin Kampus' }}</b> pada {{ $d['resolved_at'] }}</div>
          @if ($d['strike_applied'])
            <div class="alert alert--red mt-12">{{ icon('alert', 15) }}<span>Sanksi +1 Strike telah diterapkan kepada pihak pelanggar.</span></div>
          @endif
          <div class="fc-dsp-admin-note mt-12">
            <div class="tiny strong" style="color:#1e3a8a">Catatan Keputusan</div>
            <div class="small mt-4" style="white-space:pre-line">{{ $d['admin_notes'] ?: '—' }}</div>
          </div>
        </div>
      @endif
    </div>
  </div>
@endsection

@push('modals')
  <div class="fc-dsp-lightbox" id="fc-evidence-lightbox" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="fc-dsp-lightbox__backdrop" data-fc-lightbox-close></div>
    <div class="fc-dsp-lightbox__box">
      <button type="button" class="fc-dsp-lightbox__close" data-fc-lightbox-close aria-label="Tutup">×</button>
      <img id="fc-evidence-lightbox-img" src="" alt="Bukti foto audit">
      <div id="fc-evidence-lightbox-cap" class="fc-dsp-lightbox__cap"></div>
    </div>
  </div>
@endpush

@push('scripts')
  <script>
    (function () {
      var cb = document.getElementById('fc-apply-strike-cb');
      var wrap = document.getElementById('fc-strike-target-wrap');
      var previewBox = document.getElementById('fc-sanction-preview');
      var levelEl = document.getElementById('fc-sanction-level');
      var consEl = document.getElementById('fc-sanction-consequence');
      var durInput = document.getElementById('fc-strike-duration-input');
      var durSelect = document.getElementById('fc-strike-duration-select');
      var durTrigger = document.getElementById('fc-strike-duration-trigger');
      var durDisplay = document.getElementById('fc-strike-duration-display');

      function updateSanctionPreview() {
        if (!previewBox || !levelEl || !consEl) return;
        var checkedTarget = document.querySelector('input[name="strike_target"]:checked');
        var role = checkedTarget ? checkedTarget.value : 'buyer';
        var current = parseInt(previewBox.getAttribute(role === 'seller' ? 'data-seller-strike' : 'data-buyer-strike') || '0', 10);
        var next = Math.min(3, current + 1);
        var dur = durInput ? durInput.value : 'auto';

        levelEl.textContent = 'Saat ini: ' + current + ' Strike → Akan menjadi Strike ke-' + next + '/3 (' + (role === 'seller' ? 'Penjual' : 'Pembeli') + ')';

        var desc = '';
        if (dur === 'permanent' || next >= 3) {
          desc = role === 'seller'
            ? 'Konsekuensi: Toko dinonaktifkan permanen & lencana terverifikasi dicabut.'
            : 'Konsekuensi: Fitur COD dikunci permanen & akun pembeli dibekukan permanen.';
        } else if (dur === '7d') {
          desc = role === 'seller'
            ? 'Konsekuensi: Toko dijeda sementara selama 7 hari (produk disembunyikan dari katalog & promosi dikunci).'
            : 'Konsekuensi: Fitur COD dikunci permanen & akun pembeli dibekukan sementara selama 7 hari.';
        } else if (next === 2) {
          desc = role === 'seller'
            ? 'Konsekuensi: Toko dijeda sementara selama 3 hari (produk disembunyikan dari katalog & promosi dikunci).'
            : 'Konsekuensi: Fitur COD dikunci permanen & akun pembeli dibekukan sementara selama 3 hari.';
        } else {
          desc = role === 'seller'
            ? 'Konsekuensi: Peringatan resmi di Dashboard Penjual & notifikasi email.'
            : 'Konsekuensi: Peringatan resmi + fitur COD dikunci sementara selama 7 hari.';
        }
        consEl.textContent = desc;
      }

      if (cb && wrap) {
        cb.addEventListener('change', function () {
          wrap.style.display = cb.checked ? '' : 'none';
          updateSanctionPreview();
        });
      }
      document.querySelectorAll('input[name="strike_target"]').forEach(function (r) {
        r.addEventListener('change', updateSanctionPreview);
      });
      if (durSelect && durTrigger && durInput && durDisplay) {
        durTrigger.addEventListener('click', function () {
          var open = durSelect.classList.toggle('is-open');
          durTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        durSelect.querySelectorAll('.fc-custom-select__opt').forEach(function (opt) {
          opt.addEventListener('click', function () {
            var val = opt.getAttribute('data-value') || 'auto';
            durInput.value = val;
            durDisplay.textContent = opt.querySelector('span')?.textContent || val;
            durSelect.querySelectorAll('.fc-custom-select__opt').forEach(function (o) { o.classList.toggle('is-selected', o === opt); });
            durSelect.classList.remove('is-open');
            durTrigger.setAttribute('aria-expanded', 'false');
            updateSanctionPreview();
          });
        });
        document.addEventListener('click', function (e) {
          if (!durSelect.contains(e.target)) {
            durSelect.classList.remove('is-open');
            durTrigger.setAttribute('aria-expanded', 'false');
          }
        });
      }
      updateSanctionPreview();

      var lb = document.getElementById('fc-evidence-lightbox');
      var lbImg = document.getElementById('fc-evidence-lightbox-img');
      var lbCap = document.getElementById('fc-evidence-lightbox-cap');

      function closeLb() {
        if (!lb) return;
        lb.classList.remove('is-open');
        lb.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
      }

      document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-fc-lightbox-src]');
        if (btn && lb && lbImg) {
          lbImg.src = btn.getAttribute('data-fc-lightbox-src') || '';
          if (lbCap) lbCap.textContent = btn.getAttribute('data-fc-lightbox-caption') || '';
          lb.classList.add('is-open');
          lb.setAttribute('aria-hidden', 'false');
          document.body.style.overflow = 'hidden';
          return;
        }
        if (e.target.closest('[data-fc-lightbox-close]')) {
          closeLb();
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeLb();
      });
    })();
  </script>
@endpush
