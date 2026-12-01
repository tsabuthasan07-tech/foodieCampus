@extends('layouts.admin')
@section('title', 'Transaksi — FoodieCampus')

@section('content')
  <div class="page-head">
    <div><div class="eyebrow">Keuangan</div><h1 class="page-title">Transaksi</h1><p class="page-sub">Pantau status pesanan dan pembayaran secara terpisah.</p></div>
  </div>
  <div class="stat-grid">
    <div class="stat"><div class="stat__label">Total transaksi</div><div class="stat__value">{{ count($orders) }}</div><div class="stat__trend" style="color:var(--muted)">Semua transaksi tercatat</div></div>
    <div class="stat"><div class="stat__label">Nilai transaksi</div><div class="stat__value">{{ rp($gmv) }}</div><div class="stat__trend" style="color:var(--muted)">Termasuk biaya layanan</div></div>
    <div class="stat"><div class="stat__label">Dana ditahan</div><div class="stat__value">{{ rp($held) }}</div><div class="stat__trend" style="color:var(--muted)">Escrow aktif</div></div>
    <div class="stat"><div class="stat__label">Sengketa</div><div class="stat__value">{{ $disputeCount }}</div><div class="stat__trend {{ $disputeCount > 0 ? 'down' : '' }}" style="{{ $disputeCount === 0 ? 'color:var(--muted)' : '' }}">{{ $disputeCount > 0 ? 'Perlu mediasi' : 'Tidak ada sengketa' }}</div></div>
  </div>
  <div class="card mt-16"><div class="table-wrap"><table class="table">
    <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Metode</th><th>Pembayaran</th><th>Status pesanan</th><th class="num">Total</th><th class="num">Aksi</th></tr></thead>
    <tbody>
      @forelse ($orders as $o)
        <tr>
          <td class="cell-main">{{ $o['id'] }}</td><td>{{ $o['buyer'] }}</td>
          <td><span class="badge badge--gray">{{ $o['method'] }}</span></td>
          <td>{{ pay_badge($o) }}</td><td>{{ status_badge($o['status']) }}</td>
          <td class="num">{{ rp(order_total($o)) }}</td>
          <td class="num"><a class="btn btn--outline btn--sm" href="{{ route('admin.order', $o['id']) }}">Detail</a></td>
        </tr>
      @empty
        <tr>
          <td colspan="7" class="center muted" style="padding:28px 16px">Belum ada data transaksi.</td>
        </tr>
      @endforelse
    </tbody>
  </table></div></div>
@endsection
