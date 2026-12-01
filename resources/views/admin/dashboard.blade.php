@extends('layouts.admin')
@section('title', 'Dashboard Admin — FoodieCampus')

@section('content')
  @php
    $actionCount = count($verify) + ($pendingBankCount ?? 0) + count($moderation) + count($disputes);
    $readyPayoutsCount = count(array_filter($payouts, fn ($p) => $p['status'] === 'Siap dicairkan'));
  @endphp

  <div class="page-head">
    <div><div class="eyebrow">Administrator</div><h1 class="page-title">Ringkasan platform</h1><p class="page-sub">Pantau pengguna, transaksi, rekening, dan moderasi konten</p></div>
    <div class="page-actions">
      <a class="btn btn--outline btn--sm" href="{{ route('admin.bank-verifications') }}">{{ icon('wallet', 16) }} Rekening ({{ $pendingBankCount ?? 0 }})</a>
      <a class="btn btn--sm" href="{{ route('admin.verify') }}">{{ icon('shield', 16) }} Verifikasi ({{ count($verify) }})</a>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat">
      <div class="stat__label">Total pengguna</div>
      <div class="stat__value">{{ number_format($totalUsers ?? 0, 0, ',', '.') }}</div>
      <div class="stat__trend">{{ $newUsersThisMonth ?? 0 }} baru bulan ini</div>
    </div>
    <div class="stat">
      <div class="stat__label">Toko terdaftar</div>
      <div class="stat__value">{{ number_format($activeSellers ?? 0, 0, ',', '.') }}</div>
      <div class="stat__trend">{{ $newStoresThisMonth ?? 0 }} toko baru bulan ini</div>
    </div>
    <div class="stat">
      <div class="stat__label">GMV bulan ini</div>
      <div class="stat__value">{{ rp($gmvThisMonth ?? 0) }}</div>
      <div class="stat__trend">Pesanan aktif &amp; selesai</div>
    </div>
    <div class="stat">
      <div class="stat__label">Total transaksi</div>
      <div class="stat__value">{{ number_format($totalTransactions ?? 0, 0, ',', '.') }}</div>
      <div class="stat__trend">{{ $completedTransactions ?? 0 }} selesai</div>
    </div>
  </div>

  <div class="split mt-16">
    <div class="card">
      <div class="card-head"><h3>Aktivitas transaksi</h3><span class="badge badge--gray">7 hari terakhir</span></div>
      <div class="card-body">
        @if (($weeklyTxCount ?? 0) > 0)
          <div class="bars">
            @foreach ($chart as [$d, $h, $cnt, $isToday])
              <div class="bar" title="{{ $d }}: {{ $cnt }} transaksi">
                <div class="bar__fill {{ $isToday ? '' : 'soft' }}" style="height:{{ $h }}%"></div>
                <span class="bar__label">{{ $d }}</span>
              </div>
            @endforeach
          </div>
          <div class="between mt-16">
            <span class="small muted">{{ $weeklyTxCount }} transaksi dalam 7 hari</span>
            <span class="small"><b>{{ rp($weeklyGmv ?? 0) }}</b> GMV</span>
          </div>
        @else
          <div class="empty" style="padding:28px 16px">
            <div class="small muted">Belum ada data transaksi dalam 7 hari terakhir.</div>
          </div>
        @endif
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3>Perlu tindakan</h3><span class="badge badge--wait">{{ $actionCount }}</span></div>
      <div class="card-body"><div class="list">
        <div class="list-item" style="cursor:pointer" data-href="{{ route('admin.verify') }}"><div class="list-item__icon">{{ icon('shield', 16) }}</div><div class="grow"><div class="list-item__title">Verifikasi akun penjual</div><div class="list-item__sub">{{ count($verify) }} pengguna menunggu</div></div>{{ icon('chevron', 16) }}</div>
        <div class="list-item" style="cursor:pointer" data-href="{{ route('admin.bank-verifications') }}"><div class="list-item__icon">{{ icon('wallet', 16) }}</div><div class="grow"><div class="list-item__title">Verifikasi rekening</div><div class="list-item__sub">{{ $pendingBankCount ?? 0 }} rekening menunggu</div></div>{{ icon('chevron', 16) }}</div>
        <div class="list-item" style="cursor:pointer" data-href="{{ route('admin.moderation') }}"><div class="list-item__icon">{{ icon('box', 16) }}</div><div class="grow"><div class="list-item__title">Moderasi produk</div><div class="list-item__sub">{{ count($moderation) }} produk baru</div></div>{{ icon('chevron', 16) }}</div>
        <div class="list-item" style="cursor:pointer" data-href="{{ route('admin.disputes') }}"><div class="list-item__icon">{{ icon('alert', 16) }}</div><div class="grow"><div class="list-item__title">Sengketa transaksi</div><div class="list-item__sub">{{ count($disputes) }} laporan terbuka</div></div>{{ icon('chevron', 16) }}</div>
        <div class="list-item" style="cursor:pointer" data-href="{{ route('admin.payouts') }}"><div class="list-item__icon">{{ icon('wallet', 16) }}</div><div class="grow"><div class="list-item__title">Pencairan dana</div><div class="list-item__sub">{{ $readyPayoutsCount }} toko siap dicairkan</div></div>{{ icon('chevron', 16) }}</div>
      </div></div>
    </div>
  </div>

  <div class="section">
    <div class="section-head"><h2 class="section-title">Transaksi terbaru</h2><a class="link" href="{{ route('admin.transactions') }}">Lihat semua {{ icon('chevron', 13) }}</a></div>
    <div class="card"><div class="table-wrap"><table class="table">
      <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Metode</th><th>Status</th><th class="num">Total</th><th class="num">Aksi</th></tr></thead>
      <tbody>
        @forelse ($orders as $o)
          <tr>
            <td class="cell-main">{{ $o['id'] }}</td><td>{{ $o['buyer'] }}</td><td><span class="badge badge--gray">{{ $o['method'] }}</span></td>
            <td>{{ status_badge($o['status']) }}</td><td class="num">{{ rp(order_total($o)) }}</td>
            <td class="num"><a class="btn btn--outline btn--sm" href="{{ route('admin.order', $o['id']) }}">Detail</a></td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="center muted" style="padding:28px 16px">Belum ada data transaksi.</td>
          </tr>
        @endforelse
      </tbody>
    </table></div></div>
  </div>

  @if (count($disputes) > 0)
    <div class="alert alert--warn mt-16">{{ icon('alert', 15) }}<span><b>{{ count($disputes) }} laporan sengketa</b> menunggu mediasi. Selesaikan sebelum 3×24 jam agar dana penjual tidak tertahan lebih lama.</span></div>
  @endif
@endsection
