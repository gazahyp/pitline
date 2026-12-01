<dialog id="bookDlg" class="dlg">
  <form method="POST" action="{{ route('bookings.store') }}" id="bookForm" data-store-action="{{ route('bookings.store') }}">
    @csrf
    <input type="hidden" name="_method" id="fMethod" value="PATCH" disabled>
    <input type="hidden" name="shop_id" id="fShop">
    <input type="hidden" name="date" id="fDate">
    <input type="hidden" name="time" id="fTime">
    <input type="hidden" name="payment_method" id="fPayment" value="cash">
    <button type="button" class="x" aria-label="Tutup" onclick="bookDlg.close()">×</button>
    <p class="eyebrow" id="dlgShopArea"></p>
    <h3 id="dlgShop"></h3>
    <label>Layanan</label>
    <div class="opts" id="svcOpts">
      @foreach ($services as $key => [$label, $price])
        <button type="button" data-s="{{ $key }}" data-price="{{ $price }}" aria-pressed="{{ $key === 'rutin' ? 'true' : 'false' }}">{{ $label }}<small>Rp {{ number_format($price, 0, ',', '.') }}</small></button>
      @endforeach
    </div>
    <div id="svcInputs"></div>
    <div class="two">
      <div><label for="motor">Motor</label><input id="motor" name="motor" required maxlength="60" placeholder="Honda Beat 2021"></div>
      <div><label for="plat">Plat nomor</label><input id="plat" name="plate" required maxlength="15" placeholder="BP 1234 XX"></div>
    </div>
    <label for="notes">Catatan / keluhan (opsional)</label>
    <input id="notes" name="notes" maxlength="300" placeholder="Contoh: tarikan agak berat, rem depan bunyi…">
    <label>Tanggal</label>
    <div class="opts days" id="dayOpts"></div>
    <label>Jam</label>
    <div class="opts times" id="timeOpts"></div>
    <label>Metode pembayaran</label>
    <div class="opts" id="payOpts">
      @foreach ($paymentMethods as $key => [$label, $desc])
        <button type="button" data-p="{{ $key }}" aria-pressed="{{ $key === 'cash' ? 'true' : 'false' }}">{{ $label }}<small>{{ $desc }}</small></button>
      @endforeach
    </div>
    <div class="sum"><span>Estimasi biaya jasa</span><strong id="sumPrice">—</strong></div>
    <button class="btn primary full" id="confirmBtn" disabled>Konfirmasi booking</button>
  </form>
</dialog>
