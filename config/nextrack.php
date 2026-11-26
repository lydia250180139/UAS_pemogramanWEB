<?php

return [
    'brand' => [
        'name' => 'NEXTRACK',
        'tagline' => 'Track Every Shipment, Anywhere in the World.',
        'group' => env('NEXTRACK_GROUP', 'A'),
        'corridor' => 'Southeast Asia → Europe',
    ],

    /*
    |--------------------------------------------------------------------------
    | Group A Delay & KPI Configuration
    |--------------------------------------------------------------------------
    */
    'delay_threshold_hours' => (int) env('NEXTRACK_DELAY_THRESHOLD_HOURS', 12),
    'primary_exception' => env('NEXTRACK_PRIMARY_EXCEPTION', 'CUSTOMS_HOLD'),
    'primary_kpi' => env('NEXTRACK_PRIMARY_KPI', 'ON_TIME_DELIVERY_RATE'),

    /*
    |--------------------------------------------------------------------------
    | Delay Severity Rules (Hours)
    | LOW: 0-6 hours | MEDIUM: >6-24 hours | HIGH: >24 hours
    |--------------------------------------------------------------------------
    */
    'severity_rules' => [
        'low_max_hours' => 6,
        'medium_max_hours' => 24,
    ],

    /*
    |--------------------------------------------------------------------------
    | Shipment Lifecycle & Strict Transitions
    |--------------------------------------------------------------------------
    */
    'statuses' => [
        'CREATED',
        'BOOKED',
        'PICKED_UP',
        'IN_TRANSIT',
        'DELIVERED',
    ],

    'status_transitions' => [
        'CREATED' => ['BOOKED'],
        'BOOKED' => ['PICKED_UP'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED' => [],
    ],

    'terminal_statuses' => ['DELIVERED'],

    /*
    |--------------------------------------------------------------------------
    | Exception Types & Lifecycle
    |--------------------------------------------------------------------------
    */
    'exception_types' => [
        'CUSTOMS_HOLD',
        'WEATHER_DELAY',
        'PORT_CONGESTION',
        'DAMAGED',
        'MISROUTED',
        'DOCUMENTATION_ISSUE',
    ],

    'exception_statuses' => [
        'OPEN',
        'INVESTIGATING',
        'RESOLVED',
    ],

    'exception_severities' => [
        'LOW',
        'MEDIUM',
        'HIGH',
    ],

    /*
    |--------------------------------------------------------------------------
    | User Roles
    |--------------------------------------------------------------------------
    */
    'roles' => [
        'ADMIN' => 'admin',
        'OPERATOR' => 'operator',
        'CUSTOMER' => 'customer',
    ],

    /*
    |--------------------------------------------------------------------------
    | International Multi-Currency Rules (Southeast Asia, Europe & USD)
    |--------------------------------------------------------------------------
    */
    'country_currencies' => [
        // Southeast Asia
        'Indonesia' => 'IDR',
        'Singapore' => 'SGD',
        'Malaysia' => 'MYR',
        'Thailand' => 'THB',
        'Vietnam' => 'VND',
        'Philippines' => 'PHP',

        // Europe
        'Netherlands' => 'EUR',
        'Germany' => 'EUR',
        'France' => 'EUR',
        'Belgium' => 'EUR',
        'Italy' => 'EUR',
        'Spain' => 'EUR',
        'United Kingdom' => 'GBP',
        'Switzerland' => 'CHF',
    ],

    'currencies' => [
        'IDR' => [
            'name' => 'Indonesian Rupiah',
            'decimals' => 0,
            'decimal_separator' => ',',
            'thousands_separator' => '.',
        ],
        'SGD' => [
            'name' => 'Singapore Dollar',
            'decimals' => 2,
            'decimal_separator' => '.',
            'thousands_separator' => ',',
        ],
        'MYR' => [
            'name' => 'Malaysian Ringgit',
            'decimals' => 2,
            'decimal_separator' => '.',
            'thousands_separator' => ',',
        ],
        'THB' => [
            'name' => 'Thai Baht',
            'decimals' => 2,
            'decimal_separator' => '.',
            'thousands_separator' => ',',
        ],
        'VND' => [
            'name' => 'Vietnamese Dong',
            'decimals' => 0,
            'decimal_separator' => ',',
            'thousands_separator' => '.',
        ],
        'PHP' => [
            'name' => 'Philippine Peso',
            'decimals' => 2,
            'decimal_separator' => '.',
            'thousands_separator' => ',',
        ],
        'EUR' => [
            'name' => 'Euro',
            'decimals' => 2,
            'decimal_separator' => ',',
            'thousands_separator' => '.',
        ],
        'GBP' => [
            'name' => 'British Pound Sterling',
            'decimals' => 2,
            'decimal_separator' => '.',
            'thousands_separator' => ',',
        ],
        'CHF' => [
            'name' => 'Swiss Franc',
            'decimals' => 2,
            'decimal_separator' => '.',
            'thousands_separator' => "'",
        ],
        'USD' => [
            'name' => 'US Dollar',
            'decimals' => 2,
            'decimal_separator' => '.',
            'thousands_separator' => ',',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | External API Integration Settings
    |--------------------------------------------------------------------------
    */
    'external_apis' => [
        'geocoding' => [
            'url' => env('GEOCODING_API_URL', 'https://nominatim.openstreetmap.org/search'),
            'user_agent' => env('GEOCODING_USER_AGENT', 'NEXTRACK-Logistics/1.0'),
            'timeout' => (int) env('GEOCODING_TIMEOUT', 8),
        ],
        'weather' => [
            'provider' => env('WEATHER_API_PROVIDER', 'open_meteo'),
            'url' => env('WEATHER_API_URL', 'https://api.open-meteo.com/v1/forecast'),
            'openweather_url' => env('OPENWEATHER_API_URL', 'https://api.openweathermap.org/data/2.5/weather'),
            'openweather_key' => env('OPENWEATHER_API_KEY'),
            'timeout' => (int) env('WEATHER_TIMEOUT', 8),
        ],
        'exchange_rate' => [
            'url' => env('EXCHANGE_RATE_API_URL', 'https://api.frankfurter.app/latest'),
            'key' => env('EXCHANGE_RATE_API_KEY'),
            'timeout' => (int) env('EXCHANGE_RATE_TIMEOUT', 8),
        ],
    ],
];
