@extends('layouts.seller')
@section('title', 'Dashboard Penjual — FoodieCampus')

@section('content')
  <div class="page-head">
    <div>
      <div class="eyebrow">{{ $storeName }} · Penjual</div>
      <h1 class="page-title">Ringkasan toko</h1>
      <p class="page-sub">Pantau pesanan aktif, kuota pre-order, dan pendapatan tokomu</p>
    </div>
    <div class="page-actions">
      <a class="fc-btn-secondary btn--sm" href="{{ route('seller.store') }}">{{ icon('edit', 16) }} Profil toko</a>
      <a class="fc-btn-primary btn--sm" href="{{ route('seller.products.create') }}">{{ icon('plus', 16) }} Tambah produk</a>
    </div>
  </div>

  @if (! empty($storeModel) && $storeModel->isSuspended())
    <div class="alert alert--red" style="margin-bottom:16px">
      {{ icon('alert', 16) }}
      <span>
        <b>Toko Kamu {{ $storeModel->suspensionLabel() }} (Strike {{ (int) $storeModel->strike_count }}/3).</b>
        Produk tokomu sementara disembunyikan dari katalog pembeli dan pengajuan promosi dikunci.
        @if (! empty($storeModel->suspension_reason))
          <br>Alasan: {{ $storeModel->suspension_reason }}
        @endif
      </span>
    </div>
  @elseif (! empty($storeModel) && (int) $storeModel->strike_count > 0)
    <div class="alert alert--warn" style="margin-bottom:16px">
      {{ icon('alert', 16) }}
      <span>
        <b>Peringatan Resmi (Strike {{ (int) $storeModel->strike_count }}/3).</b>
        Harap jaga kualitas layanan &amp; ketepatan serah terima agar toko tidak dijeda sementara.
        @if (! empty($storeModel->suspension_reason))
          Catatan terakhir: {{ $storeModel->suspension_reason }}
        @endif
      </span>
    </div>
  @endif

  <div class="stat-grid">
    <div class="stat">
      <div class="stat__label">Pesanan aktif</div>
      <div class="stat__value">{{ count($active) }}</div>
      <div class="stat__trend">{{ $pendingConfirmCount }} menunggu konfirmasi</div>
    </div>
    <div class="stat">
      <div class="stat__label">Pendapatan selesai</div>
      <div class="stat__value">{{ rp($revenue) }}</div>
      <div class="stat__trend">{{ $doneCount }} pesanan selesai</div>
    </div>
    <div class="stat">
      <div class="stat__label">Kuota PO terjual</div>
      <div class="stat__value">{{ $poTotalQuota > 0 ? $poSoldPct.'%' : '0%' }}</div>
      <div class="stat__trend">{{ $poTotalQuota > 0 ? $poSoldQuota.' dari '.$poTotalQuota.' porsi' : 'Belum ada PO aktif' }}</div>
    </div>
    <div class="stat">
      <div class="stat__label">Obrolan belum dibaca</div>
      <div class="stat__value">{{ $unreadChatCount }}</div>
      <div class="stat__trend">{{ $activePoCount }} produk PO aktif</div>
    </div>
  </div>

  <div class="split mt-16">
    <div class="card">
      <div class="card-head"><h3>Pesanan 7 hari terakhir</h3><span class="badge badge--gray">{{ $weeklyOrdersCount }} pesanan</span></div>
      <div class="card-body">
        @if ($weeklyOrdersCount > 0)
          <div class="bars">
            @foreach ($chart as [$d, $h, $cnt, $isToday])
              <div class="bar" title="{{ $d }}: {{ $cnt }} pesanan">
                <div class="bar__fill {{ $isToday ? '' : 'soft' }}" style="height:{{ $h }}%"></div>
                <span class="bar__label">{{ $d }}</span>
              </div>
            @endforeach
          </div>
          <div class="between mt-16">
            <span class="small muted">Total {{ $weeklyOrdersCount }} pesanan</span>
            <span class="small"><b>{{ rp($weeklyGmv) }}</b> GMV</span>
          </div>
        @else
          <div class="empty" style="padding:28px 16px">
            <div class="small muted">Belum ada data transaksi dalam 7 hari terakhir.</div>
          </div>
        @endif
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3>PO segera tutup</h3><a class="link" href="{{ route('seller.preorder') }}">Kelola</a></div>
      <div class="card-body">
        @if (count($closing))
          <div class="list">
            @foreach ($closing as $p)
              <div class="list-item">
                <div class="thumb {{ $p['grad'] }} thumb--xs">@if (! empty($p['image_url']))<img src="{{ $p['image_url'] }}" alt="{{ $p['name'] }}">@else<span class="fc-thumb-fallback-icon" aria-hidden="true">{{ icon('box', 16) }}</span>@endif</div>
                <div class="grow"><div class="small strong">{{ $p['name'] }}</div><div class="tiny muted">Sisa {{ $p['quota'] }} / {{ $p['totalQuota'] }} porsi · {{ $p['deadline'] }}</div></div>
                <span class="badge badge--wait">{{ icon('clock', 11) }}</span>
              </div>
            @endforeach
          </div>
        @else
          <div class="small muted center" style="padding:18px 8px">Belum ada produk Pre-Order yang sedang aktif.</div>
        @endif
        <a class="btn btn--soft btn--block mt-16" href="{{ route('seller.preorder') }}">Atur pre-order</a>
      </div>
    </div>
  </div>

  <div class="section">
    <div class="section-head"><h2 class="section-title">Pesanan terbaru</h2><a class="link" href="{{ route('seller.orders') }}">Lihat semua {{ icon('chevron', 13) }}</a></div>
    <div class="stack">
      @forelse (array_slice($active, 0, 2) as $o)
        <x-order-card :o="$o" mode="seller" />
      @empty
        <div class="card"><div class="empty"><h3>Tidak ada pesanan aktif</h3><p class="small muted">Pesanan baru dari pembeli akan tampil di sini.</p></div></div>
      @endforelse
    </div>
  </div>

  <div class="section">
    <div class="section-head"><h2 class="section-title">Aksi cepat</h2></div>
    <div class="stat-grid">
      <a class="stat" style="display:block" href="{{ route('seller.products.create') }}"><div class="stat__icon">{{ icon('plus', 16) }}</div><div class="list-item__title mt-12">Tambah produk</div><div class="list-item__sub">Unggah menu baru</div></a>
      <a class="stat" style="display:block" href="{{ route('seller.chat.index') }}"><div class="stat__icon">{{ icon('chat', 16) }}</div><div class="list-item__title mt-12">Obrolan pembeli</div><div class="list-item__sub">Sepakati titik temu</div></a>
      <a class="stat" style="display:block" href="{{ route('seller.preorder') }}"><div class="stat__icon">{{ icon('clock', 16) }}</div><div class="list-item__title mt-12">Kelola pre-order</div><div class="list-item__sub">Kuota &amp; jadwal PO</div></a>
      <a class="stat" style="display:block" href="{{ route('seller.earnings') }}"><div class="stat__icon">{{ icon('wallet', 16) }}</div><div class="list-item__title mt-12">Pendapatan</div><div class="list-item__sub">Saldo &amp; riwayat</div></a>
    </div>
  </div>
@endsection
