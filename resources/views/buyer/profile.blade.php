@extends('layouts.buyer')
@section('title', 'Profil — FoodieCampus')

@section('content')
  <div class="card card--pad" style="background:linear-gradient(135deg,#fff7f2,#fff)">
    <div class="between wrap">
      <div class="row">
        <div class="avatar avatar--lg">{{ $user['initial'] ?? 'U' }}</div>
        <div>
          <h1 class="page-title" style="font-size:22px">{{ $user['name'] ?? 'Pengguna' }}</h1>
          <div class="small muted">{{ $user['email'] ?? '' }}</div>
          <div class="row mt-8">
            @if ($user['is_verified'] ?? false)
              <span class="badge badge--green">{{ icon('shield', 12) }} Akun terverifikasi</span>
            @endif
            <span class="badge badge--gray">{{ ($user['is_approved_seller'] ?? false) ? 'Pembeli & Penjual' : 'Pembeli' }}</span>
          </div>
        </div>
      </div>
    </div>
    <div class="stat-grid profile-stats mt-16">
      <div class="stat" style="box-shadow:none"><div class="stat__label">Total pesanan</div><div class="stat__value">{{ $totalOrders ?? 0 }}</div></div>
      <div class="stat" style="box-shadow:none"><div class="stat__label">Pesanan selesai</div><div class="stat__value">{{ $completedOrders ?? 0 }}</div></div>
      <div class="stat" style="box-shadow:none"><div class="stat__label">Status COD</div><div class="stat__value">{{ ($user['cod_allowed'] ?? true) ? 'Aktif' : 'Diblokir' }}</div></div>
    </div>
  </div>

  <div class="card mt-16">
    <div class="card-body" style="padding-top:6px;padding-bottom:6px">
      <div class="list">
        <a class="list-item" href="{{ route('buyer.orders') }}" style="text-decoration:none;color:inherit">
          <div class="list-item__icon">{{ icon('receipt', 17) }}</div>
          <div class="grow"><div class="list-item__title">Pesanan saya</div><div class="list-item__sub">Riwayat dan status pesanan</div></div>
          {{ icon('chevron', 16) }}
        </a>
        <a class="list-item" href="{{ route('buyer.chat.index') }}" style="text-decoration:none;color:inherit">
          <div class="list-item__icon">{{ icon('chat', 17) }}</div>
          <div class="grow"><div class="list-item__title">Obrolan</div><div class="list-item__sub">Diskusi pesanan &amp; titik temu dengan penjual</div></div>
          {{ icon('chevron', 16) }}
        </a>
        <a class="list-item" href="{{ route('buyer.notifications') }}" style="text-decoration:none;color:inherit">
          <div class="list-item__icon">{{ icon('bell', 17) }}</div>
          <div class="grow">
            <div class="list-item__title">Notifikasi</div>
            <div class="list-item__sub">{{ ($unreadNotifCount ?? 0) > 0 ? $unreadNotifCount.' notifikasi belum dibaca' : 'Semua notifikasi sudah dibaca' }}</div>
          </div>
          {{ icon('chevron', 16) }}
        </a>
      </div>
    </div>
  </div>

  @if (! ($user['is_approved_seller'] ?? false))
    <div class="card card--pad mt-16" style="background:linear-gradient(135deg,#1e2230,#3a3346);color:#fff">
      <div class="between wrap">
        <div>
          <div class="strong" style="font-size:16px">Punya menu andalan?</div>
          <div class="small" style="color:rgba(255,255,255,.65)">Ajukan verifikasi email kampus (.ac.id) untuk membuka toko dan mulai terima pesanan.</div>
        </div>
        <a class="btn" href="{{ route('buyer.upgrade-seller') }}">Buka Toko / Jadi Penjual {{ icon('chevron', 15) }}</a>
      </div>
    </div>
  @endif

  <form method="POST" action="{{ route('logout') }}">
    @csrf
    <button class="fc-btn-danger-soft btn--block mt-16" type="submit">{{ icon('logout', 16) }} Keluar dari akun</button>
  </form>
@endsection
