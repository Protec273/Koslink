<?php

return [
    'gateway' => env('PAYMENT_DRIVER', 'local'),
    'server_key' => env('MIDTRANS_SERVER_KEY'),
];
