<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = Booking::with('shop', 'user')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->shop, fn ($q, $s) => $q->where('shop_id', $s))
            ->when($request->payment_method, fn ($q, $p) => $q->where('payment_method', $p))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('code', 'like', "%$s%")->orWhere('plate', 'like', "%$s%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$s%"))))
            ->orderByDesc('date')->orderBy('time')
            ->paginate(12)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'shops' => Shop::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(array_keys(Booking::STATUSES))],
            'payment_status' => ['sometimes', 'required', Rule::in(array_keys(Booking::PAYMENT_STATUSES))],
        ]);

        if (isset($data['payment_status'])) {
            $data['paid_at'] = $data['payment_status'] === 'paid' ? ($booking->paid_at ?? now()) : null;
            $data['payment_ref'] = $data['payment_status'] === 'paid'
                ? ($booking->payment_ref ?? Str::upper($booking->payment_method ?? 'cash').'-KASIR')
                : null;
        }

        $booking->update($data);

        if (isset($data['payment_status'])) {
            return back()->with('toast', "Pembayaran {$booking->code} → ".Booking::PAYMENT_STATUSES[$data['payment_status']][0].'.');
        }

        return back()->with('toast', "Status {$booking->code} → ".Booking::STATUSES[$data['status']][0].'.');
    }

    public function destroy(Booking $booking)
    {
        $booking->delete();

        return back()->with('toast', "Booking {$booking->code} dihapus.");
    }
}
