<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\FirebaseCustomers;
use App\Services\Auth\FirebaseIdTokens;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FirebaseController extends Controller
{
    public function worker(): Response
    {
        abort_unless(config('firebase.enabled'), 404);

        return response()->view('auth.firebase-worker', [], 200, ['Content-Type' => 'application/javascript; charset=UTF-8']);
    }

    public function enroll(Request $request, FirebaseIdTokens $tokens, FirebaseCustomers $customers): JsonResponse
    {
        abort_unless(config('firebase.enabled'), 404);

        $claims = $tokens->verify($request->bearerToken());
        abort_unless($claims, 401, 'Sign in again to continue.');

        $input = $request->validate(['name' => ['nullable', 'string', 'max:255']]);
        $customers->enroll($claims, $input['name'] ?? null);

        return response()->json(['redirect' => $request->session()->pull('url.intended', route('home'))]);
    }
}
