@extends('layouts.guest')
@section('title', 'Reset Password — FoodieCampus')

@section('content')
  <div class="auth">
    <div class="auth__panel">
      <a class="brand" href="{{ route('landing') }}">@include('partials.logo')</a>
      <div class="auth__quote">
        <h2>Atur kata sandi baru.</h2>
        <p>Masukkan kode OTP 6 digit dari emailmu dan buat kata sandi baru minimal 8 karakter untuk mengamankan akun FoodieCampus.</p>
      </div>
      <div class="small" style="opacity:.45;position:relative;z-index:1">© 2026 FoodieCampus</div>
    </div>
    <div class="auth__form">
      <div class="auth__form-inner">
        <a class="back-btn" href="{{ route('password.request') }}" style="margin-bottom:16px">{{ icon('arrowLeft', 16) }} Ganti email</a>
        <div class="eyebrow">Pemulihan akun</div>
        <h1 style="margin-top:4px">Reset Password</h1>
        <p>Kode OTP 6 digit telah dikirim ke <b>{{ $email }}</b>. Berlaku selama 5 menit{{ $expiresAt ? ' (hingga '.$expiresAt.')' : '' }}.</p>

        @if (session('mail_error'))
          <div class="alert alert--red" style="margin-bottom:16px">
            {{ icon('alert', 16) }}
            <span><b>Pengiriman Email Gagal:</b> {{ session('mail_error') }}</span>
          </div>
        @endif

        @if ($errors->any())
          <div class="alert alert--red" style="margin-bottom:14px">
            {{ icon('alert', 16) }}
            <div>
              <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $err)
                  <li>{{ $err }}</li>
                @endforeach
              </ul>
            </div>
          </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
          @csrf
          <div class="field">
            <label class="label" for="reset-otp-box-0" style="text-align:center">Kode OTP (6 digit)</label>
            <x-otp-input name="otp" :value="old('otp', '')" :has-error="$errors->has('otp')" id-prefix="reset-otp" />
            @error('otp')<div class="hint center" style="color:var(--red);margin-top:6px">{{ $message }}</div>@enderror
          </div>

          <div class="field mt-16">
            <label class="label" for="new-password">Password baru</label>
            <div class="password-wrap">
              <input class="input" id="new-password" name="password" type="password" minlength="8" placeholder="Minimal 8 karakter" required>
              <button type="button" class="password-toggle" data-toggle-password="new-password" aria-label="Tampilkan atau sembunyikan password baru">
                <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.5 0-10-7-10-7a21.8 21.8 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a21.8 21.8 0 0 1-2.16 3.19"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
              </button>
            </div>
            @error('password')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
          </div>

          <div class="field mt-12">
            <label class="label" for="new-password-confirm">Konfirmasi password baru</label>
            <div class="password-wrap">
              <input class="input" id="new-password-confirm" name="password_confirmation" type="password" minlength="8" placeholder="Ulangi password baru" required>
              <button type="button" class="password-toggle" data-toggle-password="new-password-confirm" aria-label="Tampilkan atau sembunyikan konfirmasi password">
                <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.5 0-10-7-10-7a21.8 21.8 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a21.8 21.8 0 0 1-2.16 3.19"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
              </button>
            </div>
          </div>

          <button class="btn btn--block btn--lg mt-16" type="submit">Simpan Password Baru</button>
        </form>

        <form method="POST" action="{{ route('password.resend') }}" class="mt-16">
          @csrf
          <button class="btn btn--outline btn--block" type="submit" data-resend-countdown="{{ session('reset_otp_resent') ? 60 : 60 }}" data-resend-label="Kirim Ulang Kode OTP">
            Kirim Ulang Kode OTP
          </button>
        </form>
      </div>
    </div>
  </div>
@endsection
