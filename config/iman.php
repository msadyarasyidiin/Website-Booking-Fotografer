<?php

return [
    'timezone' => 'Asia/Jakarta',
    'admin_email' => env('IMAN_ADMIN_EMAIL'),
    'admin_password' => env('IMAN_ADMIN_PASSWORD'),
    'whatsapp' => env('IMAN_WHATSAPP', '6282146663459'),
    'categories' => ['Automotive', 'Outdoor', 'Adventure'],
    'seed_demo_orders' => env('IMAN_SEED_DEMO', true),
];
