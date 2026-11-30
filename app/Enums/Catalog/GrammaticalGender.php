<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

/**
 * The grammatical gender of a product's noun, for Arabic agreement in the copy about it («نفدت
 * الغسالة», «نفد التلفزيون»). Optional: without it the copy uses the masculine with «المنتج». The value is
 * the i18next context the screens pass (`_masculine`, `_feminine`). Broken plurals of things
 * («السماعات») agree in the feminine.
 */
enum GrammaticalGender: string
{
    case Masculine = 'masculine';
    case Feminine = 'feminine';
}
