<?php

return [
    /* COMMON */
 //   'theme' => env('SHOP_THEME', ''),
    'domain' => env('VITE_DOMAIN', ''),
    'yookassa-id' => env('YOOKASSA_SHOP_ID', ''),
    'yookassa-key' => env('YOOKASSA_KEY', ''),
    'telegram-chat-id' => env('TELEGRAM_CHAT_ID', ''),
    'max-chat-id' => env('MAX_CHAT_ID', ''),

    'crm' => [
        'name-crm' => 'shop-L',
        'version' => '0.1',
    ],
    /* PAGINATION */
    'p-list' => 20,
    'p-card' => 9,
    'options-list' => [20, 40, 100, 200, 500],
    'options-card' => [3, 9, 15, 30, 90],


    /* IMAGE */
    //TODO Перенести в DB
    'report' => [
        'supply' => [
            'template' => '/template/accounting/_supply.xlsx',
        ],
        'arrival' => [
            'template' => '/template/accounting/_arrival.xlsx',
        ],
        'surplus' => [
            'template' => '/template/accounting/_surplus.xlsx',
        ],
        'movement' => [
            'template' => '/template/accounting/_movement.xlsx',
        ],
        'departure' => [
            'template' => '/template/accounting/_departure.xlsx',
        ],
        'inventory' => [
            'template' => '/template/accounting/_inventory.xlsx',
        ],
        'utd' => [
            'template' => '/template/accounting/_utd2024.xlsx',
        ],
        'base_path' => '',
        'trade12' => [
            'template' => '/template/_trade12.xlsx',
        ],


        //документы под каждый шаблон
        'invoice' => [
            'template' => '/template/_invoice.xlsx',
            'nordihome' => '/template/_invoice_nordihome.xlsx',
            'nbrussia' => '/template/_invoice_nbrussia.xlsx',
            ],
    ],

    'frontend' => [
        'logo-nav' => '/images/logo-nordi-home-2.svg',
        'brand-alt' => 'NORDI Home',
        'token_dadata' => env('DADATA_TOKEN')
    ],
    'dadata' => [
        'token' => env('DADATA_TOKEN', ''),
        'secret' => env('DADATA_KEY', ''),
    ],
    'tinymce' => env('TINYMCE', ''),

    'analytics' => [
        'session_timeout_minutes' => 30,
    ],
    'storage_driver' => env('PHOTO_STORAGE_DRIVER', 'local'), // local | s3
    's3_disk' => env('PHOTO_S3_DISK', 's3'),
    's3_url_prefix' => env('AWS_URL'), // например https://cdn.example.com

    'mail' => [
        'from' => env('MAIL_FROM_ADDRESS'),
        'notification' => env('MAIL_NOTIFICATION'),
    ],

    'google' => [
        'auth_json' => env('GOOGLE_MERCHANT_SERVICE_ACCOUNT_JSON', ''),
        'merchant_id' => env('GOOGLE_MERCHANT_ACCOUNT_ID', ''),
        'data_sources_id' => env('MERCHANT_DATA_SOURCE_ID', ''),
        'developer_email' => env('GOOGLE_MERCHANT_DEVELOPER_EMAIL', ''),
    ],
];
