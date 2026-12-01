@extends('layouts.admin')
@section('title', 'Dashboard')
@section('crumb', 'Ringkasan · '.now()->locale('id')->translatedFormat('l, j F Y'))
@section('heading', 'Halo, '.auth()->user()->firstName())

@section('content')
<div class="kpis">
  @foreach ($stats as $label => $value)
    <div class="kpi"><span>{{ $label }}</span><b>{{ $value }}</b></div>
  @endforeach
</div>

<div class="dash-grid">
  <section class="panel">
    <div class="panel-head"><h2>Booking masuk 7 hari terakhir</h2></div>
    @php $max = max(1, $chart->max('value')); @endphp
    <div class="bars">
      @foreach ($chart as $c)
        <div class="bar-col">
          <span class="bar-val">{{ $c['value'] }}</span>
          <div class="bar" style="height: {{ max(4, $c['value'] / $max * 100) }}%"></div>
          <span class="bar-lbl">{{ $c['label'] }}</span>
        </div>
      @endforeach
    </div>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>Bengkel terlaris</h2><a href="{{ route('admin.shops.index') }}" class="link">Kelola</a></div>
    <ol class="rank">
      @foreach ($topShops as $s)
        <li><img src="{{ asset('images/'.$s->image) }}?v=2" alt=""><span>{{ $s->name }}<small class="muted">{{ $s->area }}</small></span><b>{{ $s->bookings_count }}</b></li>
      @endforeach
    </ol>
  </section>
</div>

<section class="panel" style="margin-top:16px">
  <div class="panel-head"><h2>Booking terbaru</h2><a href="{{ route('admin.bookings.index') }}" class="link">Lihat semua</a></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kode</th><th>Pelanggan</th><th>Bengkel</th><th>Jadwal</th><th>Total</th><th>Status</th></tr></thead>
      <tbody>
        @forelse ($latest as $b)
          <tr>
            <td class="mono">{{ $b->code }}</td>
            <td>{{ $b->user->name }}</td>
            <td>{{ $b->shop->name }}</td>
            <td>{{ $b->date->locale('id')->translatedFormat('j M') }}, {{ $b->time }}</td>
            <td>Rp {{ number_format($b->total, 0, ',', '.') }}</td>
            <td><span class="chip {{ $b->statusClass() }}">{{ $b->statusLabel() }}</span></td>
          </tr>
        @empty
          <tr><td colspan="6" class="empty">Belum ada booking.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
