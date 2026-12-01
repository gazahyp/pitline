<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $shops = Shop::withCount('bookings')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('area', 'like', "%$s%")))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.shops.index', compact('shops'));
    }

    public function create()
    {
        return view('admin.shops.form', ['shop' => new Shop(['rating' => 4.5, 'reviews' => 0, 'distance_km' => 1, 'hours' => '08.00–17.00', 'tags' => [], 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        Shop::create($this->validated($request, true));

        return redirect()->route('admin.shops.index')->with('toast', 'Bengkel ditambahkan.');
    }

    public function edit(Shop $shop)
    {
        return view('admin.shops.form', compact('shop'));
    }

    public function update(Request $request, Shop $shop)
    {
        $shop->update($this->validated($request, false));

        return redirect()->route('admin.shops.index')->with('toast', 'Bengkel diperbarui.');
    }

    public function destroy(Shop $shop)
    {
        $shop->delete();

        return back()->with('toast', "Bengkel {$shop->name} dihapus.");
    }

    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'area' => 'required|string|max:40',
            'address' => 'required|string|max:160',
            'rating' => 'required|numeric|between:0,5',
            'reviews' => 'required|integer|min:0',
            'distance_km' => 'required|numeric|between:0,99',
            'hours' => 'required|string|max:30',
            'tags' => 'nullable|string|max:120',
            'image' => ($creating ? 'required' : 'nullable').'|image|max:3072',
        ]);

        $data['tags'] = collect(explode(',', $data['tags'] ?? ''))->map(fn ($t) => trim($t))->filter()->values()->all();
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $name = 'shop-'.Str::random(10).'.'.$request->file('image')->extension();
            $request->file('image')->move(public_path('images'), $name);
            $data['image'] = $name;
        } else {
            unset($data['image']);
        }

        return $data;
    }
}
