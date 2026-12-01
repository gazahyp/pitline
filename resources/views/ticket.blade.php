@extends('layouts.app')
@section('title', "Tiket #{$booking->code} — PitLine")

@php
  $c39 = [
      '0'=>'nnnwwnwnn','1'=>'wnnwnnnnw','2'=>'nnwwnnnnw','3'=>'wnwwnnnnn','4'=>'nnnwwnnnw',
      '5'=>'wnnwwnnnn','6'=>'nnwwwnnnn','7'=>'nnnwnnwnw','8'=>'wnnwnnwnn','9'=>'nnwwnnwnn',
      'A'=>'wnnnnwnnw','B'=>'nnwnnwnnw','C'=>'wnwnnwnnn','D'=>'nnnnwwnnw','E'=>'wnnnwwnnn',
      'F'=>'nnwnwwnnn','G'=>'nnnnnwwnw','H'=>'wnnnnwwnn','I'=>'nnwnnwwnn','J'=>'nnnnwwwnn',
      'K'=>'wnnnnnnww','L'=>'nnwnnnnww','M'=>'wnwnnnnwn','N'=>'nnnnwnnww','O'=>'wnnnwnnwn',
      'P'=>'nnwnwnnwn','Q'=>'nnnnnnwww','R'=>'wnnnnnwwn','S'=>'nnwnnnwwn','T'=>'nnnnwnwwn',
      'U'=>'wwnnnnnnw','V'=>'nwwnnnnnw','W'=>'wwwnnnnnn','X'=>'nwnnwnnnw','Y'=>'wwnnwnnnn',
      'Z'=>'nwwnwnnnn','-'=>'nwnnnnwnw','*'=>'nwnnwnwnn',
  ];
  $encoded = '*'.strtoupper($booking->code).'*';
  $bars = [];
  $x = 0;
  foreach (str_split($encoded) as $ch) {
      $pat = $c39[$ch] ?? $c39['-'];
      for ($i = 0; $i < 9; $i++) {
          $w = $pat[$i] === 'w' ? 3 : 1;
          if ($i % 2 === 0) $bars[] = [$x, $w];
          $x += $w;
      }
      $x += 1;
  }
  $barcodeWidth = max($x - 1, 1);
@endphp

@section('content')
<section class="section">
  <div class="container ticket-page">
    <div class="ticket-toolbar no-print">
      <a href="{{ request('from') === 'admin' && auth()->user()->isAdmin() ? route('admin.bookings.index') : route('account') }}" class="btn ghost small">← Kembali</a>
      <div class="ticket-toolbar-actions">
        @if ($booking->user_id === auth()->id() && $booking->status !== 'cancelled' && ! $booking->isPaid())
          <a href="{{ route('bookings.pay', $booking) }}" class="btn primary small">Bayar sekarang</a>
        @endif
        <button type="button" class="btn ghost small" data-copy="{{ $booking->code }}" data-copy-msg="Kode {{ $booking->code }} disalin.">Salin kode</button>
        <button type="button" class="btn primary small" onclick="window.print()">Cetak / Simpan PDF</button>
      </div>
    </div>

    <article class="ticket-card">
      <header class="ticket-card-head">
        <div>
          <p class="eyebrow">E-Tiket Servis PitLine</p>
          <h1>#{{ $booking->code }}</h1>
        </div>
        <span class="chip {{ $booking->statusClass() }}">{{ $booking->statusLabel() }}</span>
      </header>

      <div class="ticket-barcode" aria-label="Barcode {{ $booking->code }}">
        <svg viewBox="0 0 {{ $barcodeWidth }} 44" preserveAspectRatio="none" role="img" aria-hidden="true">
          @foreach ($bars as [$bx, $bw])
            <rect x="{{ $bx }}" y="0" width="{{ $bw }}" height="44" fill="currentColor"/>
          @endforeach
        </svg>
        <span class="mono">{{ $booking->code }}</span>
      </div>

      <div class="ticket-cut"></div>

      <dl class="ticket-grid">
        <div>
          <dt>Bengkel</dt>
          <dd><b>{{ $booking->shop->name }}</b><small class="muted">{{ $booking->shop->area }} · ★ {{ number_format($booking->shop->rating, 1) }}</small></dd>
        </div>
        <div>
          <dt>Jadwal servis</dt>
          <dd><b>{{ $booking->date->locale('id')->translatedFormat('l, j M Y') }}</b><small class="muted">Pukul {{ $booking->time }} WIB</small></dd>
        </div>
        <div>
          <dt>Pelanggan</dt>
          <dd><b>{{ $booking->user->name }}</b><small class="muted">{{ $booking->user->email }}</small></dd>
        </div>
        <div>
          <dt>Kendaraan</dt>
          <dd><b>{{ $booking->motor }}</b><small class="mono">{{ $booking->plate }}</small></dd>
        </div>
      </dl>

      @if ($booking->notes)
        <div class="ticket-notes">
          <span>Catatan / keluhan</span>
          <p>{{ $booking->notes }}</p>
        </div>
      @endif

      <div class="ticket-cut"></div>

      <div class="ticket-items">
        <h2>Rincian layanan</h2>
        @foreach ($booking->serviceItems() as $item)
          <div class="ticket-row">
            <span>{{ $item['label'] }}</span>
            <b>Rp {{ number_format($item['price'], 0, ',', '.') }}</b>
          </div>
        @endforeach
        <div class="ticket-total">
          <div>
            <span>Total estimasi biaya jasa</span>
            <small class="muted" style="display:block">Pembayaran: {{ $booking->paymentLabel() }} · <b>{{ $booking->paymentStatusLabel() }}</b>@if ($booking->payment_ref) ({{ $booking->payment_ref }})@endif</small>
          </div>
          <strong>Rp {{ number_format($booking->total, 0, ',', '.') }}</strong>
        </div>
      </div>

      <div class="ticket-timeline">
        <span>Riwayat status</span>
        <ul>
          <li><b>Dibuat</b><time class="mono">{{ $booking->created_at->locale('id')->translatedFormat('j M Y, H:i') }}</time></li>
          @if ($booking->paid_at)
            <li><b>Pembayaran lunas</b><time class="mono">{{ $booking->paid_at->locale('id')->translatedFormat('j M Y, H:i') }}</time></li>
          @endif
          @if ($booking->updated_at->ne($booking->created_at) || $booking->status !== 'pending')
            <li><b>{{ $booking->statusLabel() }}</b><time class="mono">{{ $booking->updated_at->locale('id')->translatedFormat('j M Y, H:i') }}</time></li>
          @endif
        </ul>
      </div>

      <p class="ticket-foot muted">Tunjukkan kode booking ini kepada petugas bengkel saat tiba. Biaya suku cadang tambahan (jika ada) diinformasikan sebelum pengerjaan.</p>
    </article>
  </div>
</section>
@endsection
