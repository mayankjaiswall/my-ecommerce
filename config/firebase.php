<?php

return [
    'enabled' => env('FIREBASE_STOREFRONT_AUTH', false),

    'web' => [
        'apiKey' => env('FIREBASE_API_KEY'),
        'authDomain' => env('FIREBASE_AUTH_DOMAIN'),
        'projectId' => env('FIREBASE_PROJECT_ID'),
        'appId' => env('FIREBASE_APP_ID'),
    ],

    'google' => env('FIREBASE_GOOGLE_SIGN_IN', true),
    'facebook' => env('FIREBASE_FACEBOOK_SIGN_IN', false),
];
