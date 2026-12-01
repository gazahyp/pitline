@extends('layouts.app')
@section('title', 'Masuk — PitLine')

@section('content')
<section class="auth-wrap">
  <div class="auth-card">
    <div class="auth-brand">
      <span class="brand-mark" aria-hidden="true" style="width:26px;height:26px;border-radius:6px">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="8"/>
          <circle cx="12" cy="12" r="2.5"/>
          <path d="M12 4v5.5M18.9 16l-4.7-2.75M5.1 16l4.7-2.75"/>
        </svg>
      </span>
      <span>PitLine</span>
    </div>
    <h1 class="auth-title">Masuk ke akun</h1>
    <p class="muted" style="margin-bottom:20px;font-size:.9rem">Lanjutkan booking dan pantau jadwal servis motormu.</p>

    <a href="{{ route('google') }}" class="btn google full" style="margin-top:0">
      @include('partials.google-icon') Masuk dengan Google
    </a>
    <div class="divider"><span>atau gunakan email</span></div>

    <form method="POST" action="{{ route('login') }}" class="stack">
      @csrf
      <div>
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus autocomplete="email">
        @error('email')<p class="err">{{ $message }}</p>@enderror
      </div>
      <div>
        <label for="password">Password</label>
        <div class="pw-wrap">
          <input id="password" type="password" name="password" placeholder="Masukkan password" required autocomplete="current-password">
          <button type="button" class="pw-toggle" data-pw-toggle="password" aria-label="Tampilkan password">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>
      <label class="check"><input type="checkbox" name="remember"> Ingat saya</label>
      <button class="btn primary full">Masuk</button>
    </form>

    <p class="muted center">Belum punya akun? <a href="{{ route('register') }}" class="link">Daftar gratis</a></p>
  </div>
  <p class="auth-foot-note">Akses gratis · Jadwal real-time 12 bengkel mitra Batam</p>
</section>
@endsection
