<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Http\Resources\OrderResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AccountController extends Controller
{
    /**
     * Dashboard data: profile, counts, default address and the latest orders.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $addresses = $user->addresses()->orderByDesc('is_default_shipping')->orderBy('id')->get();
        $orders = $user->orders()->with('items')->latest()->orderByDesc('id')->limit(5)->get();

        return response()->json([
            'success' => true,
            'user' => $this->userData($user),
            'orders_count' => $user->orders()->count(),
            'addresses_count' => $addresses->count(),
            'default_address' => $addresses->isEmpty() ? null : (new AddressResource($addresses->first()))->resolve(),
            'recent_orders' => $orders->map(fn ($order) => (new OrderResource($order))->withoutItems()->resolve())->values(),
        ]);
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->update(['avatar' => $request->file('avatar')->store('avatars', 'public')]);

        return response()->json([
            'success' => true,
            'message' => 'Profile photo updated.',
            'user' => $this->userData($user->fresh()),
        ]);
    }

    public function destroyAvatar(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->update(['avatar' => null]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile photo removed.',
            'user' => $this->userData($user->fresh()),
        ]);
    }

    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => $user->avatar_url,
        ];
    }
}
