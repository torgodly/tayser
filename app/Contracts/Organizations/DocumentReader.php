<?php

declare(strict_types=1);

namespace App\Contracts\Organizations;

use App\Data\Organizations\CommercialRegisterReading;
use App\Data\Organizations\PassportReading;
use App\Exceptions\Organizations\OnboardingRefused;
use Illuminate\Http\UploadedFile;

/**
 * Reads the commercial register and the owner's passport page (MRZ) from a photo (ADR 0001 §9).
 * It only proposes values: the applicant confirms or corrects every field before it is saved. The
 * manual-entry driver proposes nothing until an OCR provider is chosen.
 */
interface DocumentReader
{
    /**
     * @throws OnboardingRefused when the image cannot be read or the service does not answer
     */
    public function readCommercialRegister(UploadedFile $image): CommercialRegisterReading;

    /**
     * @throws OnboardingRefused when the image cannot be read or the service does not answer
     */
    public function readPassport(UploadedFile $image): PassportReading;
}
