<?php

declare(strict_types=1);

namespace App\Support\Organizations;

use App\Contracts\Organizations\DocumentReader;
use App\Data\Organizations\CommercialRegisterReading;
use App\Data\Organizations\PassportReading;
use Illuminate\Http\UploadedFile;

/**
 * The fallback reader: it extracts nothing, so the applicant types every field (ADR 0001 §9).
 */
final class ManualEntryDocumentReader implements DocumentReader
{
    public function readCommercialRegister(UploadedFile $image): CommercialRegisterReading
    {
        return new CommercialRegisterReading;
    }

    public function readPassport(UploadedFile $image): PassportReading
    {
        return new PassportReading;
    }
}
