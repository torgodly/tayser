<?php

declare(strict_types=1);

/*
 * Only the app's own keys; Laravel's English defaults for this file still load underneath.
 */
return [
    // Libyan numbers (propaganistas/laravel-phone's `phone` rule).
    'phone' => 'The :attribute is not valid. Enter a valid Libyan number, such as 091 234 5678.',
    'custom' => [
        'price' => ['decimal' => 'Write the price in dinars with at most three decimals, e.g. 3750.50.'],
        'cash_price' => ['decimal' => 'Write the price in dinars with at most three decimals, e.g. 3750.50.'],
        'variants.*.price' => ['decimal' => 'Write the price in dinars with at most three decimals, e.g. 3750.50.'],
        'compare_at' => ['decimal' => 'Write the amount in dinars with at most three decimals, e.g. 3750.50.'],
        'cost' => ['decimal' => 'Write the amount in dinars with at most three decimals, e.g. 3750.50.'],
        'delivery_fee' => ['decimal' => 'Write the amount in dinars with at most three decimals, e.g. 3750.50.'],
        'cr_number' => ['regex' => 'Enter the register number as written on it: capital Latin letters, digits and dashes, e.g. TRP-2019-04417.'],
        'passport_number' => ['regex' => 'Enter the passport number as written: 6 to 12 capital Latin letters or digits.'],
        'expires_on' => [
            'after' => 'The register has expired. Choose an expiry date after today.',
            'date_format' => 'Choose the :attribute from the calendar.',
        ],
        'birth_date' => [
            'before' => 'The owner must be at least 18 years old.',
            'date_format' => 'Choose the :attribute from the calendar.',
        ],
        'tax_number' => ['regex' => 'The tax number is digits only, 6 to 20 of them.'],
        'trade_name_en' => ['regex' => 'Write the name in Latin letters, e.g. Al Riyada Electronics.'],
        'password' => ['confirmed' => 'The two passwords do not match.', 'min' => 'The password needs at least :min characters.'],
        'file' => ['uploaded' => 'The file could not be uploaded. It must not be larger than 10 MB.'],
        'offers_pickup' => ['accepted_if' => 'Choose at least one pickup method.'],
        'branches' => ['required' => 'Add at least one branch.', 'min' => 'Add at least one branch.'],
        'consents' => ['required' => 'Accept the required terms to continue.'],
    ],
    'attributes' => [
        'phone' => 'phone number',
        'password' => 'password',
        'password_confirmation' => 'password confirmation',
        'token' => 'invitation',
        'code' => 'code',
        'file' => 'file',
        'cr_number' => 'commercial register number',
        'expires_on' => 'expiry date',
        'legal_name' => 'legal name',
        'tax_number' => 'tax number',
        'owner_name' => 'owner name',
        'trade_name' => 'store name in Arabic',
        'trade_name_en' => 'store name in English',
        'store_phone' => 'store phone',
        'category' => 'business type',
        'city' => 'city',
        'description' => 'description',
        'full_name' => 'full name',
        'passport_number' => 'passport number',
        'nationality' => 'nationality',
        'birth_date' => 'date of birth',
        'branches' => 'branches',
        'branches.*.name' => 'branch name',
        'branches.*.address' => 'branch address',
        'branches.*.city' => 'branch city',
        'bank' => 'bank',
        'iban' => 'IBAN',
        'holder_name' => 'account holder name',
        'acceptance_mode' => 'order acceptance',
        'response_hours' => 'response time',
        'plan_months' => 'installment durations',
        'plan_months.*' => 'installment duration',
        'offers_pickup' => 'branch pickup',
        'offers_delivery' => 'delivery',
        'consents' => 'consents',
        'consents.*' => 'consent',
    ],
];
