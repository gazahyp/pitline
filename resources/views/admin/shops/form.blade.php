@extends('layouts.admin')
@section('title', $shop->exists ? 'Edit bengkel' : 'Tambah bengkel')
@section('crumb', 'Kelola · Bengkel')
@section('heading', $shop->exists ? 'Edit '.$shop->name : 'Tambah bengkel')

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $shop->exists ? route('admin.shops.update', $shop) : route('admin.shops.store') }}" class="form-grid">
  @csrf
  @if ($shop->exists) @method('PUT') @endif

  <section class="panel stack">
    <h2>Informasi bengkel</h2>
    <div>
      <label for="name">Nama bengkel</label>
      <input id="name" name="name" value="{{ old('name', $shop->name) }}" required maxlength="80">
      @error('name')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div class="two">
      <div>
        <label for="area">Daerah</label>
        <input id="area" name="area" value="{{ old('area', $shop->area) }}" required list="areas" placeholder="Batam Centre">
        <datalist id="areas">@foreach (['Batam Centre', 'Nagoya', 'Tiban', 'Batu Aji', 'Sei Beduk', 'Bengkong', 'Sekupang', 'Tanjung Uncang'] as $a)<option value="{{ $a }}">@endforeach</datalist>
      </div>
      <div>
        <label for="hours">Jam buka</label>
        <input id="hours" name="hours" value="{{ old('hours', $shop->hours) }}" required placeholder="08.00–17.00">
      </div>
    </div>
    <div>
      <label for="address">Alamat</label>
      <input id="address" name="address" value="{{ old('address', $shop->address) }}" required maxlength="160">
    </div>
    <div class="three">
      <div><label for="rating">Rating</label><input id="rating" type="number" step="0.1" min="0" max="5" name="rating" value="{{ old('rating', $shop->rating) }}" required></div>
      <div><label for="reviews">Jumlah ulasan</label><input id="reviews" type="number" min="0" name="reviews" value="{{ old('reviews', $shop->reviews) }}" required></div>
      <div><label for="distance_km">Jarak (km)</label><input id="distance_km" type="number" step="0.1" min="0" name="distance_km" value="{{ old('distance_km', $shop->distance_km) }}" required></div>
    </div>
    <div>
      <label for="tags">Spesialisasi <span class="muted">(pisahkan dengan koma)</span></label>
      <input id="tags" name="tags" value="{{ old('tags', implode(', ', $shop->tags ?? [])) }}" placeholder="Honda, Yamaha, Injeksi">
    </div>
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $shop->is_active))> Tampilkan di situs (aktif)</label>
  </section>

  <section class="panel stack">
    <h2>Foto</h2>
    <label class="upload">
      <img id="preview" src="{{ $shop->image ? asset('images/'.$shop->image) : '' }}" alt="" @if (! $shop->image) hidden @endif>
      <span id="uploadHint" @if ($shop->image) hidden @endif>Klik untuk pilih foto<br><small class="muted">JPG/PNG, maks 3 MB</small></span>
      <input type="file" name="image" accept="image/*" @if (! $shop->exists) required @endif
        onchange="const f=this.files[0]; if(f){preview.src=URL.createObjectURL(f); preview.hidden=false; uploadHint.hidden=true}">
    </label>
    @error('image')<p class="err">{{ $message }}</p>@enderror
    @if ($shop->image)<p class="muted" style="font-size:.85rem">Kosongkan jika tidak ingin mengganti foto.</p>@endif

    <div class="form-actions">
      <a href="{{ route('admin.shops.index') }}" class="btn ghost">Batal</a>
      <button class="btn primary">{{ $shop->exists ? 'Simpan perubahan' : 'Tambah bengkel' }}</button>
    </div>
  </section>
</form>
@endsection
