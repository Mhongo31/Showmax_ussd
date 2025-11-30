<?php

return [
    'currency_symbol' => 'K',
    
    // Airtime Purchase API Configuration
    'airtime_api_url' => env('AIRTIME_API_URL', 'http://10.110.17.102:8011/offersubscriptionservice/v1/activatebundle'),
    'airtime_api_username' => env('AIRTIME_API_USERNAME', 'myhome'),
    'airtime_api_password' => env('AIRTIME_API_PASSWORD', 'myhome@567'),
    'airtime_api_timeout' => env('AIRTIME_API_TIMEOUT', 30), // Timeout in seconds
    
    // Legacy bundles config (kept for backward compatibility, but now using database)
    'bundles' => [
        [
            'id' => 'K20-500MB-ENT-WEEKLY',
            'price' => 20,
            'data' => '500MB',
            'category' => 'Entertainment',
            'validity' => 'Weekly',
            'label' => 'K20 | 500MB | Entertainment | Weekly',
        ],
        [
            'id' => 'K25-1GB-ENT-WEEKLY',
            'price' => 25,
            'data' => '1GB',
            'category' => 'Entertainment',
            'validity' => 'Weekly',
            'label' => 'K25 | 1GB | Entertainment | Weekly',
        ],
        [
            'id' => 'K80-2GB-ENT-MONTHLY',
            'price' => 80,
            'data' => '2GB',
            'category' => 'Entertainment',
            'validity' => 'Monthly',
            'label' => 'K80 | 2GB | Entertainment | Monthly',
        ],
        [
            'id' => 'K70-500MB-ENT-MONTHLY',
            'price' => 70,
            'data' => '500MB',
            'category' => 'Entertainment',
            'validity' => 'Monthly',
            'label' => 'K70 | 500MB | Entertainment | Monthly',
        ],
        [
            'id' => 'K110-4GB-PL-MONTHLY',
            'price' => 110,
            'data' => '4GB',
            'category' => 'Premier League',
            'validity' => 'Monthly',
            'label' => 'K110 | 4GB | Premier League | Monthly',
        ],
        [
            'id' => 'K90-500MB-PL-MONTHLY',
            'price' => 90,
            'data' => '500MB',
            'category' => 'Premier League',
            'validity' => 'Monthly',
            'label' => 'K90 | 500MB | Premier League | Monthly',
        ],
        [
            'id' => 'K110-0GB-ENT-MONTHLY',
            'price' => 110,
            'data' => '0GB',
            'category' => 'Entertainment',
            'validity' => 'Monthly',
            'label' => 'K110 | 0GB | Entertainment | Monthly',
        ],
        [
            'id' => 'K155-4GB-ENT-PL-MONTHLY',
            'price' => 155,
            'data' => '4GB',
            'category' => 'Entertainment + Premier League',
            'validity' => 'Monthly',
            'label' => 'K155 | 4GB | Entertainment + Premier League | Monthly',
        ],
        [
            'id' => 'K170-0GB-ENT-PL-MONTHLY',
            'price' => 170,
            'data' => '0GB',
            'category' => 'Entertainment + Premier League',
            'validity' => 'Monthly',
            'label' => 'K170 | 0GB | Entertainment + Premier League | Monthly',
        ],
    ],
];


