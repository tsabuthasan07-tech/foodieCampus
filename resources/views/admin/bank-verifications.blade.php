@extends('layouts.admin')
@section('title', 'Verifikasi Rekening Penjual — FoodieCampus')

@section('content')
  <div class="page-head">
    <div>
      <div class="eyebrow">Keuangan &amp; Keamanan</div>
      <h1 class="page-title">Verifikasi Rekening Penjual</h1>
      <p class="page-sub">Cocokkan nama pemilik rekening (Atas Nama) dengan identitas asli penjual sebelum menyetujui pencairan dana.</p>
    </div>
    <span class="badge badge--wait">{{ $counts['pending'] }} menunggu</span>
  </div>

  @if ($errors->any())
    <div class="alert alert--red" style="margin-bottom:16px">
      {{ icon('alert', 16) }}
      <span>{{ $errors->first() }}</span>
    </div>
  @endif

  {{-- Filter Pills --}}
  <div class="chips" style="margin-bottom:16px">
    <a class="chip {{ $filter === 'pending' ? 'active' : '' }}" href="{{ route('admin.bank-verifications', ['status' => 'pending']) }}">
      Menunggu ({{ $counts['pending'] }})
    </a>
    <a class="chip {{ $filter === 'verified' ? 'active' : '' }}" href="{{ route('admin.bank-verifications', ['status' => 'verified']) }}">
      Terverifikasi ({{ $counts['verified'] }})
    </a>
    <a class="chip {{ $filter === 'rejected' ? 'active' : '' }}" href="{{ route('admin.bank-verifications', ['status' => 'rejected']) }}">
      Ditolak ({{ $counts['rejected'] }})
    </a>
    <a class="chip {{ $filter === 'all' ? 'active' : '' }}" href="{{ route('admin.bank-verifications', ['status' => 'all']) }}">
      Semua ({{ $counts['all'] }})
    </a>
  </div>

  @if ($stores->isEmpty())
    <div class="card">
      <div class="empty">
        <div class="empty__icon" style="background:var(--green-50);color:var(--green)">{{ icon('check', 26) }}</div>
        <h3>Tidak ada pengajuan rekening</h3>
        <p>Belum ada data rekening pencairan pada filter ini.</p>
      </div>
    </div>
  @else
    <div class="card" style="overflow:hidden">
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Toko &amp; Penjual</th>
              <th>Bank / E-Wallet</th>
              <th>Nomor Rekening / HP</th>
              <th>Atas Nama</th>
              <th>Status</th>
              <th style="text-align:right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($stores as $st)
              @php
                $isEw = \App\Models\Store::isEwallet($st->bank_name);
                $status = $st->bank_verification_status ?? 'unsubmitted';
              @endphp
              <tr>
                <td>
                  <div class="strong">{{ $st->name }}</div>
                  <div class="tiny muted">{{ $st->user?->name ?? 'Penjual' }}</div>
                  <div class="tiny muted">{{ $st->user?->email ?? '—' }}</div>
                </td>
                <td>
                  <span class="fc-provider-badge {{ $isEw ? 'is-ewallet' : 'is-bank' }}">
                    {{ $st->bank_name ?: '—' }}
                  </span>
                  <div class="tiny muted mt-4">{{ $isEw ? 'E-Wallet' : 'Bank' }}</div>
                </td>
                <td>
                  <strong style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px">{{ $st->bank_account_number ?: '—' }}</strong>
                </td>
                <td>
                  <div class="strong">{{ $st->bank_account_holder ?: '—' }}</div>
                  @if ($status === 'rejected' && $st->bank_rejection_reason)
                    <div class="tiny" style="color:#DC2626;margin-top:4px">Alasan: {{ $st->bank_rejection_reason }}</div>
                  @elseif ($status === 'verified' && $st->bank_verified_at)
                    <div class="tiny muted mt-4">Diverifikasi {{ $st->bank_verified_at->format('d M Y, H:i') }}</div>
                  @endif
                </td>
                <td>
                  <span class="fc-bank-chip fc-bank-chip--{{ $status }}">
                    @if ($status === 'verified')
                      ✓ Terverifikasi
                    @elseif ($status === 'pending')
                      ● Menunggu
                    @elseif ($status === 'rejected')
                      ✕ Ditolak
                    @else
                      Belum Diisi
                    @endif
                  </span>
                </td>
                <td style="text-align:right">
                  <div class="row" style="justify-content:flex-end;gap:6px;flex-wrap:nowrap">
                    @if ($status !== 'verified')
                      <form method="POST" action="{{ route('admin.bank-verifications.approve', $st->id) }}" style="display:inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="fc-btn-success btn--sm">✓ Setujui</button>
                      </form>
                    @endif
                    @if ($status !== 'rejected')
                      <button type="button"
                              class="fc-btn-danger-soft btn--sm fc-btn-reject-open"
                              data-reject-open
                              data-store-name="{{ $st->name }}"
                              data-store-bank="{{ $st->bank_name }} · {{ $st->bank_account_number }} (a.n. {{ $st->bank_account_holder }})"
                              data-action="{{ route('admin.bank-verifications.reject', $st->id) }}">
                        ✕ Tolak
                      </button>
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif
@endsection

@push('modals')
  <div id="fc-bank-reject-modal" class="fc-reject-modal-backdrop" hidden>
    <div class="fc-reject-modal-card" role="dialog" aria-modal="true" aria-labelledby="fc-reject-modal-title">
      <div class="between" style="margin-bottom:10px">
        <h3 id="fc-reject-modal-title" style="margin:0;font-size:16px;font-weight:800;color:#0F172A">Tolak Verifikasi Rekening</h3>
        <button type="button" class="fc-meetup-close-btn" id="fc-reject-modal-close" aria-label="Tutup">&times;</button>
      </div>
      <p class="small muted" id="fc-reject-modal-desc" style="margin:0 0 14px;line-height:1.5"></p>
      <form id="fc-reject-modal-form" method="POST" action="">
        @csrf
        @method('PATCH')
        <div class="field">
          <label class="label" for="fc-reject-reason-input">Alasan Penolakan (Wajib)</label>
          <textarea class="textarea" id="fc-reject-reason-input" name="bank_rejection_reason" rows="3" minlength="5" maxlength="255" required placeholder="Contoh: Nama pemilik rekening tidak sesuai dengan nama akun penjual / nomor rekening tidak valid."></textarea>
          <div class="hint">Alasan ini akan dikirim ke penjual lewat notifikasi dan email agar dapat segera diperbaiki.</div>
        </div>
        <div class="row mt-16" style="justify-content:flex-end;gap:8px">
          <button type="button" class="fc-btn-secondary btn--sm" id="fc-reject-modal-cancel">Batal</button>
          <button type="submit" class="fc-btn-danger btn--sm">✕ Tolak Pengajuan</button>
        </div>
      </form>
    </div>
  </div>
@endpush

@push('scripts')
<script>
  (function () {
    var modal = document.getElementById('fc-bank-reject-modal');
    var form = document.getElementById('fc-reject-modal-form');
    var desc = document.getElementById('fc-reject-modal-desc');
    var reasonInput = document.getElementById('fc-reject-reason-input');
    var closeBtn = document.getElementById('fc-reject-modal-close');
    var cancelBtn = document.getElementById('fc-reject-modal-cancel');

    if (!modal || !form) return;

    function openModal(action, storeName, storeBank) {
      form.action = action;
      if (desc) {
        desc.innerHTML = 'Menolak pengajuan rekening toko <b>' + storeName.replace(/</g, '&lt;') + '</b><br><span class="tiny muted">' + storeBank.replace(/</g, '&lt;') + '</span>';
      }
      if (reasonInput) reasonInput.value = '';
      modal.hidden = false;
      document.body.style.overflow = 'hidden';
      if (reasonInput) setTimeout(function () { reasonInput.focus(); }, 40);
    }

    function closeModal() {
      modal.hidden = true;
      document.body.style.overflow = '';
    }

    document.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-reject-open]');
      if (!btn) return;
      openModal(
        btn.getAttribute('data-action') || '',
        btn.getAttribute('data-store-name') || 'Toko',
        btn.getAttribute('data-store-bank') || ''
      );
    });

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
      if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !modal.hidden) closeModal();
    });
  })();
</script>
@endpush
