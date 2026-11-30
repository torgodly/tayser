<?php

declare(strict_types=1);

namespace App\Enums\Customers;

/**
 * The customer's gender, for Arabic agreement in the copy that names them («ألغت رحاب الطلب»,
 * «أعدنا لها المتاح»). Optional: without it the copy uses the generic masculine. The value is the
 * i18next context the screens pass (`_male`, `_female`).
 */
enum Gender: string
{
    case Male = 'male';
    case Female = 'female';
}
