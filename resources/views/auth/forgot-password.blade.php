@extends('layouts.guest')
@section('title', 'Lupa Password — FoodieCampus')

@section('content')
  <div class="auth">
    <div class="auth__panel">
      <a class="brand" href="{{ route('landing') }}">@include('partials.logo')</a>
      <div class="auth__quote">
        <h2>Pemulihan akun cepat &amp; aman</h2>
        <p>Masukkan email yang terdaftar di FoodieCampus. Kami akan mengirimkan kode OTP 6 digit untuk mengatur ulang kata sandimu.</p>
      </div>
      <div class="small" style="opacity:.45;position:relative;z-index:1">© 2026 FoodieCampus</div>
    </div>
    <div class="auth__form">
      <div class="auth__form-inner">
        <a class="back-btn" href="{{ route('login') }}" style="margin-bottom:16px">{{ icon('arrowLeft', 16) }} Kembali ke login</a>
        <div class="eyebrow">Pemulihan akun</div>
        <h1 style="margin-top:4px">Lupa Password</h1>
        <p>Masukkan alamat email akunmu untuk menerima kode OTP reset password (berlaku 5 menit).</p>

        @if ($errors->any())
          <div class="alert alert--red" style="margin-bottom:14px">
            {{ icon('alert', 16) }}
            <span>{{ $errors->first() }}</span>
          </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
          @csrf
          <div class="field">
            <label class="label" for="reset-email">Email terdaftar</label>
            <input class="input" id="reset-email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@gmail.com atau nim@student.walisongo.ac.id" required autofocus>
            @error('email')<div class="hint" style="color:var(--red)">{{ $message }}</div>@enderror
          </div>
          <button class="btn btn--block btn--lg mt-16" type="submit">Kirim Kode OTP Reset</button>
        </form>

        <div class="auth__foot">Ingat kata sandimu? <a href="{{ route('login') }}">Masuk sekarang</a></div>
      </div>
    </div>
  </div>
@endsection
