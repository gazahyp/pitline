@extends('layouts.app')
@section('title', 'Daftar — PitLine')

@section('content')
<section class="auth-wrap">
  <div class="auth-card" style="max-width:480px">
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
    <h1 class="auth-title">Buat akun baru</h1>
    <p class="muted" style="margin-bottom:20px;font-size:.9rem">Satu akun untuk menjadwalkan dan memantau semua servis motormu.</p>

    <a href="{{ route('google') }}" class="btn google full" style="margin-top:0">
      @include('partials.google-icon') Daftar dengan Google
    </a>
    <div class="divider"><span>atau isi formulir</span></div>

    <form method="POST" action="{{ route('register') }}" class="stack">
      @csrf
      <div>
        <label for="name">Nama lengkap</label>
        <input id="name" name="name" value="{{ old('name') }}" placeholder="Nama lengkap" required maxlength="80" autocomplete="name">
        @error('name')<p class="err">{{ $message }}</p>@enderror
      </div>
      <div class="two">
        <div>
          <label for="email">Email</label>
          <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autocomplete="email">
          @error('email')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
          <label for="phone">No. WhatsApp <span class="muted">(opsional)</span></label>
          <input id="phone" name="phone" value="{{ old('phone') }}" maxlength="20" placeholder="0812…" autocomplete="tel">
        </div>
      </div>
      <div class="two">
        <div>
          <label for="password">Password</label>
          <div class="pw-wrap">
            <input id="password" type="password" name="password" placeholder="Min. 8 karakter" required minlength="8" autocomplete="new-password">
            <button type="button" class="pw-toggle" data-pw-toggle="password" aria-label="Tampilkan password">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          @error('password')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
          <label for="password_confirmation">Ulangi password</label>
          <div class="pw-wrap">
            <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Ulangi password" required autocomplete="new-password">
            <button type="button" class="pw-toggle" data-pw-toggle="password_confirmation" aria-label="Tampilkan ulangi password">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>
      </div>
      <button class="btn primary full">Daftar</button>
    </form>

    <p class="muted center">Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk</a></p>
  </div>
  <p class="auth-foot-note">Gratis mendaftar · Tanpa biaya tersembunyi</p>
</section>
@endsection
