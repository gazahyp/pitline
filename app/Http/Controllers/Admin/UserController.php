<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::withCount('bookings')
            ->when($request->role, fn ($q, $r) => $q->where('role', $r))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'Tidak bisa mengubah peran akun sendiri.');
        $user->role = $request->validate(['role' => ['required', Rule::in(['user', 'admin'])]])['role'];
        $user->save();

        return back()->with('toast', "{$user->name} sekarang ".($user->isAdmin() ? 'admin' : 'pengguna').'.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'Tidak bisa menghapus akun sendiri.');
        $user->delete();

        return back()->with('toast', "Pengguna {$user->name} dihapus.");
    }
}
