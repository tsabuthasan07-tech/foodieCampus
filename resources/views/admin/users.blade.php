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
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Pengguna</th><th>Email</th><th>Role</th><th>Status &amp; Strike</th></tr></thead>
      <tbody>
        @foreach ($users as $u)
          @php $active = $u['status'] === 'Aktif'; @endphp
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
          </tr>
        @endforeach
      </tbody>
    </table></div>
  </div>
@endsection
