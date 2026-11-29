<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Contracts\Organizations\DocumentReader;
use App\Data\Organizations\PassportReading;
use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Organizations\ApplicationDocumentType;
use App\Models\MerchantApplication;
use App\Support\Organizations\ApplicationDocuments;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Step 3 (MW-0.4): the passport page and its machine-readable zone are read automatically and the
 * photo is kept as the passport document; the applicant confirms the proposed values. An unreadable
 * page is refused («تعذّرت قراءة الجواز»).
 */
class ReadOwnerPassport
{
    use AsAction;

    public function __construct(private readonly DocumentReader $reader) {}

    public function handle(VerifiedApplicant $applicant, MerchantApplication $application, UploadedFile $image): PassportReading
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);
        ApplicationDocuments::validate($image);

        $reading = $this->reader->readPassport($image);
        UploadApplicationDocument::run($applicant, $application, ApplicationDocumentType::OwnerPassport, $image, fromStep: 3);

        return $reading;
    }
}
