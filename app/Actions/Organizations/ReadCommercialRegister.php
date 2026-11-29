<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Contracts\Organizations\DocumentReader;
use App\Data\Organizations\CommercialRegisterReading;
use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Organizations\ApplicationDocumentType;
use App\Models\MerchantApplication;
use App\Support\Organizations\ApplicationDocuments;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Step 1 (MW-0.4): the photo of the commercial register is read automatically and kept as the
 * application's register document. The values come back as proposals for the applicant to confirm
 * or correct («مُلئت تلقائياً من صورة السجل»); an unreadable photo is refused («أعد التصوير»).
 */
class ReadCommercialRegister
{
    use AsAction;

    public function __construct(private readonly DocumentReader $reader) {}

    public function handle(VerifiedApplicant $applicant, MerchantApplication $application, UploadedFile $image): CommercialRegisterReading
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);
        ApplicationDocuments::validate($image);

        $reading = $this->reader->readCommercialRegister($image);
        UploadApplicationDocument::run($applicant, $application, ApplicationDocumentType::CommercialRegister, $image, fromStep: 1);

        return $reading;
    }
}
