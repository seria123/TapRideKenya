<?php

return [
    'enabled' => env('DARAJA_ENABLED', false),
    'environment' => env('DARAJA_ENVIRONMENT', 'sandbox'),
    'consumer_key' => env('DARAJA_CONSUMER_KEY'),
    'consumer_secret' => env('DARAJA_CONSUMER_SECRET'),
    'short_code' => env('DARAJA_SHORT_CODE'),
    'passkey' => env('DARAJA_PASSKEY'),
    'callback_url' => env('DARAJA_CALLBACK_URL'),
];
