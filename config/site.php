<?php

return [

    'saas_name' => env('SAAS_NAME', 'clemtrib'),

    'facebook' => env('FACEBOOK'),
    'github' => env('GITHUB'),
    'linkedin' => env('LINKEDIN'),
    'tjm' => env('TJM'),
    'phone' => env('PHONE'),

    'billing' => [
        'email' => env('BILLING_EMAIL'),
        'fullname' => env('BILLING_FULLNAME'),
        'address_line_1' => env('BILLING_ADDRESS_LINE_1'),
        'address_line_2' => env('BILLING_ADDRESS_LINE_2'),
        'zip_code' => env('BILLING_ZIP_CODE'),
        'city' => env('BILLING_CITY'),
        'province' => env('BILLING_PROVINCE'),
        'country' => env('BILLING_COUNTRY'),
    ],

];
