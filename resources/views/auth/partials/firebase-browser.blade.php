@if (config('firebase.enabled'))
    @php
        $firebaseBrowserConfig = [
            'web' => config('firebase.web'),
            'worker' => route('firebase.worker'),
            'customer' => route('firebase.customer'),
            'home' => route('home'),
        ];
    @endphp
    <script type="application/json" id="firebase-storefront-config">@json($firebaseBrowserConfig)</script>
    <script type="module" src="{{ asset('assets/js/firebase-storefront.js') }}"></script>
@endif
