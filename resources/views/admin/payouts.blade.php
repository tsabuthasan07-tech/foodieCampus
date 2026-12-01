@extends('layouts.admin')
@section('title', 'Pencairan Dana — FoodieCampus')

@section('content')
  @php
    $tab = $tab ?? 'requests';
    $filter = $filter ?? 'pending';
    $reqCounts = $reqCounts ?? ['pending' => 0, 'completed' => 0, 'rejected' => 0, 'all' => 0];
    $withdrawals = $withdrawals ?? collect();
    $storeBalances = $storeBalances ?? [];
  @endphp

  <div class="page-head">
    <div>
      <div class="eyebrow">Keuangan &amp; pencairan</div>
      <h1 class="page-title">Pencairan dana</h1>
      <p class="page-sub">Kelola permintaan pencairan saldo penjual bebas biaya transfer dan pantau saldo toko</p>
    </div>
    <a class="fc-btn-secondary btn--sm" href="{{ route('admin.bank-verifications') }}">{{ icon('wallet', 16) }} Verifikasi rekening</a>
  </div>

  <div class="stat-grid">
    <div class="stat">
      <div class="stat__label">Siap dicairkan</div>
      <div class="stat__value" style="color:var(--green)">{{ rp($readyTotal ?? 0) }}</div>
      <div class="stat__trend" style="color:var(--muted)">{{ $readyCount ?? 0 }} toko terverifikasi</div>
    </div>
    <div class="stat">
      <div class="stat__label">Ditahan escrow</div>
      <div class="stat__value">{{ rp($heldEscrow ?? 0) }}</div>
      <div class="stat__trend" style="color:var(--muted)">{{ $heldCount ?? 0 }} transaksi aktif / sengketa</div>
    </div>
    <div class="stat">
      <div class="stat__label">Komisi &amp; layanan platform</div>
      <div class="stat__value">{{ rp($platformCommission ?? 0) }}</div>
      <div class="stat__trend" style="color:var(--muted)">Komisi 5% + layanan Rp500</div>
    </div>
  </div>

  {{-- 2 Tab Utama Admin Pencairan Dana --}}
  <div class="tabs mt-20" style="margin-bottom:18px">
    <a class="tab {{ $tab === 'requests' ? 'active' : '' }}" href="{{ route('admin.payouts', ['tab' => 'requests']) }}">
      Permintaan Pencairan ({{ $reqCounts['pending'] }} menunggu)
    </a>
    <a class="tab {{ $tab === 'balances' ? 'active' : '' }}" href="{{ route('admin.payouts', ['tab' => 'balances']) }}">
      Saldo Toko Siap Cair ({{ count($storeBalances) }})
    </a>
  </div>

  @if ($tab === 'requests')
    <div class="fc-promo-filter-bar">
      <a class="fc-promo-filter-pill {{ $filter === 'pending' ? 'is-active' : '' }}" href="{{ route('admin.payouts', ['tab' => 'requests', 'filter' => 'pending']) }}">
        <span>Menunggu Proses</span><span class="fc-promo-filter-pill__count">{{ $reqCounts['pending'] }}</span>
      </a>
      <a class="fc-promo-filter-pill {{ $filter === 'completed' ? 'is-active' : '' }}" href="{{ route('admin.payouts', ['tab' => 'requests', 'filter' => 'completed']) }}">
        <span>Selesai</span><span class="fc-promo-filter-pill__count">{{ $reqCounts['completed'] }}</span>
      </a>
      <a class="fc-promo-filter-pill {{ $filter === 'rejected' ? 'is-active' : '' }}" href="{{ route('admin.payouts', ['tab' => 'requests', 'filter' => 'rejected']) }}">
        <span>Ditolak</span><span class="fc-promo-filter-pill__count">{{ $reqCounts['rejected'] }}</span>
      </a>
      <a class="fc-promo-filter-pill {{ $filter === 'all' ? 'is-active' : '' }}" href="{{ route('admin.payouts', ['tab' => 'requests', 'filter' => 'all']) }}">
        <span>Semua</span><span class="fc-promo-filter-pill__count">{{ $reqCounts['all'] }}</span>
      </a>
    </div>

    @if ($withdrawals->isEmpty())
      <div class="card">
        <div class="empty">
          <div class="empty__icon" style="background:var(--green-50);color:var(--green)">{{ icon('check', 26) }}</div>
          <h3>Belum ada permintaan pencairan</h3>
          <p>Tidak ada pengajuan pencairan dana pada filter ini.</p>
        </div>
      </div>
    @else
      <div class="fc-promo-approval-list">
        @foreach ($withdrawals as $wd)
          @php
            $wdPill = match ($wd->status) {
                'completed' => ['fc-promo-status-pill--green', 'Selesai'],
                'rejected' => ['fc-promo-status-pill--red', 'Ditolak'],
                default => ['fc-promo-status-pill--amber', 'Menunggu Proses'],
            };
          @endphp
          <article class="fc-promo-card">
            <div class="fc-promo-card__head">
              <div>
                <div class="row wrap" style="gap:8px;align-items:center">
                  <strong style="font-size:1.02rem;color:#0F172A">{{ $wd->store?->name ?? 'Toko' }}</strong>
                  <span class="tiny muted">· Pemilik: <b>{{ $wd->user?->name ?? 'Penjual' }}</b></span>
                </div>
                <div class="tiny muted mt-4">
                  Diajukan {{ $wd->created_at?->timezone('Asia/Jakarta')->format('d M Y, H.i') }} WIB
                  @if ($wd->processed_at)
                    · Diproses {{ $wd->processed_at->timezone('Asia/Jakarta')->format('d M Y, H.i') }} WIB
                  @endif
                </div>

                <div class="row wrap mt-10" style="gap:8px;align-items:center">
                  <span class="badge badge--gray" style="font-size:12px">
                    {{ $wd->bank_name }} · <b>{{ $wd->account_number }}</b> · a.n. {{ $wd->account_holder }}
                  </span>
                  <button type="button" class="fc-btn-secondary btn--sm" data-copy-text="{{ $wd->account_number }}" style="padding:4px 9px;font-size:11.5px">
                    {{ icon('copy', 12) }} Salin No. Rek
                  </button>
                </div>

                @if (! empty($wd->admin_note))
                  <div class="fc-promo-card__tagline mt-10">
                    <strong>Catatan Admin:</strong> {{ $wd->admin_note }}
                  </div>
                @endif
              </div>

              <span class="fc-promo-status-pill {{ $wdPill[0] }}">
                <span class="fc-promo-status-pill__dot"></span>{{ $wdPill[1] }}
              </span>
            </div>

            <div class="fc-promo-card__foot">
              <div class="fc-promo-card__meta">
                <span class="fc-promo-card__pkg">Nominal transfer</span>
                <strong class="fc-promo-card__price" style="font-size:15px;font-variant-numeric:tabular-nums">{{ rp($wd->net_amount) }}</strong>
                <span class="fc-promo-card__paid">Gratis biaya transfer</span>
                <button type="button" class="fc-btn-secondary btn--sm" data-copy-text="{{ $wd->net_amount }}" style="padding:4px 10px;font-size:12px">
                  {{ icon('copy', 12) }} Salin nominal
                </button>
              </div>

              <div class="fc-promo-card__actions">
                @if ($wd->status === 'pending')
                  <button type="button"
                          class="fc-btn-danger-soft fc-promo-act-btn"
                          data-wd-reject-open
                          data-action="{{ route('admin.payouts.reject', $wd->id) }}"
                          data-label="{{ $wd->store?->name }} — {{ rp($wd->amount) }} ({{ $wd->bank_name }} {{ $wd->account_number }})">
                    Tolak
                  </button>
                  <button type="button"
                          class="fc-btn-success fc-promo-act-btn"
                          data-wd-approve-open
                          data-action="{{ route('admin.payouts.approve', $wd->id) }}"
                          data-store="{{ $wd->store?->name }}"
                          data-dest="{{ $wd->bank_name }} · {{ $wd->account_number }} (a.n. {{ $wd->account_holder }})"
                          data-amount="{{ rp($wd->net_amount) }}">
                    Transfer &amp; selesaikan
                  </button>
                @elseif ($wd->status === 'completed' && $wd->transfer_proof_resolved_url)
                  <button type="button"
                          class="fc-btn-secondary fc-promo-act-btn"
                          data-fc-lightbox-src="{{ $wd->transfer_proof_resolved_url }}"
                          data-fc-lightbox-caption="Bukti Transfer {{ rp($wd->net_amount) }} — {{ $wd->store?->name }}">
                    {{ icon('eye', 14) }} Lihat Bukti Transfer
                  </button>
                @endif
              </div>
            </div>
          </article>
        @endforeach
      </div>
    @endif
  @else
    {{-- TAB 2: SALDO TOKO SIAP CAIR --}}
    <div class="card">
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Toko &amp; Pemilik</th>
              <th>Rekening Pencairan</th>
              <th>Kelayakan Penarikan</th>
              <th class="num">Saldo Tersedia</th>
              <th class="num">Dalam Proses</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($storeBalances as $row)
              @php
                $st = $row['store'];
                $elig = $row['eligibility'];
                $pillTone = match ($elig['tone']) {
                    'green' => 'fc-promo-status-pill--green',
                    'amber' => 'fc-promo-status-pill--amber',
                    'red' => 'fc-promo-status-pill--red',
                    default => 'fc-promo-status-pill--gray',
                };
              @endphp
              <tr>
                <td>
                  <div class="cell-main">{{ $st->name }}</div>
                  <div class="tiny muted">{{ $st->user?->name ?? 'Penjual' }}</div>
                </td>
                <td>
                  @if ($st->bank_verification_status === 'verified')
                    <span class="badge badge--done">✓ Terverifikasi</span>
                    <div class="tiny muted mt-4">{{ $st->bank_name }} · {{ $st->bank_account_number }}</div>
                  @else
                    <span class="badge badge--wait">{{ ucfirst((string) ($st->bank_verification_status ?: 'Belum diisi')) }}</span>
                  @endif
                </td>
                <td>
                  <span class="fc-promo-status-pill {{ $pillTone }}">
                    <span class="fc-promo-status-pill__dot"></span>{{ $elig['label'] }}
                  </span>
                </td>
                <td class="num cell-main" style="color:#047857">{{ rp($row['withdrawable_balance']) }}</td>
                <td class="num">{{ $row['pending_amount'] > 0 ? rp($row['pending_amount']) : '—' }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="center muted" style="padding:28px 16px">Belum ada toko dengan saldo tersedia saat ini.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  @endif

  <div class="alert alert--info mt-16">{{ icon('shield', 15) }}<span>Saldo tersedia penjual dan nominal <b>Siap dicairkan</b> dihitung dari satu sumber kebenaran (pesanan Midtrans selesai non-sengketa dikurangi komisi 5%, auto-deduct COD, dan penarikan yang sudah diproses).</span></div>
@endsection

@push('modals')
  {{-- Modal Approve + Upload Bukti Transfer --}}
  <div id="fc-wd-approve-modal" class="fc-promo-reject-modal" role="dialog" aria-modal="true" aria-labelledby="fc-wd-approve-title" aria-hidden="true">
    <div class="fc-promo-reject-modal__backdrop" data-wd-modal-close></div>
    <div class="fc-promo-reject-modal__card" style="max-width:500px">
      <div class="between" style="margin-bottom:10px">
        <h3 id="fc-wd-approve-title" style="margin:0;font-size:16px;font-weight:800;color:#0F172A">Konfirmasi Transfer &amp; Unggah Bukti</h3>
        <button type="button" class="fc-meetup-close-btn" data-wd-modal-close aria-label="Tutup">&times;</button>
      </div>
      <div style="background:#ECFDF5;border:1px solid #A7F3D0;border-radius:12px;padding:12px 14px;margin-bottom:14px">
        <div class="tiny" style="color:#047857" id="fc-wd-approve-store"></div>
        <div class="strong mt-4" style="font-size:18px;color:#065F46" id="fc-wd-approve-amount"></div>
        <div class="small mt-4" style="color:#065F46" id="fc-wd-approve-dest"></div>
      </div>
      <form id="fc-wd-approve-form" method="POST" action="" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        <div class="field">
          <label class="label" for="fc-wd-proof-input">Bukti Transfer (Wajib · JPG/PNG/WEBP, maks 3 MB)</label>
          <input type="file" id="fc-wd-proof-input" name="transfer_proof" accept="image/jpeg,image/png,image/webp" required style="display:none">
          <label for="fc-wd-proof-input" class="fc-btn-upload btn--block">
            {{ icon('upload', 15) }} <span id="fc-wd-proof-text">Unggah Bukti Transfer</span>
          </label>
          <div id="fc-wd-proof-preview" class="mt-8" style="display:none">
            <img src="" alt="Pratinjau bukti transfer" style="max-height:150px;border-radius:10px;border:1px solid #E2E8F0;object-fit:cover">
          </div>
        </div>
        <div class="field mt-12">
          <label class="label" for="fc-wd-approve-note">Catatan Admin (Opsional)</label>
          <input class="input" id="fc-wd-approve-note" name="admin_note" type="text" maxlength="500" placeholder="Contoh: Transfer selesai via OVO / BI-FAST.">
        </div>
        <div class="row mt-16" style="justify-content:flex-end;gap:8px">
          <button type="button" class="fc-btn-secondary btn--sm" data-wd-modal-close>Batal</button>
          <button type="submit" class="fc-btn-success btn--sm">✓ Selesaikan Pencairan</button>
        </div>
      </form>
    </div>
  </div>

  {{-- Modal Reject --}}
  <div id="fc-wd-reject-modal" class="fc-promo-reject-modal" role="dialog" aria-modal="true" aria-labelledby="fc-wd-reject-title" aria-hidden="true">
    <div class="fc-promo-reject-modal__backdrop" data-wd-modal-close></div>
    <div class="fc-promo-reject-modal__card" style="max-width:480px">
      <div class="between" style="margin-bottom:10px">
        <h3 id="fc-wd-reject-title" style="margin:0;font-size:16px;font-weight:800;color:#0F172A">Tolak Permintaan Pencairan</h3>
        <button type="button" class="fc-meetup-close-btn" data-wd-modal-close aria-label="Tutup">&times;</button>
      </div>
      <p class="small muted" id="fc-wd-reject-desc" style="margin:0 0 14px;line-height:1.5"></p>
      <form id="fc-wd-reject-form" method="POST" action="">
        @csrf
        @method('PATCH')
        <div class="field">
          <label class="label" for="fc-wd-reject-reason">Alasan Penolakan (Wajib)</label>
          <textarea class="textarea" id="fc-wd-reject-reason" name="admin_note" rows="3" minlength="5" maxlength="500" required placeholder="Contoh: Nomor e-wallet sedang bermasalah, silakan perbarui data rekening."></textarea>
          <div class="hint">Saldo akan langsung kembali ke Saldo Tersedia penjual dan kuota mingguan tidak terpotong.</div>
        </div>
        <div class="row mt-16" style="justify-content:flex-end;gap:8px">
          <button type="button" class="fc-btn-secondary btn--sm" data-wd-modal-close>Batal</button>
          <button type="submit" class="fc-btn-danger btn--sm">Tolak Pencairan</button>
        </div>
      </form>
    </div>
  </div>

  {{-- Lightbox Bukti Transfer --}}
  <div class="fc-dsp-lightbox" id="fc-evidence-lightbox" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="fc-dsp-lightbox__backdrop" data-fc-lightbox-close></div>
    <div class="fc-dsp-lightbox__box">
      <button type="button" class="fc-dsp-lightbox__close" data-fc-lightbox-close aria-label="Tutup">×</button>
      <img id="fc-evidence-lightbox-img" src="" alt="Bukti transfer">
      <div id="fc-evidence-lightbox-cap" class="fc-dsp-lightbox__cap"></div>
    </div>
  </div>
@endpush

@push('scripts')
  <script>
    (function () {
      var approveModal = document.getElementById('fc-wd-approve-modal');
      var approveForm = document.getElementById('fc-wd-approve-form');
      var rejectModal = document.getElementById('fc-wd-reject-modal');
      var rejectForm = document.getElementById('fc-wd-reject-form');
      var proofInput = document.getElementById('fc-wd-proof-input');
      var proofText = document.getElementById('fc-wd-proof-text');
      var proofPreview = document.getElementById('fc-wd-proof-preview');
      var lb = document.getElementById('fc-evidence-lightbox');
      var lbImg = document.getElementById('fc-evidence-lightbox-img');
      var lbCap = document.getElementById('fc-evidence-lightbox-cap');

      function closeAll() {
        [approveModal, rejectModal, lb].forEach(function (m) {
          if (m) { m.classList.remove('is-open'); m.setAttribute('aria-hidden', 'true'); }
        });
        document.body.style.overflow = '';
      }

      if (proofInput && proofPreview) {
        proofInput.addEventListener('change', function () {
          var f = proofInput.files && proofInput.files[0];
          if (!f) {
            proofPreview.style.display = 'none';
            if (proofText) proofText.textContent = 'Unggah Bukti Transfer';
            return;
          }
          if (proofText) proofText.textContent = f.name;
          var img = proofPreview.querySelector('img');
          if (img) img.src = URL.createObjectURL(f);
          proofPreview.style.display = 'block';
        });
      }

      document.addEventListener('click', function (e) {
        var copyBtn = e.target.closest('[data-copy-text]');
        if (copyBtn) {
          var val = copyBtn.getAttribute('data-copy-text') || '';
          if (navigator.clipboard && val) {
            navigator.clipboard.writeText(val);
            var orig = copyBtn.innerHTML;
            copyBtn.textContent = '✓ Disalin';
            setTimeout(function () { copyBtn.innerHTML = orig; }, 1400);
          }
          return;
        }

        var appBtn = e.target.closest('[data-wd-approve-open]');
        if (appBtn && approveModal && approveForm) {
          approveForm.action = appBtn.getAttribute('data-action') || '';
          document.getElementById('fc-wd-approve-store').textContent = appBtn.getAttribute('data-store') || '';
          document.getElementById('fc-wd-approve-amount').textContent = appBtn.getAttribute('data-amount') || '';
          document.getElementById('fc-wd-approve-dest').textContent = appBtn.getAttribute('data-dest') || '';
          approveModal.classList.add('is-open');
          approveModal.setAttribute('aria-hidden', 'false');
          document.body.style.overflow = 'hidden';
          return;
        }

        var rejBtn = e.target.closest('[data-wd-reject-open]');
        if (rejBtn && rejectModal && rejectForm) {
          rejectForm.action = rejBtn.getAttribute('data-action') || '';
          document.getElementById('fc-wd-reject-desc').textContent = 'Menolak pencairan: ' + (rejBtn.getAttribute('data-label') || '');
          rejectModal.classList.add('is-open');
          rejectModal.setAttribute('aria-hidden', 'false');
          document.body.style.overflow = 'hidden';
          return;
        }

        var lbBtn = e.target.closest('[data-fc-lightbox-src]');
        if (lbBtn && lb && lbImg) {
          lbImg.src = lbBtn.getAttribute('data-fc-lightbox-src') || '';
          if (lbCap) lbCap.textContent = lbBtn.getAttribute('data-fc-lightbox-caption') || '';
          lb.classList.add('is-open');
          lb.setAttribute('aria-hidden', 'false');
          document.body.style.overflow = 'hidden';
          return;
        }

        if (e.target.closest('[data-wd-modal-close]') || e.target.closest('[data-fc-lightbox-close]')) {
          closeAll();
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeAll();
      });
    })();
  </script>
@endpush
