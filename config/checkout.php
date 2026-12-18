<?php

return [
    // The storefront catalog is priced in USD.
    'currency' => 'USD',
    'shipping_charge' => env('CHECKOUT_SHIPPING_CHARGE', '5.00'),
    'free_shipping_subtotal' => env('CHECKOUT_FREE_SHIPPING_SUBTOTAL', '100.00'),
];
