<?php

declare(strict_types=1);

namespace App\Enums\Catalog;

use App\Enums\Concerns\HasTranslatedLabel;

/**
 * A product question's visibility (MW-10.2).
 */
enum ProductQuestionStatus: string
{
    use HasTranslatedLabel;

    case Unanswered = 'unanswered';
    case Published = 'published';
    case Hidden = 'hidden';
}
