<?php
declare(strict_types=1);

$root = dirname(__DIR__);

return [
    'name'        => 'Mati City Barbershop & Salon Locator',
    'tagline'     => 'Barbershop & Salon Locator',
    'city'        => 'Mati City',
    'province'    => 'Davao Oriental',
    'description' => 'Discover trusted barbershops and salons across Mati City, Davao Oriental. Find services, prices, reviews and directions on an interactive map.',
    'base_url'    => rtrim((string) (getenv('APP_URL') ?: ''), '/'),
    'db_path'     => $root . '/database/database.sqlite',
    'upload_dir'  => $root . '/public/uploads',
    'upload_url'  => '/uploads',
    'max_upload'  => 5 * 1024 * 1024,
    'per_page'    => 9,
    'admin_per_page' => 15,
    'center'      => ['lat' => 6.9533, 'lng' => 126.2166],
    'city_bounds' => [
        'south' => 6.82,
        'west'  => 126.10,
        'north' => 7.05,
        'east'  => 126.34,
    ],
    'timezone'    => 'Asia/Manila',
    'debug'       => (getenv('APP_DEBUG') === '1'),
    'api_rate_limit' => max(1, (int) (getenv('API_RATE_LIMIT') ?: 120)),
    'api_allowed_origin' => trim((string) (getenv('API_ALLOWED_ORIGIN') ?: '')),
    'remember_days' => max(1, (int) (getenv('REMEMBER_DAYS') ?: 30)),
];
