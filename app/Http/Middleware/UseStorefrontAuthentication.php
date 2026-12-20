<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class UseStorefrontAuthentication
{
    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        if (! config('firebase.enabled')) {
            return $next($request);
        }

        abort_if($mode === 'legacy', 404);

        $defaultGuard = Auth::getDefaultDriver();
        Auth::shouldUse('firebase');

        try {
            $response = $next($request);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } finally {
            Auth::guard('firebase')->forgetUser();
            Auth::shouldUse($defaultGuard);
        }
    }
}
