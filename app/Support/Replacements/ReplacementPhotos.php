<?php

declare(strict_types=1);

namespace App\Support\Replacements;

use App\Enums\Replacements\ReplacementRefusalReason;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Models\ReplacementRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

/**
 * The photos on a replacement request: the customer's of the defect, and the store's of its inspection (MW-5.2
 * «صور الفحص»). JPEG, PNG or WebP up to 5 MB each, at most 5 per upload, on the private disk; they are served through
 * ShowReplacementPhoto to the staff who may see the request.
 */
final class ReplacementPhotos
{
    /**
     * @param  list<UploadedFile>  $photos
     */
    public static function ensureValid(array $photos, int $min = 1): void
    {
        $rules = ['file', 'mimetypes:'.implode(',', ReplacementRequest::PHOTO_MIME_TYPES), 'max:'.ReplacementRequest::PHOTO_MAX_KILOBYTES];
        $valid = count($photos) >= $min && count($photos) <= ReplacementRequest::MAX_PHOTOS
            && Validator::make(['photos' => $photos], ['photos.*' => $rules])->passes();

        if (! $valid) {
            throw new ReplacementRefusal(ReplacementRefusalReason::PhotosRequired);
        }
    }

    /**
     * @param  list<UploadedFile>  $photos
     */
    public static function attach(ReplacementRequest $request, string $collection, array $photos): void
    {
        foreach ($photos as $photo) {
            $request->addMedia($photo)
                ->usingFileName(str()->ulid()->toBase32().'.'.$photo->guessExtension())
                ->toMediaCollection($collection);
        }

        $request->unsetRelation('media');
    }

    /**
     * Only uploaded files from a request's `photos` field.
     *
     * @return list<UploadedFile>
     */
    public static function from(mixed $files): array
    {
        return array_values(array_filter(is_array($files) ? $files : [], fn (mixed $file): bool => $file instanceof UploadedFile));
    }
}
