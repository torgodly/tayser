<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\VerifiedApplicant;
use App\Enums\Organizations\ApplicationDocumentType;
use App\Enums\Organizations\ApplicationStep;
use App\Models\MerchantApplication;
use App\Support\Organizations\ApplicationDocuments;
use App\Support\Organizations\ApplicationProgress;
use App\Support\Organizations\LockedApplication;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Step 5 (MW-0.4): attaches one document (replacing the previous file of that type) on the private
 * disk under a random name. A document Tayser asked for is marked provided, so the applicant can
 * submit again once nothing is missing (GS1-04). A failed upload changes nothing, so it is retried.
 */
class UploadApplicationDocument
{
    use AsAction;

    /**
     * @param  int|null  $fromStep  the step whose photo this is (1 register, 3 passport), shown in step 5 as «مرفوع من الخطوة N»
     */
    public function handle(VerifiedApplicant $applicant, MerchantApplication $application, ApplicationDocumentType $type, UploadedFile $file, ?int $fromStep = null): Media
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);
        ApplicationDocuments::validate($file);

        return DB::transaction(function () use ($application, $type, $file, $fromStep): Media {
            $locked = LockedApplication::editable($application);
            $media = $locked->addMedia($file)
                ->usingFileName(str()->ulid()->toBase32().'.'.$file->guessExtension())
                ->withCustomProperties(['from_step' => $fromStep])
                ->toMediaCollection($type->collection());

            $locked->missing_items = array_map(
                fn (array $item): array => $item['document'] === $type->value && $item['provided_at'] === null ? [...$item, 'provided_at' => now()->toIso8601String()] : $item,
                $locked->missing_items ?? [],
            );

            $locked->unsetRelation('media');
            ApplicationProgress::save($locked, $locked->isStepComplete(ApplicationStep::Documents) ? ApplicationStep::Documents : null);

            return $media;
        });
    }
}
