@extends('layouts.guest')
@section('title', 'Masuk — FoodieCampus')

@section('content')
  <div class="auth">
    <div class="auth__panel">
      <a class="brand" href="{{ route('landing') }}">@include('partials.logo')</a>
      <div class="auth__quote">
        <h2>Dari kampus, untuk kampus</h2>
        <p>Pre-order makanan dari mahasiswa penjual di sekitarmu. Transparan, terjadwal, dan terpercaya.</p>
        <div class="auth__proof">
          <div><b>OTP</b><span>Verifikasi email aman</span></div>
          <div><b>Escrow</b><span>Pembayaran terlindungi</span></div>
          <div><b>100%</b><span>Penjual terverifikasi .ac.id</span></div>
        </div>
      </div>
      <div class="small" style="opacity:.45;position:relative;z-index:1">© 2026 FoodieCampus</div>
    </div>
    <div class="auth__form">
      <div class="auth__form-inner">
        <a class="back-btn" href="{{ route('landing') }}" style="margin-bottom:16px">{{ icon('arrowLeft', 16) }} Kembali ke beranda</a>
        <div class="eyebrow">Masuk akun</div>
        <h1 style="margin-top:4px">Masuk ke FoodieCampus</h1>
        <p>Pembeli menggunakan verifikasi OTP ke email. Penjual &amp; Admin langsung menuju dashboard.</p>

        <form method="POST" action="{{ route('login.submit') }}">
          @csrf
          @if (session('status'))
            <div class="alert alert--green" style="margin-bottom:14px">
              {{ icon('check', 16) }}
              <span>{{ session('status') }}</span>
            </div>
          @endif
          @if ($errors->any())
            <div class="alert alert--red" style="margin-bottom:14px">
              {{ icon('alert', 16) }}
              <div>
                <b>Gagal masuk:</b>
                <ul style="margin:4px 0 0;padding-left:18px">
                  @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                  @endforeach
                </ul>
              </div>
            </div>
          @endif
          <div class="field">
            <label class="label" for="email">Email</label>
            <input class="input" id="email" name="email" type="email" placeholder="nama@gmail.com atau nim@student.walisongo.ac.id" value="{{ old('email') }}" required autofocus>
            @error('email')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
          </div>
          <div class="field">
            <div class="between" style="align-items:center">
              <label class="label" for="password" style="margin:0">Kata sandi</label>
              <a class="fc-forgot-link" href="{{ route('password.request') }}">Lupa password?</a>
            </div>
            <div class="password-wrap">
              <input class="input" id="password" name="password" type="password" placeholder="Masukkan kata sandi" required>
              <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Tampilkan atau sembunyikan kata sandi">
                <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.5 0-10-7-10-7a21.8 21.8 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a21.8 21.8 0 0 1-2.16 3.19"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
              </button>
            </div>
            @error('password')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
          </div>
          <div class="between">
            <label class="row small muted"><input type="checkbox" name="remember" checked> Ingat saya</label>
          </div>
          <button class="btn btn--block btn--lg" type="submit">Masuk</button>
        </form>

        <div class="auth__foot">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></div>
      </div>
    </div>
  </div>
@endsection
