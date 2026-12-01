<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'PitLine — Booking Servis Motor Batam')</title>
<meta name="description" content="Booking jadwal servis motor di bengkel mitra terpercaya se-Batam dengan harga transparan.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v=4">
<link rel="stylesheet" href="{{ asset('css/pages.css') }}?v=4">
</head>
<body>
<header class="topbar-site">
  <div class="nav-inner">
    <a href="{{ route('home') }}" class="brand">
      <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="8"/>
          <circle cx="12" cy="12" r="2.5"/>
          <path d="M12 4v5.5M18.9 16l-4.7-2.75M5.1 16l4.7-2.75"/>
        </svg>
      </span>
      <span>PitLine</span>
    </a>

    <nav class="links">
      <a href="{{ route('home') }}" @class(['active' => request()->routeIs('home')])>Beranda</a>
      <a href="{{ route('home') }}#bengkel">Daftar Bengkel</a>
      @guest
        <a href="{{ route('home') }}#cara">Cara Kerja</a>
      @endguest
      @auth
        @php $navActive = auth()->user()->bookings()->whereIn('status', ['pending', 'confirmed', 'in_progress'])->count(); @endphp
        <a href="{{ route('account') }}" @class(['active' => request()->routeIs('account')])>
          Booking Saya
          @if ($navActive > 0)<span class="nav-pill-count">{{ $navActive }}</span>@endif
        </a>
      @endauth
    </nav>

    @auth
      <details class="user-menu">
        <summary class="user">
          @if (auth()->user()->avatar)
            <img src="{{ auth()->user()->avatar }}" alt="" referrerpolicy="no-referrer">
          @else
            <span class="avatar initial">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
          @endif
          <span class="name">{{ auth()->user()->firstName() }}</span>
          <svg width="12" height="12" viewBox="0 0 12 12"><path d="M3 4.5l3 3 3-3" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
        </summary>
        <div class="menu">
          <div class="menu-head">
            <b>{{ auth()->user()->name }}</b>
            <span class="muted">{{ auth()->user()->email }}</span>
          </div>
          @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.dashboard') }}">Panel Admin</a>
          @endif
          <a href="{{ route('account') }}">Booking Saya</a>
          <form method="POST"
                action="{{ route('logout') }}"
                data-confirm="Kamu harus masuk kembali untuk melihat jadwal dan membuat booking baru."
                data-confirm-title="Keluar dari akun?"
                data-confirm-meta="{{ auth()->user()->name }} · {{ auth()->user()->email }}"
                data-confirm-ok="Ya, keluar"
                data-confirm-tone="primary">
            @csrf
            <button>Keluar</button>
          </form>
        </div>
      </details>
    @else
      <div class="nav-cta">
        <a href="{{ route('login') }}" class="btn ghost small">Masuk</a>
        <a href="{{ route('register') }}" class="btn primary small">Daftar</a>
      </div>
    @endauth
  </div>
</header>

<main>@yield('content')</main>

<footer class="foot">
  <div class="foot-inner">
    <span>© 2026 PitLine · Layanan Booking Servis Motor Batam</span>
    <span>Harga jasa transparan · Tanpa antre di lokasi</span>
  </div>
</footer>

@include('partials.confirm-dialog')
<div id="toast" class="toast" role="status"></div>
<script>window.FLASH = @json(session('toast') ?? (request()->routeIs('login', 'register') ? null : ($errors->any() ? $errors->first() : null)));</script>
@stack('scripts')
<script src="{{ asset('js/app.js') }}?v=4"></script>
</body>
</html>
