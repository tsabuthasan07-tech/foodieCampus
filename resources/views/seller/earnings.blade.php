@extends('layouts.seller')
@section('title', 'Pendapatan — FoodieCampus')

@section('content')
  @php
    $bal = $balanceSummary ?? [];
    $bankStatus = $store['bank_verification_status'] ?? 'unsubmitted';
    $bankLabel = ! empty($store['bank_name']) && ! empty($store['bank_account_number'])
        ? $store['bank_name'].' · '.$store['bank_account_number']
        : 'Rekening belum diatur';
    $bankHolder = $store['bank_account_holder'] ?? ($store['owner'] ?? 'Penjual');
    $avgOrder = count($done) ? (int) round($revenue / count($done)) : 0;
    $canWithdraw = (bool) ($bal['can_withdraw'] ?? false);
    $cannotReason = $bal['cannot_withdraw_reason'] ?? null;
    $pendingWithdrawal = $bal['pending_withdrawal'] ?? null;
    $minWithdraw = (int) ($bal['min_amount'] ?? 30000);
    $withdrawals = $withdrawals ?? collect();
  @endphp

  <div class="page-head">
    <div><div class="eyebrow">Keuangan</div><h1 class="page-title">Pendapatan</h1><p class="page-sub">Saldo tersedia, pencairan dana bebas biaya transfer, dan riwayat transaksi selesai</p></div>
    <a class="fc-btn-secondary btn--sm" href="{{ route('seller.store') }}#rekening-pencairan">{{ icon('wallet', 16) }} Atur rekening</a>
  </div>

  {{-- Hero Card Saldo Tersedia + Tarik Saldo --}}
  <div class="card card--pad fc-earnings-hero" style="background:#1C1917;border-color:rgba(31,27,22,.12);color:#FDFBF7">
    <div class="between wrap fc-earnings-hero__row" style="gap:16px;align-items:flex-start">
      <div>
        <div class="small" style="color:#A8A095">Saldo tersedia (setelah komisi 5%)</div>
        <div style="font-size:32px;font-weight:600;letter-spacing:-.02em;margin-top:4px;font-variant-numeric:tabular-nums">{{ rp($availableBalance) }}</div>
        <div class="small mt-4" style="color:#B5ADA2;font-variant-numeric:tabular-nums">
          Dana ditahan escrow: {{ rp($heldAmount) }}
          @if (($frozenDisputeCount ?? 0) > 0)
            · <span style="color:#FDE68A">{{ $frozenDisputeCount }} pesanan dibekukan (sengketa)</span>
          @endif
        </div>
        @if ($pendingWithdrawal)
          <div class="mt-8">
            <span class="badge" style="background:rgba(251,191,36,.22);color:#FEF3C7;border:1px solid rgba(251,191,36,.35)">
              {{ icon('clock', 12) }} Dalam proses pencairan: {{ rp($pendingWithdrawal->amount) }}
            </span>
          </div>
        @endif
      </div>

      <div class="stack" style="align-items:flex-end;gap:8px;max-width:320px">
        @if ($bankStatus === 'verified')
          <span class="badge" style="background:rgba(16,185,129,.22);color:#A7F3D0">{{ icon('shield', 12) }} Rekening terverifikasi</span>
        @elseif ($bankStatus === 'pending')
          <span class="badge" style="background:rgba(249,115,22,.25);color:#FED7AA">{{ icon('clock', 12) }} Menunggu verifikasi rekening</span>
        @elseif ($bankStatus === 'rejected')
          <span class="badge" style="background:rgba(239,68,68,.25);color:#FECACA">{{ icon('alert', 12) }} Verifikasi rekening ditolak</span>
        @else
          <span class="badge" style="background:rgba(255,255,255,.14);color:#fff">Rekening belum diisi</span>
        @endif
        <span class="small" style="color:rgba(255,255,255,.78)">{{ $bankLabel }}</span>

        <button type="button"
                class="fc-btn-primary btn--sm mt-4"
                id="fc-open-withdraw-modal"
                @disabled(! $canWithdraw)>
          {{ icon('wallet', 15) }} Tarik Saldo
        </button>

        @if (! $canWithdraw && $cannotReason)
          <div class="tiny" style="color:#FDE68A;text-align:right;line-height:1.4">{{ $cannotReason }}</div>
        @endif
      </div>
    </div>

    <div class="tiny mt-16" style="padding-top:12px;border-top:1px solid rgba(255,255,255,.12);color:rgba(255,255,255,.72)">
      Gratis biaya transfer · Min. {{ rp($minWithdraw) }} · Maks. 1x per minggu
    </div>
  </div>

  <div class="stat-grid mt-16">
    <div class="stat"><div class="stat__label">Pendapatan kotor selesai</div><div class="stat__value">{{ rp($revenue) }}</div><div class="stat__trend" style="color:var(--muted)">{{ count($done) }} pesanan selesai</div></div>
    <div class="stat"><div class="stat__label">Komisi &amp; fee COD didebit</div><div class="stat__value">{{ rp(($platformFee ?? 0) + ($codFeeDeducted ?? 0)) }}</div><div class="stat__trend" style="color:var(--muted)">Komisi 5% + auto-deduct COD</div></div>
    <div class="stat"><div class="stat__label">Rata-rata pesanan</div><div class="stat__value">{{ rp($avgOrder) }}</div><div class="stat__trend" style="color:var(--muted)">Dari pesanan selesai</div></div>
  </div>

  {{-- Kartu Tagihan Komisi & Layanan COD (Batas Rp10.000) --}}
  @php
    $debt = (int) ($codFeeDebt ?? 0);
    $cap = (int) ($codFeeCap ?? 10000);
    $debtPct = $cap > 0 ? min(100, (int) round(($debt / $cap) * 100)) : 0;
    $isAtCap = $debt >= $cap;
  @endphp
  <div class="card card--pad mt-16" id="tagihan-fee-cod">
    <div class="between wrap" style="gap:10px">
      <div>
        <div class="row" style="gap:8px;align-items:center">
          <h3 style="font-size:15px;font-weight:800">Tagihan Komisi &amp; Layanan COD</h3>
          @if ($isAtCap)
            <span class="badge badge--cancel">Batas Tercapai · COD Dijeda</span>
          @elseif ($debt > 0)
            <span class="badge badge--wait">Menunggu Pelunasan</span>
          @else
            <span class="badge badge--done">Lunas · COD Aktif</span>
          @endif
        </div>
        <div class="tiny muted mt-4">Setiap pesanan COD menyetorkan <b>Komisi 5% subtotal + Biaya Layanan Titipan Pembeli ({{ rp(\App\Models\Order::buyerServiceFee()) }})</b> yang dibayar tunai oleh pembeli — dipotong otomatis dari Saldo Tersedia atau dicatat ke tagihan (batas maksimal {{ rp($cap) }}).</div>
      </div>
      <div style="text-align:right">
        <div class="strong" style="font-size:18px;color:{{ $isAtCap ? '#DC2626' : '#0F172A' }}">{{ rp($debt) }} <span class="tiny muted">/ {{ rp($cap) }}</span></div>
      </div>
    </div>

    <div class="progress mt-12" style="height:9px">
      <div class="progress__bar" style="width:{{ $debtPct }}%;background:{{ $isAtCap ? '#DC2626' : ($debtPct >= 70 ? '#F59E0B' : '#F97316') }}"></div>
    </div>

    @if ($isAtCap)
      <div class="alert alert--red mt-12">
        {{ icon('alert', 15) }}
        <span>Batas tagihan fee COD ({{ rp($cap) }}) tercapai. Metode COD di tokomu dijeda sementara hingga tagihan dilunasi. Pesanan Midtrans/QRIS tetap berjalan normal.</span>
      </div>
    @endif

    @if ($debt > 0)
      <div class="row wrap mt-16" style="gap:10px;align-items:center">
        <button type="button" class="fc-btn-primary btn--sm" id="fc-pay-cod-fee-btn" data-pay-url="{{ route('seller.cod-fee.pay') }}">
          {{ icon('wallet', 15) }} Bayar Tagihan Fee via Midtrans (QRIS) — {{ rp($debt) }}
        </button>
        <span class="tiny muted" id="fc-cod-fee-status-msg"></span>
      </div>
    @endif
  </div>

  {{-- Riwayat Pencairan Dana --}}
  <div class="card mt-16" id="riwayat-pencairan">
    <div class="card-head">
      <h3>Riwayat Pencairan</h3>
      <span class="small muted">{{ $withdrawals->count() }} pengajuan</span>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Tanggal Pengajuan (WIB)</th>
            <th>Tujuan Transfer</th>
            <th class="num">Nominal</th>
            <th>Status</th>
            <th style="text-align:right">Bukti / Catatan</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($withdrawals as $wd)
            @php
              $wdPill = match ($wd->status) {
                  'completed' => ['fc-promo-status-pill--green', 'Selesai'],
                  'rejected' => ['fc-promo-status-pill--red', 'Ditolak'],
                  default => ['fc-promo-status-pill--amber', 'Menunggu Proses'],
              };
            @endphp
            <tr>
              <td class="cell-sub">{{ $wd->created_at?->timezone('Asia/Jakarta')->format('d M Y, H.i') }} WIB</td>
              <td>
                <div class="small strong">{{ $wd->bank_name }} · {{ $wd->account_number }}</div>
                <div class="tiny muted">a.n. {{ $wd->account_holder }}</div>
              </td>
              <td class="num">
                <div class="cell-main">{{ rp($wd->amount) }}</div>
                <div class="tiny" style="color:#059669">Gratis fee</div>
              </td>
              <td>
                <span class="fc-promo-status-pill {{ $wdPill[0] }}">
                  <span class="fc-promo-status-pill__dot"></span>{{ $wdPill[1] }}
                </span>
                @if (! empty($wd->admin_note))
                  <div class="tiny muted mt-4" style="max-width:220px">{{ $wd->admin_note }}</div>
                @endif
              </td>
              <td style="text-align:right">
                @if ($wd->status === 'completed' && $wd->transfer_proof_resolved_url)
                  <button type="button"
                          class="fc-btn-secondary btn--sm"
                          data-fc-lightbox-src="{{ $wd->transfer_proof_resolved_url }}"
                          data-fc-lightbox-caption="Bukti Transfer {{ rp($wd->net_amount) }} — {{ $wd->bank_name }} {{ $wd->account_number }}">
                    {{ icon('eye', 14) }} Lihat Bukti Transfer
                  </button>
                @else
                  <span class="tiny muted">—</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="center muted" style="padding:24px 16px">Belum ada riwayat pengajuan pencairan dana.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  {{-- Riwayat Transaksi Selesai --}}
  <div class="card mt-16">
    <div class="card-head"><h3>Riwayat transaksi</h3><span class="small muted">{{ count($done) }} transaksi selesai</span></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Tanggal</th><th class="num">Subtotal</th><th class="num">Komisi 5%</th><th class="num">Diterima Bersih</th></tr></thead>
      <tbody>
        @forelse ($done as $o)
          @php
            $sub = order_subtotal($o);
            $comm = \App\Models\Order::sellerCommissionFor($sub);
            $net = \App\Models\Order::sellerNetFor($sub);
            $svcFee = (int) ($o['service_fee'] ?: \App\Models\Order::buyerServiceFee());
          @endphp
          <tr>
            <td class="cell-main">
              {{ $o['id'] }}
              @if ($o['is_pure_cod'] ?? false)
                <div class="tiny muted" style="font-weight:500">COD · Komisi 5% ({{ rp($comm) }}) + Biaya Layanan Titipan Pembeli ({{ rp($svcFee) }})</div>
              @endif
            </td>
            <td>{{ $o['buyer'] }}</td>
            <td class="cell-sub">{{ $o['date'] }}</td>
            <td class="num">{{ rp($sub) }}</td>
            <td class="num" style="color:var(--muted)">−{{ rp($comm) }}</td>
            <td class="num cell-main" style="color:#047857">{{ rp($net) }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="center muted" style="padding:28px 16px">Belum ada data transaksi selesai.</td>
          </tr>
        @endforelse
      </tbody>
    </table></div>
  </div>
@endsection

@push('modals')
  @if ($canWithdraw)
    <div id="fc-withdraw-modal" class="fc-promo-reject-modal" role="dialog" aria-modal="true" aria-labelledby="fc-withdraw-title" aria-hidden="true">
      <div class="fc-promo-reject-modal__backdrop" data-withdraw-close></div>
      <div class="fc-promo-reject-modal__card" style="max-width:500px">
        <div class="between" style="margin-bottom:12px">
          <div>
            <div class="eyebrow" style="margin-bottom:2px">Pencairan Gratis Biaya Transfer</div>
            <h3 id="fc-withdraw-title" style="margin:0;font-size:17px;font-weight:800;color:#0F172A">Ajukan Pencairan Dana</h3>
          </div>
          <button type="button" class="fc-meetup-close-btn" data-withdraw-close aria-label="Tutup">&times;</button>
        </div>

        <div style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:12px 14px;margin-bottom:14px">
          <div class="tiny muted">Tujuan Transfer Terverifikasi</div>
          <div class="small strong mt-4">{{ $bankLabel }}</div>
          <div class="tiny muted">a.n. {{ $bankHolder }}</div>
        </div>

        <form method="POST" action="{{ route('seller.withdrawals.store') }}" class="stack" style="gap:12px">
          @csrf
          <div class="field">
            <div class="between">
              <label class="label" for="fc-withdraw-amount">Nominal Penarikan (Rp)</label>
              <button type="button" class="link" id="fc-withdraw-all-btn" data-max="{{ (int) $availableBalance }}" style="font-size:12px;font-weight:700">
                Tarik Semua ({{ rp($availableBalance) }})
              </button>
            </div>
            <input type="number"
                   class="input"
                   id="fc-withdraw-amount"
                   name="amount"
                   min="{{ $minWithdraw }}"
                   max="{{ (int) $availableBalance }}"
                   value="{{ old('amount', (int) $availableBalance) }}"
                   required>
            <div class="hint">Minimal {{ rp($minWithdraw) }} · Saldo tersedia {{ rp($availableBalance) }}</div>
          </div>

          <div class="fc-price-sim-card" style="margin-top:0">
            <div class="fc-price-sim-row">
              <span class="muted">Nominal ditarik</span>
              <span id="fc-wd-gross" style="font-weight:600;color:#334155">{{ rp($availableBalance) }}</span>
            </div>
            <div class="fc-price-sim-row mt-4">
              <span class="muted">Biaya transfer</span>
              <span style="font-weight:700;color:#059669">Gratis (Rp0)</span>
            </div>
            <div class="fc-price-sim-div"></div>
            <div class="fc-price-sim-row">
              <strong style="color:#0F172A">Total diterima di rekening</strong>
              <strong id="fc-wd-net" style="color:#047857;font-size:0.95rem">{{ rp($availableBalance) }}</strong>
            </div>
          </div>

          <div class="alert alert--info" style="font-size:12px">
            {{ icon('clock', 15) }}
            <span>Pencairan gratis biaya transfer (maks. 1x per minggu) dan diproses Admin maksimal 1x24 jam kerja.</span>
          </div>

          <div class="row" style="justify-content:flex-end;gap:8px">
            <button type="button" class="fc-btn-secondary btn--sm" data-withdraw-close>Batal</button>
            <button type="submit" class="fc-btn-primary btn--sm">{{ icon('check', 15) }} Ajukan Pencairan</button>
          </div>
        </form>
      </div>
    </div>
  @endif

  <div class="fc-dsp-lightbox" id="fc-evidence-lightbox" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="fc-dsp-lightbox__backdrop" data-fc-lightbox-close></div>
    <div class="fc-dsp-lightbox__box">
      <button type="button" class="fc-dsp-lightbox__close" data-fc-lightbox-close aria-label="Tutup">×</button>
      <img id="fc-evidence-lightbox-img" src="" alt="Bukti transfer pencairan">
      <div id="fc-evidence-lightbox-cap" class="fc-dsp-lightbox__cap"></div>
    </div>
  </div>
@endpush

@push('scripts')
  <script>
    (function () {
      var modal = document.getElementById('fc-withdraw-modal');
      var openBtn = document.getElementById('fc-open-withdraw-modal');
      var amtInput = document.getElementById('fc-withdraw-amount');
      var allBtn = document.getElementById('fc-withdraw-all-btn');
      var grossEl = document.getElementById('fc-wd-gross');
      var netEl = document.getElementById('fc-wd-net');

      function fmtRp(n) {
        return 'Rp' + Math.max(0, Math.round(n)).toLocaleString('id-ID');
      }
      function syncWdPreview() {
        if (!amtInput || !grossEl || !netEl) return;
        var val = parseInt(String(amtInput.value || '0').replace(/[^\d]/g, ''), 10) || 0;
        grossEl.textContent = fmtRp(val);
        netEl.textContent = fmtRp(val);
      }
      function openWd() {
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        syncWdPreview();
      }
      function closeWd() {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
      }

      if (openBtn) openBtn.addEventListener('click', openWd);
      if (amtInput) amtInput.addEventListener('input', syncWdPreview);
      if (allBtn && amtInput) {
        allBtn.addEventListener('click', function () {
          amtInput.value = allBtn.getAttribute('data-max') || '0';
          syncWdPreview();
        });
      }

      // Lightbox bukti transfer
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
        if (e.target.closest('[data-withdraw-close]')) { closeWd(); return; }
        var btn = e.target.closest('[data-fc-lightbox-src]');
        if (btn && lb && lbImg) {
          lbImg.src = btn.getAttribute('data-fc-lightbox-src') || '';
          if (lbCap) lbCap.textContent = btn.getAttribute('data-fc-lightbox-caption') || '';
          lb.classList.add('is-open');
          lb.setAttribute('aria-hidden', 'false');
          document.body.style.overflow = 'hidden';
          return;
        }
        if (e.target.closest('[data-fc-lightbox-close]')) closeLb();
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { closeWd(); closeLb(); }
      });
    })();
  </script>

  @if (($codFeeDebt ?? 0) > 0)
    <script src="{{ config('midtrans.snap_js_url', 'https://app.sandbox.midtrans.com/snap/snap.js') }}"
            data-client-key="{{ config('midtrans.client_key') }}"></script>
    <script>
      (function () {
        var payBtn = document.getElementById('fc-pay-cod-fee-btn');
        var statusEl = document.getElementById('fc-cod-fee-status-msg');
        var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        if (!payBtn) return;

        function verifyFee(verifyUrl, silent) {
          if (!silent && statusEl) statusEl.textContent = 'Memverifikasi pelunasan dengan Midtrans...';
          fetch(verifyUrl, {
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
                window.location.replace(res.redirect_url);
                return;
              }
              if (!silent && statusEl) statusEl.textContent = (res && res.message) || 'Menunggu pembayaran...';
            })
            .catch(function () {});
        }

        payBtn.addEventListener('click', function () {
          var url = payBtn.getAttribute('data-pay-url');
          if (!url) return;
          payBtn.disabled = true;
          if (statusEl) statusEl.textContent = 'Menyiapkan pembayaran Midtrans...';

          fetch(url, {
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
            .then(function (data) {
              if (!data || !data.snap_token || typeof window.snap === 'undefined') {
                if (statusEl) statusEl.textContent = (data && data.message) || 'Popup Midtrans tidak tersedia.';
                payBtn.disabled = false;
                return;
              }
              window.snap.pay(data.snap_token, {
                onSuccess: function () { verifyFee(data.verify_url, false); },
                onPending: function () { verifyFee(data.verify_url, true); payBtn.disabled = false; },
                onError: function () {
                  if (statusEl) statusEl.textContent = 'Pembayaran gagal diproses. Silakan coba lagi.';
                  payBtn.disabled = false;
                },
                onClose: function () { verifyFee(data.verify_url, true); payBtn.disabled = false; }
              });
            })
            .catch(function () {
              if (statusEl) statusEl.textContent = 'Gagal menghubungi server.';
              payBtn.disabled = false;
            });
        });
      })();
    </script>
  @endif
@endpush
