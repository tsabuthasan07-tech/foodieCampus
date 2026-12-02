@extends('layouts.admin')
@section('title', 'Pengguna & Verifikasi Penjual — FoodieCampus')

@section('content')
  <div class="page-head">
    <div>
      <div class="eyebrow">Pengguna &amp; Verifikasi</div>
      <h1 class="page-title">Manajemen pengguna</h1>
      <p class="page-sub">Verifikasi pengajuan penjual beremail kampus (.ac.id) serta kelola akun pengguna.</p>
    </div>
    <span class="badge badge--gray">{{ count($users) }} akun</span>
  </div>

  {{-- Daftar Pengajuan Penjual Menunggu Verifikasi (Kartu Vertikal, Tanpa Scroll Horizontal) --}}
  <div class="between wrap" style="margin-bottom:12px">
    <h3 style="font-size:16px;font-weight:800">Pengajuan Penjual Menunggu Verifikasi</h3>
    <span class="badge {{ count($pendingSellers) ? 'badge--wait' : 'badge--done' }}">{{ count($pendingSellers) }} pending</span>
  </div>

  @if (count($pendingSellers))
    @include('admin.partials.verify-cards', ['items' => $pendingSellers])
  @else
    <div class="card card--pad">
      <div class="small muted">Tidak ada pengajuan penjual baru yang menunggu verifikasi saat ini.</div>
    </div>
  @endif

  {{-- Seluruh Daftar Pengguna --}}
  <div class="card mt-16">
    <div class="card-head"><h3>Semua Pengguna Terdaftar</h3><span class="small muted">{{ count($users) }} total</span></div>
    <div class="table-wrap fc-table-scroll"><table class="table">
      <thead><tr><th>Pengguna</th><th>Email</th><th>Role</th><th>Status &amp; Strike</th><th style="text-align:right">Aksi</th></tr></thead>
      <tbody>
        @foreach ($users as $u)
          @php
            $active = $u['status'] === 'Aktif';
            $isAdminRow = ($u['role_raw'] ?? '') === 'admin';
          @endphp
          <tr>
            <td>
              <div class="row">
                <div class="avatar avatar--sm" style="background:linear-gradient(135deg,#7c5cff,#a78bfa)">{{ mb_substr($u['name'], 0, 1) }}</div>
                <div>
                  <div class="cell-main">{{ $u['name'] }}</div>
                  <div class="tiny muted">{{ '@'.$u['username'] }}{{ ! empty($u['store_name']) ? ' · '.$u['store_name'] : '' }}</div>
                </div>
              </div>
            </td>
            <td class="cell-sub">
              <div>{{ $u['email'] }}</div>
              @if (! empty($u['campus_email']) && $u['campus_email'] !== $u['email'])
                <div class="tiny muted">Kampus: {{ $u['campus_email'] }}</div>
              @endif
            </td>
            <td><span class="badge {{ $u['role'] === 'Penjual' ? 'badge--ready' : ($u['role'] === 'Admin' ? 'badge--done' : 'badge--gray') }}">{{ $u['role'] }}</span></td>
            <td>
              <span class="badge {{ $active ? 'badge--done' : ($u['status'] === 'Pengajuan Penjual' ? 'badge--wait' : 'badge--cancel') }}">{{ $u['status'] }}</span>
              @if (($u['strike_count'] ?? 0) > 0)
                <span class="tiny muted" style="margin-left:6px">Strike: {{ $u['strike_count'] }}</span>
              @endif
            </td>
            <td style="text-align:right;white-space:nowrap">
              @if (! $isAdminRow)
                <button
                  type="button"
                  class="fc-btn-danger-soft btn--sm"
                  data-delete-user-btn
                  data-user-name="{{ $u['name'] }}"
                  data-user-email="{{ $u['email'] }}"
                  data-delete-url="{{ route('admin.users.destroy', $u['id']) }}">
                  {{ icon('trash', 13) }} Hapus Akun
                </button>
              @else
                <span class="tiny muted">—</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
  </div>
@endsection

@push('modals')
  <div id="fc-delete-user-modal" class="fc-confirm-modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="fc-delete-user-title">
    <div class="fc-confirm-modal">
      <div class="fc-confirm-modal__head">
        <div class="fc-confirm-modal__icon" aria-hidden="true">{{ icon('trash', 20) }}</div>
        <div>
          <h3 id="fc-delete-user-title" class="fc-confirm-modal__title">Hapus Akun Pengguna?</h3>
          <p class="tiny muted" style="margin:2px 0 0">Tindakan ini bersifat permanen untuk akun terkait.</p>
        </div>
      </div>

      <div class="fc-confirm-modal__target">
        <div class="strong" id="fc-delete-user-name">—</div>
        <div class="small muted" id="fc-delete-user-email">—</div>
      </div>

      <p class="fc-confirm-modal__desc">
        Data pribadi pengguna akan dianonimkan, produk toko akan dinonaktifkan, dan tindakan ini tidak dapat dibatalkan. Riwayat transaksi tetap disimpan untuk kebutuhan arsip.
      </p>

      <form id="fc-delete-user-form" method="POST" action="">
        @csrf
        @method('DELETE')
        <div class="fc-confirm-modal__actions">
          <button type="button" class="fc-btn-secondary" id="fc-delete-user-cancel">Batal</button>
          <button type="submit" class="fc-btn-danger-soft">{{ icon('trash', 14) }} Ya, Hapus Akun</button>
        </div>
      </form>
    </div>
  </div>
@endpush

@push('scripts')
  <script>
    (function () {
      var modal = document.getElementById('fc-delete-user-modal');
      var form = document.getElementById('fc-delete-user-form');
      var nameEl = document.getElementById('fc-delete-user-name');
      var emailEl = document.getElementById('fc-delete-user-email');
      var cancelBtn = document.getElementById('fc-delete-user-cancel');
      if (!modal || !form) return;

      function openModal(name, email, url) {
        nameEl.textContent = name || 'Pengguna';
        emailEl.textContent = email || '—';
        form.setAttribute('action', url || '');
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
      }

      function closeModal() {
        modal.hidden = true;
        document.body.style.overflow = '';
      }

      document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-delete-user-btn]');
        if (btn) {
          openModal(
            btn.getAttribute('data-user-name'),
            btn.getAttribute('data-user-email'),
            btn.getAttribute('data-delete-url')
          );
          return;
        }
        if (e.target === modal) {
          closeModal();
        }
      });

      if (cancelBtn) {
        cancelBtn.addEventListener('click', closeModal);
      }

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) {
          closeModal();
        }
      });
    })();
  </script>
@endpush
