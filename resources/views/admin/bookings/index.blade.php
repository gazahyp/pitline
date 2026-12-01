@extends('layouts.admin')
@section('title', 'Booking')
@section('crumb', 'Kelola')
@section('heading', 'Booking')

@section('content')
<form class="toolbar" method="GET">
  <input name="q" value="{{ request('q') }}" placeholder="Cari kode, plat, atau nama pelanggan…">
  <select name="status">
    <option value="">Semua status</option>
    @foreach (\App\Models\Booking::STATUSES as $key => [$label])
      <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
    @endforeach
  </select>
  <select name="shop">
    <option value="">Semua bengkel</option>
    @foreach ($shops as $s)<option value="{{ $s->id }}" @selected(request('shop') == $s->id)>{{ $s->name }}</option>@endforeach
  </select>
  <select name="payment_method">
    <option value="">Semua pembayaran</option>
    @foreach (\App\Models\Booking::PAYMENT_METHODS as $key => [$label])
      <option value="{{ $key }}" @selected(request('payment_method') === $key)>{{ $label }}</option>
    @endforeach
  </select>
  <button class="btn primary small">Filter</button>
  @if (request()->hasAny(['q', 'status', 'shop', 'payment_method']))<a href="{{ route('admin.bookings.index') }}" class="btn ghost small">Reset</a>@endif
</form>

<section class="panel">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kode</th><th>Pelanggan</th><th>Motor</th><th>Bengkel</th><th>Jadwal</th><th>Layanan</th><th>Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @forelse ($bookings as $b)
          <tr>
            <td class="mono">{{ $b->code }}</td>
            <td>{{ $b->user->name }}<small class="muted block">{{ $b->user->email }}</small></td>
            <td>{{ $b->motor }}<small class="muted block">{{ $b->plate }}</small></td>
            <td>{{ $b->shop->name }}</td>
            <td class="nowrap">{{ $b->date->locale('id')->translatedFormat('j M Y') }}<small class="muted block">{{ $b->time }}</small></td>
            <td class="wrap">
              {{ $b->serviceNames() }}
              @if ($b->notes)<small class="muted block">Catatan: {{ $b->notes }}</small>@endif
            </td>
            <td class="nowrap">
              Rp {{ number_format($b->total, 0, ',', '.') }}
              <small class="muted block" style="margin-bottom:4px">{{ $b->paymentLabel() }}</small>
              <form method="POST" action="{{ route('admin.bookings.update', $b) }}">
                @csrf @method('PATCH')
                <select name="payment_status" class="status-select {{ $b->paymentStatusClass() }}" onchange="this.form.submit()" aria-label="Ubah pembayaran {{ $b->code }}">
                  @foreach (\App\Models\Booking::PAYMENT_STATUSES as $key => [$label])
                    <option value="{{ $key }}" @selected(($b->payment_status ?? 'unpaid') === $key)>{{ $label }}</option>
                  @endforeach
                </select>
              </form>
            </td>
            <td>
              <form method="POST" action="{{ route('admin.bookings.update', $b) }}">
                @csrf @method('PATCH')
                <select name="status" class="status-select {{ $b->statusClass() }}" onchange="this.form.submit()" aria-label="Ubah status {{ $b->code }}">
                  @foreach (\App\Models\Booking::STATUSES as $key => [$label])
                    <option value="{{ $key }}" @selected($b->status === $key)>{{ $label }}</option>
                  @endforeach
                </select>
              </form>
            </td>
            <td class="nowrap">
              <div class="row-actions">
                <a href="{{ route('bookings.ticket', [$b, 'from' => 'admin']) }}" class="icon-btn" title="Lihat tiket" aria-label="Tiket {{ $b->code }}"><svg viewBox="0 0 20 20"><path d="M4 5h12v4a2 2 0 0 0 0 4v4H4v-4a2 2 0 0 0 0-4V5z"/></svg></a>
                <form method="POST"
                      class="inline"
                      action="{{ route('admin.bookings.destroy', $b) }}"
                      data-confirm="Data booking yang dihapus tidak dapat dikembalikan."
                      data-confirm-title="Hapus booking?"
                      data-confirm-meta="#{{ $b->code }} · {{ $b->shop->name }} · {{ $b->user->name }}"
                      data-confirm-ok="Ya, hapus">
                  @csrf @method('DELETE')
                  <button class="icon-btn danger" title="Hapus" aria-label="Hapus {{ $b->code }}"><svg viewBox="0 0 20 20"><path d="M4 6h12M8 6V4h4v2M6 6l1 11h6l1-11"/></svg></button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="9" class="empty">Tidak ada booking yang cocok.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $bookings->links('partials.pagination') }}
</section>
@endsection
