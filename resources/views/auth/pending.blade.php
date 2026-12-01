@extends('layouts.guest')
@section('title', 'Menunggu Verifikasi — FoodieCampus')

@section('content')
  @php
    $seller = ($reg['role_key'] ?? 'buyer') === 'seller';
    $demoRole = $seller ? 'seller' : 'buyer';
  @endphp
  <div class="auth" style="grid-template-columns:1fr">
    <div class="auth__form" style="background:linear-gradient(160deg,#fff7f2,#f3f8f4)">
      <div class="auth__form-inner" style="text-align:center">
        <div class="empty__icon" style="margin:0 auto 14px;width:74px;height:74px;background:#fff;box-shadow:var(--shadow)">{{ icon('shield', 30) }}</div>
        <div class="eyebrow">Verifikasi akun</div>
        <h1 style="margin-top:4px">Akunmu sedang ditinjau</h1>
        <p style="margin-top:6px">Admin akan mencocokkan NIM dan email kampusmu. Proses biasanya kurang dari 1×24 jam.</p>

        <div class="card card--pad" style="text-align:left;margin-top:20px">
          <div class="list">
            <div class="list-item"><div class="list-item__icon" style="background:var(--green-50);color:var(--green)">{{ icon('check', 17) }}</div><div class="grow"><div class="list-item__title">Data diterima</div><div class="list-item__sub">NIM {{ $reg['nim'] }} · {{ $reg['email'] }}</div></div></div>
            <div class="list-item"><div class="list-item__icon" style="background:var(--yellow-50);color:#8a6100">{{ icon('clock', 17) }}</div><div class="grow"><div class="list-item__title">Pengecekan admin</div><div class="list-item__sub">Sedang dalam antrean verifikasi</div></div></div>
            <div class="list-item"><div class="list-item__icon">{{ icon('user', 17) }}</div><div class="grow"><div class="list-item__title">Akun aktif</div><div class="list-item__sub">Kamu bisa mulai {{ $seller ? 'berjualan' : 'memesan' }}</div></div></div>
          </div>
        </div>

        <a class="btn btn--block btn--lg" style="margin-top:18px" href="{{ route('login') }}">Kembali ke halaman masuk</a>
      </div>
    </div>
  </div>
@endsection
