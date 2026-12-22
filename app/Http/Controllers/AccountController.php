<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $addresses = $user->addresses()->orderByDesc('is_default_shipping')->orderBy('id')->get();

        return view('account', [
            'user' => $user,
            'orders' => $user->orders()->with('items')->latest()->limit(20)->get(),
            'ordersCount' => $user->orders()->count(),
            'addressesCount' => $addresses->count(),
            'defaultAddress' => $addresses->first(),
        ]);
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $path = $request->file('avatar')->store('avatars', 'public');

        $user->update(['avatar' => $path]);

        return redirect(route('account').'#account-profile')->with('status', 'avatar-updated');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->update(['avatar' => null]);
        }

        return redirect(route('account').'#account-profile')->with('status', 'avatar-removed');
    }
}
