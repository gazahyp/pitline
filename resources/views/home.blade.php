@extends('layouts.app')

@section('content')
  @auth
    @if ($unpaidBooking)
      <div class="container">
        <div class="hero-alert">
          <div>
            <span class="chip warn">Belum bayar</span>
            <span>Booking <b>#{{ $unpaidBooking->code }}</b> ({{ $unpaidBooking->shop->name }}) menunggu pembayaran {{ $unpaidBooking->paymentLabel() }}.</span>
          </div>
          <a href="{{ route('bookings.pay', $unpaidBooking) }}" class="btn primary small">Bayar sekarang</a>
        </div>
      </div>
    @endif
  @endauth

  <section class="hero-band">
    <div class="container hero">
      @auth
        <div class="hero-text">
          <p class="eyebrow">Halo, {{ auth()->user()->firstName() }} · Akun aktif</p>
          @if ($nextBooking)
            <h1>Jadwal servis di {{ $nextBooking->shop->name }}.</h1>
            <p class="lead">{{ $nextBooking->serviceNames() }} untuk {{ $nextBooking->motor }} ({{ $nextBooking->plate }}) pada {{ $nextBooking->date->locale('id')->translatedFormat('l, j M') }} pukul {{ $nextBooking->time }} WIB.</p>
            <div class="hero-cta">
              @if (! $nextBooking->isPaid())
                <a href="{{ route('bookings.pay', $nextBooking) }}" class="btn primary">Bayar sekarang</a>
              @else
                <a href="{{ route('bookings.ticket', $nextBooking) }}" class="btn primary">Buka E-Tiket</a>
              @endif
              <a href="#bengkel" class="btn ghost">Booking baru</a>
              <a href="{{ route('account') }}" class="btn ghost">Semua jadwal</a>
            </div>
          @else
            <h1>Mau servis motor kapan, {{ auth()->user()->firstName() }}?</h1>
            <p class="lead">Pilih bengkel mitra di bawah, tentukan layanan dan jam kosong, lalu datang sesuai jadwal yang kamu pilih.</p>
            <div class="hero-cta">
              <a href="#bengkel" class="btn primary">Pilih bengkel</a>
              <a href="{{ route('account') }}" class="btn ghost">Booking saya</a>
            </div>
          @endif

          <dl class="stats">
            <div><dt>{{ $userActiveCount }}</dt><dd>Booking aktif</dd></div>
            <div><dt>{{ $userDoneCount }}</dt><dd>Servis selesai</dd></div>
            <div><dt>{{ $userUnpaidCount }}</dt><dd>Belum dibayar</dd></div>
          </dl>
        </div>

        <div>
          @if ($nextBooking)
            <div class="summary-box">
              <div class="summary-box-head">
                <span class="chip {{ $nextBooking->statusClass() }}">{{ $nextBooking->statusLabel() }}</span>
                <span class="mono">#{{ $nextBooking->code }}</span>
              </div>
              <h3>{{ $nextBooking->serviceNames() }}</h3>
              <p class="muted" style="font-size:.88rem">{{ $nextBooking->motor }} · {{ $nextBooking->plate }}</p>

              <div class="summary-rows">
                <div class="summary-row"><span>Bengkel</span><b>{{ $nextBooking->shop->name }}</b></div>
                <div class="summary-row"><span>Jadwal</span><b>{{ $nextBooking->date->locale('id')->translatedFormat('l, j M') }}, {{ $nextBooking->time }} WIB</b></div>
                <div class="summary-row"><span>Pembayaran</span><b>{{ $nextBooking->paymentLabel() }} ({{ $nextBooking->paymentStatusLabel() }})</b></div>
                <div class="summary-row"><span>Estimasi biaya</span><b>Rp {{ number_format($nextBooking->total, 0, ',', '.') }}</b></div>
              </div>

              <div class="summary-foot">
                <a href="{{ route('bookings.ticket', $nextBooking) }}" class="btn ghost small">Lihat E-Tiket</a>
                @if (! $nextBooking->isPaid())
                  <a href="{{ route('bookings.pay', $nextBooking) }}" class="btn primary small">Lanjut bayar</a>
                @endif
              </div>
            </div>
          @else
            <div class="summary-box">
              <div class="summary-box-head">
                <span class="chip">Belum ada jadwal</span>
                <span class="mono">SIAP BOOKING</span>
              </div>
              <h3>Belum ada jadwal servis aktif</h3>
              <p class="muted" style="font-size:.9rem">Pilih salah satu dari {{ $shops->count() }} bengkel mitra di Batam, pilih jam kosong, dan datang tanpa antre.</p>
              <div class="summary-rows">
                <div class="summary-row"><span>Jangkauan area</span><b>Batam Centre – Sei Beduk</b></div>
                <div class="summary-row"><span>Jasa mulai dari</span><b>Rp 20.000</b></div>
                <div class="summary-row"><span>Metode bayar</span><b>Cash, QRIS, Debit</b></div>
              </div>
              <div class="summary-foot">
                <a href="#bengkel" class="btn primary small">Lihat daftar bengkel</a>
              </div>
            </div>
          @endif
        </div>
      @else
        <div class="hero-text">
          <p class="eyebrow">{{ $shops->count() }} bengkel mitra · Batam</p>
          <h1>Servis motor lebih teratur tanpa antre lama.</h1>
          <p class="lead">Pilih bengkel terdekat, tentukan jenis layanan dan jam kedatangan. Estimasi biaya jasa ditampilkan sebelum berangkat.</p>
          <div class="hero-cta">
            <a href="{{ route('register') }}" class="btn primary">Daftar gratis</a>
            <a href="#bengkel" class="btn ghost">Lihat daftar bengkel</a>
          </div>
          <dl class="stats">
            <div><dt>{{ number_format($totalDone, 0, ',', '.') }}</dt><dd>Servis selesai</dd></div>
            <div><dt>4,8 / 5</dt><dd>Rata-rata ulasan</dd></div>
            <div><dt>±12 mnt</dt><dd>Waktu tunggu</dd></div>
          </dl>
        </div>

        <figure class="hero-frame">
          <img src="{{ asset('images/hero.jpg') }}?v=2" alt="Mekanik bengkel mitra PitLine melayani servis motor">
          <figcaption class="hero-frame-cap">
            <span><strong>{{ $shops->count() }} bengkel terverifikasi</strong> · Batam</span>
            <span class="muted">Transparan & terjadwal</span>
          </figcaption>
        </figure>
      @endauth
    </div>
  </section>

  <section class="service-strip" aria-label="Daftar tarif jasa standar">
    <div class="container service-strip-inner">
      <span class="service-strip-title">Tarif jasa standar</span>
      <div class="service-pills">
        @foreach ($services as [$label, $price])
          <span class="service-pill">{{ $label }} <b>Rp {{ number_format($price, 0, ',', '.') }}</b></span>
        @endforeach
      </div>
    </div>
  </section>

  <section id="bengkel" class="section">
    <div class="container">
      <div class="section-head">
        <div>
          <h2>Daftar bengkel mitra</h2>
          @auth
            <p class="muted">Pilih bengkel dan klik tombol booking untuk menentukan jadwal.</p>
          @else
            <p class="muted">Menampilkan 3 bengkel terdekat. <a href="{{ route('login') }}" class="link">Masuk</a> untuk melihat seluruh {{ $shops->count() }} bengkel & melakukan booking.</p>
          @endauth
        </div>
        @auth
          <div class="toolbar-inline">
            <input type="search" id="shopSearch" class="search-input" placeholder="Cari bengkel atau daerah…" aria-label="Cari bengkel">
            <div class="filters" role="tablist" id="filters">
              <button role="tab" aria-selected="true" data-a="Semua">Semua</button>
              @foreach ($areas as $a)<button role="tab" aria-selected="false" data-a="{{ $a }}">{{ $a }}</button>@endforeach
            </div>
          </div>
        @endauth
      </div>

      <div class="grid" id="shopGrid">
        @foreach (auth()->check() ? $shops : $shops->take(3) as $s)
        <article class="card" data-area="{{ $s->area }}" data-search="{{ mb_strtolower($s->name.' '.$s->area.' '.$s->address.' '.implode(' ', $s->tags ?? [])) }}">
          <div class="card-img">
            <img src="{{ asset('images/'.$s->image) }}?v=2" alt="Bengkel {{ $s->name }}" loading="lazy">
          </div>
          <div class="card-body">
            <div class="card-top-meta">
              <span><b>★ {{ $s->rating }}</b> ({{ $s->reviews }} ulasan)</span>
              <span>{{ $s->area }} · {{ $s->distance_km }} km</span>
            </div>
            <div>
              <h3>{{ $s->name }}</h3>
              <p class="card-addr">{{ $s->address }} · Buka {{ $s->hours }}</p>
            </div>
            <div class="tags">@foreach ($s->tags as $t)<span>{{ $t }}</span>@endforeach</div>
            <div class="card-foot">
              <div class="price"><small>Jasa mulai</small><b>Rp 20.000</b></div>
              @auth
                <button class="btn primary small" data-book="{{ $s->id }}" data-name="{{ $s->name }}" data-area="{{ $s->area }}" data-rating="{{ $s->rating }}">Booking</button>
              @else
                <a href="{{ route('login') }}" class="btn primary small">Masuk untuk booking</a>
              @endauth
            </div>
          </div>
        </article>
        @endforeach
      </div>
      <div id="shopEmpty" class="empty" hidden style="margin-top:16px">Tidak ada bengkel yang cocok dengan pencarianmu.</div>
    </div>
  </section>

  @guest
    <section id="cara" class="section steps-section">
      <div class="container">
        <h2>Cara kerja</h2>
        <p class="muted">Tiga langkah sederhana untuk menjadwalkan servis motormu.</p>
        <ol class="steps">
          <li><span class="num">1</span><h3>Pilih bengkel & layanan</h3><p>Bandingkan lokasi, jam buka, dan estimasi tarif jasa sebelum berangkat.</p></li>
          <li><span class="num">2</span><h3>Pilih tanggal & jam kosong</h3><p>Slot waktu yang tampil merupakan slot yang tersedia sehingga tidak bentrok.</p></li>
          <li><span class="num">3</span><h3>Datang & tunjukkan tiket</h3><p>Tunjukkan kode booking ke mekanik. Bayar lewat Cash, QRIS, atau Debit.</p></li>
        </ol>
      </div>
    </section>
  @endguest

  @auth
    @include('partials.booking-dialog')
  @endauth
@endsection

@push('scripts')
<script>window.TIMES = @json($times);</script>
@endpush
