<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Shop;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $days = collect(range(6, 0))->map(fn ($i) => today()->subDays($i));
        $perDay = Booking::where('created_at', '>=', today()->subDays(6))
            ->get(['created_at'])
            ->groupBy(fn ($b) => $b->created_at->toDateString())
            ->map->count();

        return view('admin.dashboard', [
            'stats' => [
                'Booking hari ini' => Booking::whereDate('date', today())->count(),
                'Booking aktif' => Booking::whereIn('status', ['pending', 'confirmed', 'in_progress'])->count(),
                'Pendapatan selesai' => 'Rp '.number_format(Booking::where('status', 'done')->sum('total'), 0, ',', '.'),
                'Pengguna' => User::where('role', 'user')->count(),
            ],
            'chart' => $days->map(fn ($d) => ['label' => $d->locale('id')->translatedFormat('D'), 'value' => $perDay[$d->toDateString()] ?? 0]),
            'latest' => Booking::with('shop', 'user')->latest()->take(6)->get(),
            'topShops' => Shop::withCount('bookings')->orderByDesc('bookings_count')->take(5)->get(),
        ]);
    }
}
