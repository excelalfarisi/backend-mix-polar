<?php

$isProduction = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);

return [
    'is_production' => $isProduction,
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    // Snap.js is loaded in the client portal to show Midtrans as an in-page popup.
    'snap_js_url' => $isProduction
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js',
    // Midtrans changed HTTP notification signing to a separate Signature Secret Key on 28 Oct 2026.
    'signature_key' => env('MIDTRANS_SIGNATURE_KEY'),
    // Optional temporary key during an explicit key rotation only.
    'previous_signature_key' => env('MIDTRANS_PREVIOUS_SIGNATURE_KEY'),
    'snap_base_url' => $isProduction
        ? 'https://app.midtrans.com'
        : 'https://app.sandbox.midtrans.com',
    'api_base_url' => $isProduction
        ? 'https://api.midtrans.com'
        : 'https://api.sandbox.midtrans.com',
    // Snap channel IDs: QRIS and BNI Virtual Account.
    'enabled_payments' => ['other_qris', 'bni_va'],
];
