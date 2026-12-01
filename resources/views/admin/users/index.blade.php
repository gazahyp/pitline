@extends('layouts.admin')
@section('title', 'Pengguna')
@section('crumb', 'Kelola')
@section('heading', 'Pengguna')

@section('content')
<form class="toolbar" method="GET">
  <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau email…">
  <select name="role">
    <option value="">Semua peran</option>
    <option value="user" @selected(request('role') === 'user')>Pengguna</option>
    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
  </select>
  <button class="btn primary small">Filter</button>
  @if (request()->hasAny(['q', 'role']))<a href="{{ route('admin.users.index') }}" class="btn ghost small">Reset</a>@endif
</form>

<section class="panel">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nama</th><th>Login via</th><th>No. WA</th><th>Booking</th><th>Bergabung</th><th>Peran</th><th></th></tr></thead>
      <tbody>
        @forelse ($users as $u)
          @php $self = $u->is(auth()->user()); @endphp
          <tr>
            <td><div class="cell-img">
              @if ($u->avatar)<img src="{{ $u->avatar }}" alt="" referrerpolicy="no-referrer" class="round">@else<span class="avatar initial">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>@endif
              <span>{{ $u->name }} @if ($self)<em class="muted">(kamu)</em>@endif<small class="muted block">{{ $u->email }}</small></span>
            </div></td>
            <td>{{ $u->google_id ? 'Google' : 'Email' }}</td>
            <td>{{ $u->phone ?? '—' }}</td>
            <td>{{ $u->bookings_count }}</td>
            <td class="nowrap">{{ $u->created_at->locale('id')->translatedFormat('j M Y') }}</td>
            <td>
              @if ($self)
                <span class="chip warn">Admin</span>
              @else
                <form method="POST" action="{{ route('admin.users.update', $u) }}">
                  @csrf @method('PATCH')
                  <select name="role" class="status-select {{ $u->isAdmin() ? 'warn' : '' }}" onchange="this.form.submit()" aria-label="Peran {{ $u->name }}">
                    <option value="user" @selected(! $u->isAdmin())>Pengguna</option>
                    <option value="admin" @selected($u->isAdmin())>Admin</option>
                  </select>
                </form>
              @endif
            </td>
            <td>
              @unless ($self)
                <form method="POST"
                      action="{{ route('admin.users.destroy', $u) }}"
                      data-confirm="Akun pengguna beserta seluruh riwayat booking-nya akan dihapus permanen."
                      data-confirm-title="Hapus pengguna?"
                      data-confirm-meta="{{ $u->name }} ({{ $u->email }}) · {{ $u->bookings_count }} booking"
                      data-confirm-ok="Ya, hapus">
                  @csrf @method('DELETE')
                  <button class="icon-btn danger" title="Hapus" aria-label="Hapus {{ $u->name }}"><svg viewBox="0 0 20 20"><path d="M4 6h12M8 6V4h4v2M6 6l1 11h6l1-11"/></svg></button>
                </form>
              @endunless
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="empty">Tidak ada pengguna yang cocok.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $users->links('partials.pagination') }}
</section>
@endsection
