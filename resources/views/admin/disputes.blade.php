@extends('layouts.admin')
@section('title', 'Sengketa & Strike — FoodieCampus')

@section('content')
  @php
    $tab = $tab ?? 'disputes';
    $strikeFilter = $strikeFilter ?? 'all';
    $strikeCounts = $strikeCounts ?? ['all' => 0, 'suspended' => 0, 'cod_locked' => 0, 'buyer' => 0, 'seller' => 0];
    $strikeRecords = $strikeRecords ?? [];
  @endphp

  <div class="page-head">
    <div>
      <div class="eyebrow">Mediasi, Audit &amp; Sanksi</div>
      <h1 class="page-title">Sengketa &amp; Strike</h1>
      <p class="page-sub">Tinjau bukti 3-lapis sengketa serta kelola status strike, kunci COD, dan pembekuan akun/toko.</p>
    </div>
    <span class="badge badge--cancel">{{ $openCount }} menunggu tinjauan</span>
  </div>

  {{-- Switcher Tab Utama --}}
  <div class="tabs mt-12" style="margin-bottom:18px">
    <a class="tab {{ $tab === 'disputes' ? 'active' : '' }}" href="{{ route('admin.disputes', ['tab' => 'disputes']) }}">
      Tiket Sengketa ({{ $allCount }})
    </a>
    <a class="tab {{ $tab === 'strikes' ? 'active' : '' }}" href="{{ route('admin.disputes', ['tab' => 'strikes']) }}">
      Manajemen Strike &amp; Pembekuan ({{ $strikeCounts['all'] }})
    </a>
  </div>

  @if ($tab === 'disputes')
    <div class="stat-grid">
      <div class="stat">
        <div class="stat__label">Menunggu Tinjauan</div>
        <div class="stat__value" style="color:var(--brand)">{{ $openCount }}</div>
        <div class="stat__trend" style="color:var(--muted)">Dana escrow dibekukan</div>
      </div>
      <div class="stat">
        <div class="stat__label">Selesai</div>
        <div class="stat__value" style="color:var(--green)">{{ $resolvedCount }}</div>
        <div class="stat__trend" style="color:var(--muted)">Sudah diputuskan admin</div>
      </div>
      <div class="stat">
        <div class="stat__label">Total Strike Diberikan</div>
        <div class="stat__value" style="color:var(--red)">{{ $totalStrikes }}</div>
        <div class="stat__trend" style="color:var(--muted)">Dari hasil mediasi sengketa</div>
      </div>
    </div>

    <div class="fc-filter-bar mt-20" style="margin-top:20px;margin-bottom:20px">
      <a href="{{ route('admin.disputes', ['tab' => 'disputes', 'filter' => 'open']) }}" class="fc-filter-pill {{ $filter === 'open' ? 'is-active' : '' }}">
        <span>Menunggu Tinjauan</span>
        <span class="fc-filter-pill__count">{{ $openCount }}</span>
      </a>
      <a href="{{ route('admin.disputes', ['tab' => 'disputes', 'filter' => 'resolved']) }}" class="fc-filter-pill {{ $filter === 'resolved' ? 'is-active' : '' }}">
        <span>Selesai</span>
        <span class="fc-filter-pill__count">{{ $resolvedCount }}</span>
      </a>
      <a href="{{ route('admin.disputes', ['tab' => 'disputes', 'filter' => 'all']) }}" class="fc-filter-pill {{ $filter === 'all' ? 'is-active' : '' }}">
        <span>Semua</span>
        <span class="fc-filter-pill__count">{{ $allCount }}</span>
      </a>
    </div>

    @if (count($disputes))
      <div class="stack">
        @foreach ($disputes as $d)
          @php
            $pillClass = match ($d['status_tone'] ?? 'amber') {
                'green' => 'fc-dsp-pill--green',
                'blue' => 'fc-dsp-pill--blue',
                'gray' => 'fc-dsp-pill--gray',
                default => 'fc-dsp-pill--amber',
            };
          @endphp
          <div class="card card--pad">
            <div class="between wrap" style="gap:10px">
              <div class="row" style="gap:12px">
                <div class="list-item__icon" style="background:{{ $d['status'] === 'open' ? 'var(--red-50)' : '#f3f4f6' }};color:{{ $d['status'] === 'open' ? 'var(--red)' : 'var(--muted)' }}">
                  {{ icon('alert', 17) }}
                </div>
                <div>
                  <div class="row wrap" style="gap:8px;align-items:center">
                    <span class="strong">{{ $d['ticket_code'] }}</span>
                    <span class="tiny muted">·</span>
                    <span class="small strong">{{ $d['order'] }}</span>
                    <span class="tiny muted">· {{ rp($d['amount']) }}</span>
                  </div>
                  <div class="tiny muted mt-4">
                    Pelapor: <b>{{ $d['reporter_name'] }}</b> ({{ $d['reporter_role_label'] }})
                    &nbsp;vs&nbsp;
                    Terlapor: <b>{{ $d['reported_name'] }}</b>
                    &nbsp;· {{ $d['created_at'] }}
                  </div>
                </div>
              </div>
              <div class="row wrap" style="gap:8px;align-items:center">
                @if ($d['strike_applied'])
                  <span class="badge badge--cancel">+1 Strike</span>
                @endif
                <span class="fc-dsp-pill {{ $pillClass }}">{{ $d['status_label'] }}</span>
              </div>
            </div>

            <div class="fc-dsp-preview mt-12">
              <div class="tiny strong" style="color:var(--text)">{{ $d['category'] }}</div>
              <div class="small muted mt-4">{{ \Illuminate\Support\Str::limit($d['description'], 180) }}</div>
            </div>

            <div class="between wrap mt-16" style="gap:10px">
              <div class="row wrap" style="gap:8px">
                @if (! empty($d['evidence_url']))
                  <span class="badge badge--gray">{{ icon('eye', 12) }} Ada bukti foto</span>
                @endif
                <span class="tiny muted">Pembeli: {{ $d['buyer_name'] }} (Strike: {{ $d['buyer_strike_count'] }}/3)</span>
              </div>
              <div class="row wrap" style="gap:8px">
                <a class="fc-btn-secondary btn--sm" href="{{ route('admin.order', $d['order']) }}">{{ icon('receipt', 13) }} Detail Order</a>
                <a class="fc-btn-primary btn--sm" href="{{ route('admin.disputes.show', $d['id']) }}">{{ icon('shield', 13) }} Buka Audit 3-Lapis</a>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @else
      <div class="card">
        <div class="empty">
          <div class="empty__icon" style="background:var(--green-50);color:var(--green)">{{ icon('check', 26) }}</div>
          <h3>Belum ada tiket sengketa</h3>
          <p>{{ $filter === 'open' ? 'Tidak ada laporan yang menunggu tinjauan saat ini.' : 'Belum ada data laporan untuk filter yang dipilih.' }}</p>
        </div>
      </div>
    @endif

    <div class="alert alert--warn mt-16">{{ icon('shield', 15) }}<span>Dana escrow pesanan yang dilaporkan dibekukan otomatis sampai sengketa diputuskan. Setiap keputusan tercatat permanen pada Log Audit.</span></div>
  @else
    {{-- TAB 2: MANAJEMEN STRIKE & PEMBEKUAN --}}
    <div class="fc-promo-filter-bar">
      <a class="fc-promo-filter-pill {{ $strikeFilter === 'all' ? 'is-active' : '' }}" href="{{ route('admin.disputes', ['tab' => 'strikes', 'strike_filter' => 'all']) }}">
        <span>Semua Terdampak</span><span class="fc-promo-filter-pill__count">{{ $strikeCounts['all'] }}</span>
      </a>
      <a class="fc-promo-filter-pill {{ $strikeFilter === 'suspended' ? 'is-active' : '' }}" href="{{ route('admin.disputes', ['tab' => 'strikes', 'strike_filter' => 'suspended']) }}">
        <span>Sedang Dibekukan</span><span class="fc-promo-filter-pill__count">{{ $strikeCounts['suspended'] }}</span>
      </a>
      <a class="fc-promo-filter-pill {{ $strikeFilter === 'cod_locked' ? 'is-active' : '' }}" href="{{ route('admin.disputes', ['tab' => 'strikes', 'strike_filter' => 'cod_locked']) }}">
        <span>COD Terkunci</span><span class="fc-promo-filter-pill__count">{{ $strikeCounts['cod_locked'] }}</span>
      </a>
      <a class="fc-promo-filter-pill {{ $strikeFilter === 'buyer' ? 'is-active' : '' }}" href="{{ route('admin.disputes', ['tab' => 'strikes', 'strike_filter' => 'buyer']) }}">
        <span>Pembeli</span><span class="fc-promo-filter-pill__count">{{ $strikeCounts['buyer'] }}</span>
      </a>
      <a class="fc-promo-filter-pill {{ $strikeFilter === 'seller' ? 'is-active' : '' }}" href="{{ route('admin.disputes', ['tab' => 'strikes', 'strike_filter' => 'seller']) }}">
        <span>Penjual</span><span class="fc-promo-filter-pill__count">{{ $strikeCounts['seller'] }}</span>
      </a>
    </div>

    @if (count($strikeRecords))
      <div class="fc-promo-approval-list">
        @foreach ($strikeRecords as $rec)
          <article class="fc-promo-card">
            <div class="fc-promo-card__head">
              <div>
                <div class="row wrap" style="gap:8px;align-items:center">
                  <strong style="font-size:1rem;color:#0F172A">{{ $rec['name'] }}</strong>
                  <span class="badge badge--gray">{{ $rec['role_label'] }}</span>
                  <span class="badge {{ $rec['strike_count'] >= 3 ? 'badge--cancel' : ($rec['strike_count'] >= 2 ? 'badge--wait' : 'badge--gray') }}">
                    Strike {{ $rec['strike_count'] }}/3
                  </span>
                </div>
                <div class="row wrap mt-8" style="gap:8px">
                  @if ($rec['is_cod_locked'])
                    <span class="fc-promo-status-pill fc-promo-status-pill--amber">
                      <span class="fc-promo-status-pill__dot"></span>{{ $rec['cod_lock_label'] }}
                    </span>
                  @endif
                  @if ($rec['is_suspended'])
                    <span class="fc-promo-status-pill fc-promo-status-pill--red">
                      <span class="fc-promo-status-pill__dot"></span>{{ $rec['suspension_label'] }}
                    </span>
                  @endif
                </div>
                @if (! empty($rec['reason']))
                  <div class="fc-promo-card__tagline mt-10">
                    <strong>Alasan Terakhir:</strong> {{ $rec['reason'] }}
                  </div>
                @endif
              </div>
            </div>

            <div class="fc-promo-card__foot">
              <div class="tiny muted">Setiap tindakan pemulihan tercatat di <code>strike_audit_logs</code> &amp; mengirim notifikasi.</div>
              <div class="fc-promo-card__actions">
                @if ($rec['target_type'] === 'buyer' && $rec['is_cod_locked'])
                  <form method="POST" action="{{ route('admin.strikes.unlock-cod', $rec['user_id']) }}" style="display:contents">
                    @csrf
                    <button type="submit" class="fc-btn-primary-soft fc-promo-act-btn">Buka Kunci COD</button>
                  </form>
                @endif

                @if ($rec['is_suspended'])
                  <form method="POST" action="{{ route('admin.strikes.unsuspend', $rec['user_id']) }}" style="display:contents">
                    @csrf
                    <input type="hidden" name="target_type" value="{{ $rec['target_type'] }}">
                    <button type="submit" class="fc-btn-success fc-promo-act-btn">Aktifkan Kembali</button>
                  </form>
                @endif

                <button type="button"
                        class="fc-btn-secondary fc-promo-act-btn"
                        data-strike-reset-open
                        data-action="{{ route('admin.strikes.reset', $rec['user_id']) }}"
                        data-target-type="{{ $rec['target_type'] }}"
                        data-label="{{ $rec['name'] }} ({{ $rec['role_label'] }} · saat ini {{ $rec['strike_count'] }}/3)"
                        data-next-level="{{ max(0, $rec['strike_count'] - 1) }}">
                  Kurangi / Reset Strike
                </button>
              </div>
            </div>
          </article>
        @endforeach
      </div>
    @else
      <div class="card">
        <div class="empty">
          <div class="empty__icon" style="background:var(--green-50);color:var(--green)">{{ icon('check', 26) }}</div>
          <h3>Tidak ada akun atau toko terdampak</h3>
          <p>Semua pengguna dan toko pada filter ini dalam kondisi aktif bersih.</p>
        </div>
      </div>
    @endif
  @endif
@endsection

@push('modals')
  <div id="fc-strike-reset-modal" class="fc-promo-reject-modal" role="dialog" aria-modal="true" aria-labelledby="fc-strike-reset-title" aria-hidden="true">
    <div class="fc-promo-reject-modal__backdrop" data-strike-reset-close></div>
    <div class="fc-promo-reject-modal__card">
      <div class="between" style="margin-bottom:10px">
        <h3 id="fc-strike-reset-title" style="margin:0;font-size:16px;font-weight:800;color:#0F172A">Kurangi / Reset Strike</h3>
        <button type="button" class="fc-meetup-close-btn" data-strike-reset-close aria-label="Tutup">&times;</button>
      </div>
      <p class="small muted" id="fc-strike-reset-desc" style="margin:0 0 14px;line-height:1.5"></p>
      <form id="fc-strike-reset-form" method="POST" action="">
        @csrf
        <input type="hidden" name="target_type" id="fc-strike-reset-target" value="buyer">
        <div class="field">
          <label class="label" for="fc-strike-new-level">Atur Jumlah Strike Baru</label>
          <select class="input" id="fc-strike-new-level" name="new_level">
            <option value="0">Reset ke 0/3 (Bersihkan semua sanksi &amp; kunci)</option>
            <option value="1">Kurangi ke 1/3</option>
            <option value="2">Kurangi ke 2/3</option>
          </select>
        </div>
        <div class="field mt-12">
          <label class="label" for="fc-strike-reset-reason">Catatan Admin (Wajib)</label>
          <textarea class="textarea" id="fc-strike-reset-reason" name="reason" rows="3" minlength="5" maxlength="500" required placeholder="Contoh: Banding diterima setelah klarifikasi bukti obrolan."></textarea>
        </div>
        <div class="row mt-16" style="justify-content:flex-end;gap:8px">
          <button type="button" class="fc-btn-secondary btn--sm" data-strike-reset-close>Batal</button>
          <button type="submit" class="fc-btn-primary btn--sm">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
@endpush

@push('scripts')
  <script>
    (function () {
      var modal = document.getElementById('fc-strike-reset-modal');
      var form = document.getElementById('fc-strike-reset-form');
      var desc = document.getElementById('fc-strike-reset-desc');
      var targetInput = document.getElementById('fc-strike-reset-target');
      var levelSelect = document.getElementById('fc-strike-new-level');
      var reasonInput = document.getElementById('fc-strike-reset-reason');
      if (!modal || !form) return;

      function openModal(btn) {
        form.action = btn.getAttribute('data-action') || '';
        if (targetInput) targetInput.value = btn.getAttribute('data-target-type') || 'buyer';
        if (levelSelect) levelSelect.value = btn.getAttribute('data-next-level') || '0';
        if (desc) desc.textContent = 'Penyesuaian strike untuk: ' + (btn.getAttribute('data-label') || '');
        if (reasonInput) reasonInput.value = '';
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
      }
      function closeModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
      }

      document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-strike-reset-open]');
        if (btn) { openModal(btn); return; }
        if (e.target.closest('[data-strike-reset-close]')) closeModal();
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
      });
    })();
  </script>
@endpush
