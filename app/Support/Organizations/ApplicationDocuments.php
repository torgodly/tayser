<?php

declare(strict_types=1);

namespace App\Support\Organizations;

use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\MerchantApplication;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

/**
 * The file rule of application documents: a PDF, JPEG or PNG of at most 10 MB, checked by content.
 */
final class ApplicationDocuments
{
    public static function validate(UploadedFile $file): void
    {
        $rules = ['file' => ['required', 'file', 'mimetypes:'.implode(',', MerchantApplication::DOCUMENT_MIME_TYPES), 'max:'.MerchantApplication::DOCUMENT_MAX_KILOBYTES]];

        if (! $file->isValid() || Validator::make(['file' => $file], $rules)->fails()) {
            throw new OnboardingRefused(OnboardingRefusalReason::InvalidDocument);
        }
    }
}
