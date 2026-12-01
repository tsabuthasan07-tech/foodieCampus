@extends('layouts.admin')
@section('title', 'Detail Transaksi '.$o['id'].' — FoodieCampus')

@section('content')
  <a class="back-btn" href="{{ route('admin.transactions') }}">{{ icon('arrowLeft', 16) }} Kembali</a>
  <div class="between wrap">
    <div><h1 class="page-title">{{ $o['id'] }}</h1><p class="page-sub">{{ $o['date'] }} · {{ $o['buyer'] }} · {{ $o['method'] }}</p></div>
    {{ status_badge($o['status']) }}
  </div>
  <div class="split mt-16">
    <div class="stack">
      <div class="card card--pad">
        <h3 style="font-size:15px;font-weight:800">Pihak transaksi</h3>
        <div class="form-grid mt-16">
          <div><div class="tiny muted">Pembeli</div><div class="row mt-8"><div class="avatar avatar--sm">{{ mb_strtoupper(mb_substr($o['buyer'] ?? 'P', 0, 1)) }}</div><div><div class="small strong">{{ $o['buyer_name'] ?? $o['buyer'] }}</div><div class="tiny muted">{{ (! empty($o['buyer_nim']) && $o['buyer_nim'] !== '—') ? 'NIM '.$o['buyer_nim'] : 'Belum verifikasi kampus' }}</div></div></div></div>
          <div><div class="tiny muted">Penjual</div><div class="row mt-8"><div class="avatar avatar--sm" style="background:linear-gradient(135deg,#2d6a4f,#4f9b75)">{{ mb_strtoupper(mb_substr($o['store'] ?? 'T', 0, 1)) }}</div><div><div class="small strong">{{ $o['seller'] ?? 'Penjual' }} · {{ $o['store'] ?? 'Toko' }}</div><div class="tiny muted">Toko terverifikasi</div></div></div></div>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><h3>Item pesanan</h3><span class="small muted">{{ array_sum(array_column(order_items($o), 'qty')) }} item</span></div>
        <div class="card-body"><x-order-lines :o="$o" /></div>
      </div>
      <div class="card card--pad">
        <h3 style="font-size:15px;font-weight:800">Audit status</h3>
        <x-timeline :o="$o" />
      </div>
      <div class="card">
        <div class="card-head"><h3>Log chat koordinasi</h3><span class="badge badge--gray">{{ count($o['messages'] ?? []) }} pesan</span></div>
        <div class="card-body">
          <div class="stack" style="gap:10px">
            @forelse ($o['messages'] ?? [] as $msg)
              <div class="card card--flat" style="padding:10px 12px;background:#f7f8fa">
                <div class="between"><b class="small">{{ $msg['sender_name'] }} ({{ $msg['sender_role'] }})</b><span class="tiny muted">{{ $msg['time'] }}</span></div>
                <div class="small mt-4">{{ $msg['message'] }}</div>
              </div>
            @empty
              <div class="small muted">Tidak ada pesan koordinasi pada transaksi ini.</div>
            @endforelse
          </div>
        </div>
      </div>
    </div>
    <div class="stack">
      <div class="card card--pad">
        <h3 style="font-size:15px;font-weight:800">Pembayaran</h3>
        <div class="between mt-16"><span class="small muted">Metode</span><span class="badge badge--gray">{{ $o['method'] }}</span></div>
        <div class="between mt-8"><span class="small muted">Status</span>{{ pay_badge($o) }}</div>
        <div class="between mt-8"><span class="small muted">Dana escrow</span><b class="small">{{ $o['method'] === 'E-wallet' ? rp(order_total($o)) : 'Tunai di tangan' }}</b></div>
      </div>
      <div class="alert alert--warn">{{ icon('alert', 15) }}<span>Semua tindakan admin pada transaksi dan sengketa tercatat pada audit log.</span></div>
    </div>
  </div>
@endsection
