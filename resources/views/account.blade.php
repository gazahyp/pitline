@extends('layouts.app')
@section('title', 'Booking Saya — PitLine')

@section('content')
<section class="section">
  <div class="container">
    <div class="account-head">
      @if (auth()->user()->avatar)
        <img src="{{ auth()->user()->avatar }}" alt="" referrerpolicy="no-referrer" class="big-avatar">
      @else
        <span class="avatar big-avatar initial">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
      @endif
      <div>
        <p class="eyebrow">Akun pengguna</p>
        <h1 class="h-page">{{ auth()->user()->name }}</h1>
        <p class="muted">{{ auth()->user()->email }} @if (auth()->user()->phone) · {{ auth()->user()->phone }} @endif</p>
      </div>
      <dl class="mini-stats">
        <div><dt>{{ $upcoming->count() }}</dt><dd>Aktif</dd></div>
        <div><dt>{{ $history->where('status', 'done')->count() }}</dt><dd>Selesai</dd></div>
      </dl>
    </div>

    <div class="section-head" style="margin-top:36px">
      <h2>Jadwal mendatang</h2>
      <a href="{{ route('home') }}#bengkel" class="btn primary small">+ Booking baru</a>
    </div>
    <div class="bookings">
      @forelse ($upcoming as $b)
        @include('partials.booking-row', ['b' => $b, 'cancellable' => in_array($b->status, ['pending', 'confirmed'])])
      @empty
        <div class="empty">Belum ada jadwal servis aktif. <a class="link" href="{{ route('home') }}#bengkel">Pilih bengkel</a> untuk membuat booking.</div>
      @endforelse
    </div>

    <div class="section-head" style="margin-top:44px">
      <div>
        <h2>Riwayat servis</h2>
        @if ($history->isNotEmpty())
          <p class="muted" style="font-size:.9rem">Total transaksi selesai: <b>Rp {{ number_format($history->where('status', 'done')->sum('total'), 0, ',', '.') }}</b></p>
        @endif
      </div>
      @if ($history->isNotEmpty())
        <div class="filters" id="historyFilters" role="tablist" aria-label="Filter riwayat">
          <button type="button" data-hs="all" aria-selected="true">Semua ({{ $history->count() }})</button>
          <button type="button" data-hs="done" aria-selected="false">Selesai ({{ $history->where('status', 'done')->count() }})</button>
          <button type="button" data-hs="cancelled" aria-selected="false">Dibatalkan ({{ $history->where('status', 'cancelled')->count() }})</button>
        </div>
      @endif
    </div>
    <div class="bookings" id="historyList">
      @forelse ($history as $b)
        @include('partials.booking-row', ['b' => $b, 'cancellable' => false])
      @empty
        <div class="empty">Belum ada riwayat servis yang selesai atau dibatalkan.</div>
      @endforelse
    </div>
  </div>
</section>

@include('partials.booking-dialog')
@endsection

@push('scripts')
<script>window.TIMES = @json($times);</script>
@endpush
