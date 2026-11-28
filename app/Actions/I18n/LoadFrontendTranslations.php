<?php

declare(strict_types=1);

namespace App\Actions\I18n;

use App\Enums\Locale;
use Illuminate\Support\Facades\File;
use Lorisleiva\Actions\Concerns\AsAction;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Loads every frontend translation namespace (lang/frontend/{locale}/*.json) for one locale.
 */
class LoadFrontendTranslations
{
    use AsAction;

    /**
     * @return array<string, array<string, mixed>>
     */
    public function handle(Locale $locale): array
    {
        $directory = lang_path("frontend/{$locale->value}");

        if (! File::isDirectory($directory)) {
            return [];
        }

        return collect(File::files($directory))
            ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'json')
            ->mapWithKeys(fn (SplFileInfo $file): array => [
                $file->getFilenameWithoutExtension() => File::json($file->getPathname()),
            ])
            ->all();
    }
}
