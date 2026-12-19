<?php

namespace App\Providers;

use App\Services\Auth\FirebaseCustomers;
use App\Services\Auth\FirebaseIdTokens;
// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Auth::viaRequest('firebase', function (Request $request) {
            $claims = app(FirebaseIdTokens::class)->verify($request->bearerToken());
            $user = $claims ? app(FirebaseCustomers::class)->find($claims->sub) : null;

            return $user?->is_active && ! $user->isAdmin() ? $user : null;
        });
    }
}
