@extends('layouts.admin')
@section('title', 'Bengkel')
@section('crumb', 'Kelola')
@section('heading', 'Bengkel mitra')
@section('actions')<a href="{{ route('admin.shops.create') }}" class="btn primary small">+ Tambah bengkel</a>@endsection

@section('content')
<form class="toolbar" method="GET">
  <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau daerah…">
  <button class="btn primary small">Cari</button>
  @if (request('q'))<a href="{{ route('admin.shops.index') }}" class="btn ghost small">Reset</a>@endif
</form>

<section class="panel">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Bengkel</th><th>Daerah</th><th>Rating</th><th>Jam buka</th><th>Booking</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @forelse ($shops as $s)
          <tr>
            <td><div class="cell-img"><img src="{{ asset('images/'.$s->image) }}?v=2" alt=""><span>{{ $s->name }}<small class="muted block">{{ $s->address }}</small></span></div></td>
            <td>{{ $s->area }}<small class="muted block">{{ $s->distance_km }} km</small></td>
            <td>★ {{ $s->rating }}<small class="muted block">{{ $s->reviews }} ulasan</small></td>
            <td>{{ $s->hours }}</td>
            <td>{{ $s->bookings_count }}</td>
            <td><span class="chip {{ $s->is_active ? 'ok' : 'bad' }}">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
            <td>
              <div class="row-actions">
                <a href="{{ route('admin.shops.edit', $s) }}" class="icon-btn" title="Edit" aria-label="Edit {{ $s->name }}"><svg viewBox="0 0 20 20"><path d="M4 16l1-4 8-8 3 3-8 8zM12 5l3 3"/></svg></a>
                <form method="POST"
                      action="{{ route('admin.shops.destroy', $s) }}"
                      data-confirm="Semua booking yang terdaftar di bengkel ini akan ikut terhapus permanen."
                      data-confirm-title="Hapus bengkel?"
                      data-confirm-meta="{{ $s->name }} ({{ $s->area }}) · {{ $s->bookings_count }} booking"
                      data-confirm-ok="Ya, hapus">
                  @csrf @method('DELETE')
                  <button class="icon-btn danger" title="Hapus" aria-label="Hapus {{ $s->name }}"><svg viewBox="0 0 20 20"><path d="M4 6h12M8 6V4h4v2M6 6l1 11h6l1-11"/></svg></button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="empty">Belum ada bengkel.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $shops->links('partials.pagination') }}
</section>
@endsection
