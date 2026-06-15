<?php

return [
    'accounts_enabled' => env('DEMO_ACCOUNTS_ENABLED', false),
    'accounts' => [
        'owner' => [
            'name' => 'Hotel Owner Demo',
            'email' => env('DEMO_OWNER_EMAIL', 'owner@stayease.test'),
            'password' => env('DEMO_OWNER_PASSWORD'),
            'role' => 'admin',
        ],
        'admin' => [
            'name' => 'System Administrator Demo',
            'email' => env('DEMO_ADMIN_EMAIL', 'admin@stayease.test'),
            'password' => env('DEMO_ADMIN_PASSWORD'),
            'role' => 'admin',
        ],
        'manager' => [
            'name' => 'Hotel Manager Demo',
            'email' => env('DEMO_MANAGER_EMAIL', 'manager@stayease.test'),
            'password' => env('DEMO_MANAGER_PASSWORD'),
            'role' => 'manager',
        ],
        'receptionist' => [
            'name' => 'Receptionist Demo',
            'email' => env('DEMO_RECEPTIONIST_EMAIL', 'receptionist@stayease.test'),
            'password' => env('DEMO_RECEPTIONIST_PASSWORD'),
            'role' => 'receptionist',
        ],
        'housekeeping' => [
            'name' => 'Housekeeping Demo',
            'email' => env('DEMO_HOUSEKEEPING_EMAIL', 'housekeeping@stayease.test'),
            'password' => env('DEMO_HOUSEKEEPING_PASSWORD'),
            'role' => 'housekeeping',
        ],
        'guest' => [
            'name' => 'Guest Demo',
            'email' => env('DEMO_GUEST_EMAIL', 'guest@stayease.test'),
            'password' => env('DEMO_GUEST_PASSWORD'),
            'role' => 'guest',
        ],
    ],
];
