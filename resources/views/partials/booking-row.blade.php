<div class="bk @if (in_array($b->status, ['done', 'cancelled'])) faded @endif" data-history-status="{{ $b->status }}">
  <div class="date"><b>{{ $b->date->format('j') }}</b><span>{{ $b->date->locale('id')->translatedFormat('M') }}</span></div>
  <div>
    <strong>{{ $b->shop->name }}</strong> <span class="muted">· {{ $b->shop->area }} · {{ $b->time }}</span><br>
    <span class="muted" style="font-size:.88rem">{{ $b->serviceNames() }} — {{ $b->motor }} ({{ $b->plate }})</span>
    @if ($b->notes)
      <div class="bk-note">Catatan: {{ $b->notes }}</div>
    @endif
  </div>
  <div>
    <div class="bk-chips">
      <span class="chip {{ $b->statusClass() }}">{{ $b->statusLabel() }}</span>
      <span class="chip {{ $b->paymentStatusClass() }}">{{ $b->paymentStatusLabel() }}</span>
    </div>
    <div class="mono" style="margin-top:6px">#{{ $b->code }} · {{ $b->paymentLabel() }} · Rp {{ number_format($b->total, 0, ',', '.') }}</div>
  </div>
  <div class="bk-actions">
    @if (in_array($b->status, ['pending', 'confirmed', 'in_progress']) && ! $b->isPaid())
      <a href="{{ route('bookings.pay', $b) }}" class="btn primary small">Bayar</a>
    @endif
    <a href="{{ route('bookings.ticket', $b) }}" class="btn ghost small">Tiket</a>
    @if ($cancellable)
      @php
        $editPayload = [
            'id' => $b->id,
            'code' => $b->code,
            'action' => route('bookings.update', $b),
            'shop_id' => $b->shop_id,
            'shop_name' => $b->shop->name,
            'shop_area' => $b->shop->area,
            'shop_rating' => $b->shop->rating,
            'date' => $b->date->toDateString(),
            'time' => $b->time,
            'services' => $b->services,
            'motor' => $b->motor,
            'plate' => $b->plate,
            'payment_method' => $b->payment_method ?? 'cash',
            'notes' => $b->notes,
        ];
      @endphp
      <button type="button" class="btn ghost small" data-edit-booking="{{ json_encode($editPayload) }}">Edit</button>
      <form method="POST"
            action="{{ route('bookings.cancel', $b) }}"
            data-confirm="Booking yang dibatalkan akan melepas slot waktu yang sudah dipesan."
            data-confirm-title="Batalkan booking?"
            data-confirm-meta="#{{ $b->code }} · {{ $b->shop->name }} · {{ $b->date->locale('id')->translatedFormat('j M') }}, {{ $b->time }}"
            data-confirm-ok="Ya, batalkan">
        @csrf @method('PATCH')
        <button class="btn ghost small">Batalkan</button>
      </form>
    @elseif (in_array($b->status, ['done', 'cancelled']))
      @php
        $rebookPayload = [
            'action' => route('bookings.store'),
            'shop_id' => $b->shop_id,
            'shop_name' => $b->shop->name,
            'shop_area' => $b->shop->area,
            'shop_rating' => $b->shop->rating,
            'services' => $b->services,
            'motor' => $b->motor,
            'plate' => $b->plate,
            'payment_method' => $b->payment_method ?? 'cash',
            'notes' => $b->notes,
        ];
      @endphp
      <button type="button" class="btn primary small" data-rebook="{{ json_encode($rebookPayload) }}">Pesan lagi</button>
    @endif
  </div>
</div>
