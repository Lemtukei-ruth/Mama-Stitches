<?php

return [
    'default_currency' => env('APP_DEFAULT_CURRENCY', 'KES'),

    'supported_currencies' => [
        'KES' => 'Kenyan Shilling (KES)',
        'USD' => 'US Dollar (USD)',
        'EUR' => 'Euro (EUR)',
        'GBP' => 'British Pound (GBP)',
    ],

    'pagination' => [
        'default' => 20,
    ],

    'uploads' => [
        'max_document_kb' => 10240, // 10 MB
        'allowed_document_mimes' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'],
    ],
];
