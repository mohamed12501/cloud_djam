<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Initial administrator account
    |--------------------------------------------------------------------------
    |
    | Read by Database\Seeders\AdminUserSeeder. Values are read through config
    | (not env()) so they keep working after "php artisan config:cache".
    |
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'DJAM Administrator'),
        'email' => env('ADMIN_EMAIL', 'admin@djam-university.edu'),
        'password' => env('ADMIN_PASSWORD'),
    ],
];
