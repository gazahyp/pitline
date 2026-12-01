<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Shop;
use App\Models\User;
use App\Notifications\NewBookingNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function home(Request $request)
    {
        $shops = Shop::where('is_active', true)->orderBy('distance_km')->get();
        $user = $request->user();
        $userBookings = $user ? $user->bookings()->with('shop')->get() : collect();
        $upcoming = $userBookings
            ->whereIn('status', ['pending', 'confirmed', 'in_progress'])
            ->sortBy(fn ($b) => $b->date->toDateString().' '.$b->time);

        return view('home', [
            'shops' => $shops,
            'areas' => $shops->pluck('area')->unique()->values(),
            'services' => Booking::SERVICES,
            'times' => Booking::TIMES,
            'paymentMethods' => Booking::PAYMENT_METHODS,
            'totalDone' => Booking::where('status', 'done')->count() + 3180,
            'nextBooking' => $upcoming->first(),
            'unpaidBooking' => $upcoming->first(fn ($b) => ! $b->isPaid()),
            'userActiveCount' => $upcoming->count(),
            'userDoneCount' => $userBookings->where('status', 'done')->count(),
            'userUnpaidCount' => $upcoming->filter(fn ($b) => ! $b->isPaid())->count(),
        ]);
    }

    public function mine(Request $request)
    {
        $bookings = $request->user()->bookings()->with('shop')->get();

        return view('account', [
            'upcoming' => $bookings->whereIn('status', ['pending', 'confirmed', 'in_progress']),
            'history' => $bookings->whereIn('status', ['done', 'cancelled']),
            'services' => Booking::SERVICES,
            'times' => Booking::TIMES,
            'paymentMethods' => Booking::PAYMENT_METHODS,
        ]);
    }

    /** Slot yang sudah terisi untuk satu bengkel, 7 hari ke depan. */
    public function slots(Request $request, Shop $shop)
    {
        return Booking::where('shop_id', $shop->id)
            ->where('status', '!=', 'cancelled')
            ->when($request->integer('ignore'), fn ($q, $id) => $q->where('id', '!=', $id))
            ->whereBetween('date', [today(), today()->addDays(6)])
            ->get(['date', 'time'])
            ->map(fn ($b) => $b->date->toDateString().' '.$b->time);
    }

    public function store(Request $request)
    {
        $data = $this->validateBooking($request, requireShop: true);

        if ($this->slotTaken((int) $data['shop_id'], $data['date'], $data['time'])) {
            return back()->with('toast', 'Slot itu barusan diambil orang lain, pilih jam lain ya.');
        }

        $booking = $request->user()->bookings()->create([
            ...$data,
            'plate' => Str::upper($data['plate']),
            'payment_method' => $data['payment_method'] ?? 'cash',
            'payment_status' => 'unpaid',
            'code' => 'PLT-'.Str::upper(Str::random(5)),
            'status' => 'pending',
            'total' => $this->servicesTotal($data['services']),
        ]);

        $booking->load(['shop', 'user']);
        Notification::send(User::where('role', 'admin')->get(), new NewBookingNotification($booking));

        return redirect()->route('bookings.pay', $booking)->with('toast', "Booking {$booking->code} dibuat. Silakan selesaikan pembayaran.");
    }

    public function payShow(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        abort_if($booking->status === 'cancelled', 422, 'Booking yang dibatalkan tidak bisa dibayar.');

        $booking->load(['shop', 'user']);

        return view('pay', [
            'booking' => $booking,
            'paymentMethods' => Booking::PAYMENT_METHODS,
        ]);
    }

    public function payConfirm(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        abort_if($booking->status === 'cancelled', 422, 'Booking yang dibatalkan tidak bisa dibayar.');

        if ($booking->isPaid()) {
            return redirect()->route('account')->with('toast', "Booking {$booking->code} sudah lunas.");
        }

        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(Booking::PAYMENT_METHODS))],
        ]);

        if ($data['payment_method'] === 'cash') {
            $booking->update([
                'payment_method' => 'cash',
                'payment_status' => 'unpaid',
                'paid_at' => null,
                'payment_ref' => null,
            ]);

            return redirect()->route('account')->with('toast', "Metode Cash dipilih untuk #{$booking->code}. Bayar tunai di kasir {$booking->shop->name} setelah servis.");
        }

        $ref = Str::upper($data['payment_method']).'-'.Str::upper(Str::random(6));

        if ($data['payment_method'] === 'debit') {
            $card = $request->validate([
                'card_holder' => 'required|string|max:60',
                'card_number' => ['required', 'regex:/^[\d\s-]{12,23}$/'],
                'card_exp' => ['required', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/'],
                'card_cvv' => 'required|digits_between:3,4',
            ], [
                'card_holder.required' => 'Nama pemilik kartu wajib diisi.',
                'card_number.regex' => 'Nomor kartu debit harus 12–19 digit.',
                'card_exp.regex' => 'Masa berlaku kartu gunakan format MM/YY.',
                'card_cvv.digits_between' => 'CVV harus 3 atau 4 digit.',
            ]);
            $digits = preg_replace('/\D+/', '', $card['card_number']);
            if (strlen($digits) < 12 || strlen($digits) > 19) {
                return back()->withErrors(['card_number' => 'Nomor kartu debit harus 12–19 digit.'])->withInput();
            }
            $ref = 'DEBIT-****'.substr($digits, -4);
        }

        $booking->update([
            'payment_method' => $data['payment_method'],
            'payment_status' => 'paid',
            'paid_at' => now(),
            'payment_ref' => $ref,
        ]);

        return redirect()->route('account')->with('toast', "Pembayaran #{$booking->code} via {$booking->paymentLabel()} berhasil (Lunas).");
    }

    public function update(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        abort_unless(in_array($booking->status, ['pending', 'confirmed'], true), 422, 'Booking ini sudah tidak bisa diubah.');

        $data = $this->validateBooking($request);

        if ($this->slotTaken($booking->shop_id, $data['date'], $data['time'], $booking->id)) {
            return back()->with('toast', 'Slot itu barusan diambil orang lain, pilih jam lain ya.');
        }

        $booking->update([
            ...$data,
            'plate' => Str::upper($data['plate']),
            'payment_method' => $data['payment_method'] ?? $booking->payment_method ?? 'cash',
            'total' => $this->servicesTotal($data['services']),
        ]);

        return redirect()->route('account')->with('toast', "Booking {$booking->code} diperbarui ({$booking->date->locale('id')->translatedFormat('j M')}, {$booking->time}).");
    }

    public function ticket(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        $booking->load(['shop', 'user']);

        return view('ticket', ['booking' => $booking]);
    }

    public function cancel(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        abort_unless(in_array($booking->status, ['pending', 'confirmed'], true), 422, 'Booking ini sudah tidak bisa dibatalkan.');
        $booking->update(['status' => 'cancelled']);

        return back()->with('toast', 'Booking dibatalkan.');
    }

    /** Validasi payload booking untuk buat baru maupun ubah jadwal. */
    private function validateBooking(Request $request, bool $requireShop = false): array
    {
        $rules = [
            'date' => 'required|date|after_or_equal:today|before_or_equal:'.today()->addDays(6)->toDateString(),
            'time' => ['required', Rule::in(Booking::TIMES)],
            'services' => 'required|array|min:1',
            'services.*' => [Rule::in(array_keys(Booking::SERVICES))],
            'motor' => 'required|string|max:60',
            'plate' => 'required|string|max:15',
            'payment_method' => ['nullable', Rule::in(array_keys(Booking::PAYMENT_METHODS))],
            'notes' => 'nullable|string|max:300',
        ];

        if ($requireShop) {
            $rules['shop_id'] = ['required', Rule::exists('shops', 'id')->where('is_active', true)];
        }

        return $request->validate($rules);
    }

    private function slotTaken(int $shopId, string $date, string $time, ?int $ignoreId = null): bool
    {
        return Booking::where('shop_id', $shopId)
            ->whereDate('date', $date)
            ->where('time', $time)
            ->where('status', '!=', 'cancelled')
            ->when($ignoreId, fn ($q, $id) => $q->where('id', '!=', $id))
            ->exists();
    }

    private function servicesTotal(array $services): int
    {
        return collect($services)->sum(fn ($s) => Booking::SERVICES[$s][1]);
    }
}
