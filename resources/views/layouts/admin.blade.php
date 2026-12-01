@php
  $adminUser = auth()->user();
  $adminUnread = $adminUser->unreadNotifications()->count();
  $adminNotifs = $adminUser->notifications()->latest()->take(12)->get();
@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Dashboard') · Admin PitLine</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v=4">
<link rel="stylesheet" href="{{ asset('css/pages.css') }}?v=4">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=4">
</head>
<body class="admin">
<div class="shell">
  <aside class="side">
    <a href="{{ route('admin.dashboard') }}" class="brand">
      <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="8"/>
          <circle cx="12" cy="12" r="2.5"/>
          <path d="M12 4v5.5M18.9 16l-4.7-2.75M5.1 16l4.7-2.75"/>
        </svg>
      </span>
      <span>PitLine</span>
      <span class="tag-admin">ADMIN</span>
    </a>

    <nav class="side-nav">
      <p class="side-label">Ringkasan</p>
      <a href="{{ route('admin.dashboard') }}" @class(['on' => request()->routeIs('admin.dashboard')])>
        <svg viewBox="0 0 20 20"><path d="M3 3h6v8H3zM11 3h6v5h-6zM11 10h6v7h-6zM3 13h6v4H3z"/></svg>Dashboard
      </a>

      <p class="side-label">Kelola</p>
      <a href="{{ route('admin.bookings.index') }}" @class(['on' => request()->routeIs('admin.bookings.*')])>
        <svg viewBox="0 0 20 20"><path d="M4 4h12v13H4zM4 8h12M8 2v4M12 2v4"/></svg><span>Booking</span>
        <span class="nav-badge" data-notif-badge @if ($adminUnread === 0) hidden @endif>{{ $adminUnread }}</span>
      </a>
      <a href="{{ route('admin.shops.index') }}" @class(['on' => request()->routeIs('admin.shops.*')])>
        <svg viewBox="0 0 20 20"><path d="M3 8l1.5-4h11L17 8M3 8v9h14V8M3 8h14M8 17v-5h4v5"/></svg>Bengkel
      </a>
      <a href="{{ route('admin.users.index') }}" @class(['on' => request()->routeIs('admin.users.*')])>
        <svg viewBox="0 0 20 20"><circle cx="10" cy="7" r="3.5"/><path d="M3 17c1-3.5 4-5 7-5s6 1.5 7 5"/></svg>Pengguna
      </a>

      <p class="side-label">Lainnya</p>
      <a href="{{ route('home') }}" target="_blank">
        <svg viewBox="0 0 20 20"><path d="M11 3h6v6M17 3l-8 8M15 12v5H3V5h5"/></svg>Lihat situs
      </a>
    </nav>

    <div class="side-user">
      <span class="avatar initial">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
      <div>
        <b>{{ auth()->user()->name }}</b>
        <span class="muted">{{ auth()->user()->email }}</span>
      </div>
      <form method="POST"
            action="{{ route('logout') }}"
            data-confirm="Kamu akan keluar dari panel admin PitLine."
            data-confirm-title="Keluar dari akun?"
            data-confirm-meta="{{ auth()->user()->name }} · {{ auth()->user()->email }}"
            data-confirm-ok="Ya, keluar"
            data-confirm-tone="primary">
        @csrf
        <button class="icon-btn" title="Keluar" aria-label="Keluar">
          <svg viewBox="0 0 20 20"><path d="M8 4H4v12h4M13 6l4 4-4 4M17 10H8"/></svg>
        </button>
      </form>
    </div>
  </aside>

  <div class="content">
    <header class="topbar">
      <div>
        <p class="crumb">@yield('crumb', 'Admin')</p>
        <h1>@yield('heading')</h1>
      </div>
      <div class="topbar-actions">
        @yield('actions')
        <details class="notif-menu" id="adminNotifMenu" data-poll-url="{{ route('admin.notifications.index') }}" data-read-all-url="{{ route('admin.notifications.read') }}">
          <summary class="icon-btn notif-btn" title="Notifikasi pesanan" aria-label="Notifikasi pesanan">
            <svg viewBox="0 0 20 20"><path d="M10 3a5 5 0 0 0-5 5v3l-1.5 2.5h13L15 11V8a5 5 0 0 0-5-5zM8.2 15.5a1.8 1.8 0 0 0 3.6 0"/></svg>
            <span class="notif-dot" data-notif-badge @if ($adminUnread === 0) hidden @endif>{{ $adminUnread }}</span>
          </summary>
          <div class="notif-drop">
            <div class="notif-head">
              <b>Notifikasi pesanan</b>
              <button type="button" class="link notif-clear" data-notif-read-all @if ($adminUnread === 0) hidden @endif>Tandai dibaca</button>
            </div>
            <div class="notif-list" id="adminNotifList">
              @forelse ($adminNotifs as $n)
                <a href="{{ route('admin.bookings.index', ['q' => $n->data['code'] ?? '']) }}"
                   class="notif-item @if ($n->read_at === null) unread @endif"
                   data-notif-item="{{ $n->id }}"
                   data-read-url="{{ route('admin.notifications.readOne', $n->id) }}">
                  <div class="notif-row">
                    <b class="mono">#{{ $n->data['code'] ?? '' }}</b>
                    <span class="muted">{{ $n->created_at->locale('id')->diffForHumans() }}</span>
                  </div>
                  <p>{{ $n->data['customer'] ?? '' }} pesan di <b>{{ $n->data['shop'] ?? '' }}</b></p>
                  <small class="muted">{{ $n->data['date'] ?? '' }}, {{ $n->data['time'] ?? '' }} · {{ $n->data['payment_method'] ?? 'Cash' }} · Rp {{ number_format((int) ($n->data['total'] ?? 0), 0, ',', '.') }}</small>
                </a>
              @empty
                <div class="notif-empty muted">Belum ada notifikasi pesanan.</div>
              @endforelse
            </div>
          </div>
        </details>
      </div>
    </header>
    @yield('content')
  </div>
</div>

@include('partials.confirm-dialog')
<div id="toast" class="toast" role="status"></div>
<script>window.FLASH = @json(session('toast') ?? ($errors->any() ? $errors->first() : null));</script>
<script src="{{ asset('js/app.js') }}?v=4"></script>
</body>
</html>
