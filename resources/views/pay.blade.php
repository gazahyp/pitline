@extends('layouts.app')
@section('title', "Pembayaran #{$booking->code} — PitLine")

@php
  $selectedMethod = old('payment_method', $booking->payment_method ?? 'cash');

  $size = 21;
  $matrix = array_fill(0, $size, array_fill(0, $size, null));
  $placeFinder = function (int $r0, int $c0) use (&$matrix) {
      for ($r = -1; $r <= 7; $r++) {
          for ($c = -1; $c <= 7; $c++) {
              $rr = $r0 + $r;
              $cc = $c0 + $c;
              if (! isset($matrix[$rr][$cc]) && ($rr < 0 || $cc < 0 || $rr >= 21 || $cc >= 21)) {
                  continue;
              }
              if ($r === -1 || $r === 7 || $c === -1 || $c === 7) {
                  $matrix[$rr][$cc] = false;
              } elseif ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4)) {
                  $matrix[$rr][$cc] = true;
              } else {
                  $matrix[$rr][$cc] = false;
              }
          }
      }
  };
  $placeFinder(0, 0);
  $placeFinder(0, $size - 7);
  $placeFinder($size - 7, 0);

  $seed = hash('sha256', $booking->code.'|'.$booking->total.'|'.$booking->shop_id, true);
  $bit = 0;
  for ($r = 0; $r < $size; $r++) {
      for ($c = 0; $c < $size; $c++) {
          if ($matrix[$r][$c] !== null) {
              continue;
          }
          if ($r === 6 || $c === 6) {
              $matrix[$r][$c] = (($r + $c) % 2) === 0;
              continue;
          }
          $byte = ord($seed[intdiv($bit, 8) % strlen($seed)]);
          $matrix[$r][$c] = (($byte >> ($bit % 8)) & 1) === 1;
          $bit++;
      }
  }
@endphp

@section('content')
<section class="section">
  <div class="container pay-page">
    <div class="ticket-toolbar">
      <a href="{{ route('account') }}" class="btn ghost small">← Kembali ke Booking Saya</a>
      <div class="ticket-toolbar-actions">
        <a href="{{ route('bookings.ticket', $booking) }}" class="btn ghost small">Lihat E-Tiket</a>
      </div>
    </div>

    <div class="pay-grid">
      <aside class="pay-summary">
        <div class="pay-head">
          <div>
            <p class="eyebrow">Ringkasan Tagihan</p>
            <h1 class="mono">#{{ $booking->code }}</h1>
          </div>
          <span class="chip {{ $booking->paymentStatusClass() }}">{{ $booking->paymentStatusLabel() }}</span>
        </div>

        <dl class="pay-meta">
          <div><dt>Bengkel</dt><dd><b>{{ $booking->shop->name }}</b><span class="muted"> · {{ $booking->shop->area }}</span></dd></div>
          <div><dt>Jadwal</dt><dd><b>{{ $booking->date->locale('id')->translatedFormat('l, j M Y') }}</b><span class="muted"> · {{ $booking->time }} WIB</span></dd></div>
          <div><dt>Kendaraan</dt><dd><b>{{ $booking->motor }}</b><span class="mono"> ({{ $booking->plate }})</span></dd></div>
        </dl>

        <div class="ticket-cut"></div>

        <div>
          @foreach ($booking->serviceItems() as $item)
            <div class="ticket-row">
              <span>{{ $item['label'] }}</span>
              <b>Rp {{ number_format($item['price'], 0, ',', '.') }}</b>
            </div>
          @endforeach
        </div>

        <div class="ticket-total">
          <span>Total bayar</span>
          <strong>Rp {{ number_format($booking->total, 0, ',', '.') }}</strong>
        </div>
      </aside>

      <div class="pay-box">
        @if ($booking->isPaid())
          <div class="pay-done">
            <span class="pay-done-icon" aria-hidden="true">✓</span>
            <h2>Pembayaran Lunas</h2>
            <p class="muted">Pembayaran melalui <b>{{ $booking->paymentLabel() }}</b> telah tercatat.</p>
            <dl class="pay-receipt">
              <div><dt>Metode</dt><dd>{{ $booking->paymentLabel() }}</dd></div>
              <div><dt>Referensi</dt><dd class="mono">{{ $booking->payment_ref }}</dd></div>
              <div><dt>Waktu bayar</dt><dd>{{ $booking->paid_at?->locale('id')->translatedFormat('j M Y, H:i') }} WIB</dd></div>
            </dl>
            <div class="pay-done-actions">
              <a href="{{ route('bookings.ticket', $booking) }}" class="btn primary">Buka E-Tiket</a>
              <a href="{{ route('account') }}" class="btn ghost">Ke Booking Saya</a>
            </div>
          </div>
        @else
          <p class="eyebrow">Checkout</p>
          <h2>Pilih & selesaikan pembayaran</h2>
          <p class="muted" style="margin-bottom:16px">Pilih metode pembayaran di bawah ini.</p>

          <form method="POST" action="{{ route('bookings.pay.confirm', $booking) }}" id="payForm" data-selected="{{ $selectedMethod }}">
            @csrf
            <input type="hidden" name="payment_method" id="payMethodInput" value="{{ $selectedMethod }}">

            <div class="pay-tabs" role="tablist" aria-label="Metode pembayaran">
              @foreach ($paymentMethods as $key => [$label, $desc])
                <button type="button"
                        class="pay-tab"
                        role="tab"
                        data-pay-tab="{{ $key }}"
                        aria-selected="{{ $selectedMethod === $key ? 'true' : 'false' }}">
                  <b>{{ $label }}</b>
                  <small>{{ $desc }}</small>
                </button>
              @endforeach
            </div>

            <div class="pay-panel" data-pay-panel="qris" @if ($selectedMethod !== 'qris') hidden @endif>
              <div class="qris-card">
                <div class="qris-head">
                  <strong>QRIS</strong>
                  <span>NMID: ID1020304050607</span>
                </div>
                <p class="muted" style="font-size:.85rem">{{ $booking->shop->name }} · #{{ $booking->code }}</p>
                <svg class="qris-svg" viewBox="0 0 {{ $size }} {{ $size }}" role="img" aria-label="Kode QRIS untuk booking {{ $booking->code }}">
                  <rect width="{{ $size }}" height="{{ $size }}" fill="#ffffff"/>
                  @for ($r = 0; $r < $size; $r++)
                    @for ($c = 0; $c < $size; $c++)
                      @if ($matrix[$r][$c])
                        <rect x="{{ $c }}" y="{{ $r }}" width="1" height="1" fill="#111827"/>
                      @endif
                    @endfor
                  @endfor
                </svg>
                <div class="qris-amount">Rp {{ number_format($booking->total, 0, ',', '.') }}</div>
                <p class="qris-wallets">Mendukung GoPay · OVO · DANA · ShopeePay · Mobile Banking</p>
              </div>
              <button class="btn primary full">Saya sudah bayar via QRIS</button>
            </div>

            <div class="pay-panel" data-pay-panel="debit" @if ($selectedMethod !== 'debit') hidden @endif>
              <div class="debit-preview" aria-hidden="true">
                <div class="debit-preview-top">
                  <span>KARTU DEBIT</span>
                  <span class="mono">EDC</span>
                </div>
                <div class="debit-preview-num" id="pvCardNum">•••• •••• •••• ••••</div>
                <div class="debit-preview-bot">
                  <div><span>PEMILIK</span><b id="pvCardName">{{ mb_strtoupper($booking->user->name) }}</b></div>
                  <div><span>BERLAKU</span><b class="mono" id="pvCardExp">MM/YY</b></div>
                </div>
              </div>

              <div class="stack">
                <div>
                  <label for="cardHolder">Nama di kartu</label>
                  <input id="cardHolder" name="card_holder" value="{{ old('card_holder', $booking->user->name) }}" maxlength="60" placeholder="Nama pemilik kartu" required data-debit-field>
                  @error('card_holder')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                  <label for="cardNumber">Nomor kartu debit</label>
                  <input id="cardNumber" name="card_number" value="{{ old('card_number') }}" inputmode="numeric" maxlength="23" placeholder="4532 8810 2234 5678" required data-debit-field>
                  @error('card_number')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="two">
                  <div>
                    <label for="cardExp">Berlaku (MM/YY)</label>
                    <input id="cardExp" name="card_exp" value="{{ old('card_exp') }}" inputmode="numeric" maxlength="5" placeholder="08/29" required data-debit-field>
                    @error('card_exp')<p class="err">{{ $message }}</p>@enderror
                  </div>
                  <div>
                    <label for="cardCvv">CVV</label>
                    <input id="cardCvv" name="card_cvv" type="password" inputmode="numeric" maxlength="4" placeholder="123" required data-debit-field>
                    @error('card_cvv')<p class="err">{{ $message }}</p>@enderror
                  </div>
                </div>
                <p class="muted" style="font-size:.8rem">Simulasi kartu debit — nomor kartu lengkap dan CVV tidak disimpan (hanya 4 digit terakhir untuk referensi).</p>
              </div>
              <button class="btn primary full">Bayar Rp {{ number_format($booking->total, 0, ',', '.') }} dengan Debit</button>
            </div>

            <div class="pay-panel" data-pay-panel="cash" @if ($selectedMethod !== 'cash') hidden @endif>
              <div class="cash-box">
                <div class="ticket-row" style="padding-top:0">
                  <span>Nominal tunai di kasir</span>
                  <strong>Rp {{ number_format($booking->total, 0, ',', '.') }}</strong>
                </div>
                <ul>
                  <li>Datang ke <b>{{ $booking->shop->name }}</b> sesuai jadwal ({{ $booking->date->locale('id')->translatedFormat('j M') }}, {{ $booking->time }}).</li>
                  <li>Tunjukkan kode booking <span class="mono">#{{ $booking->code }}</span> kepada kasir atau mekanik.</li>
                  <li>Lakukan pembayaran tunai setelah servis selesai.</li>
                </ul>
                <p class="muted" style="font-size:.8rem;margin-top:10px">Status pembayaran akan tetap <b>Belum bayar</b> sampai dikonfirmasi lunas oleh kasir bengkel.</p>
              </div>
              <button class="btn primary full">Pilih Bayar Cash di Bengkel</button>
            </div>
          </form>
        @endif
      </div>
    </div>
  </div>
</section>
@endsection
