<?php

declare(strict_types=1);

namespace App\Actions\I18n;

use App\Enums\Locale;
use Illuminate\Support\Facades\File;
use Lorisleiva\Actions\Concerns\AsAction;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Loads every frontend translation namespace (lang/frontend/{locale}/*.json) for one locale, plus `statuses`:
 * every domain status enum's labels (`*_status` under `enums` in lang/{locale}/*.php), so a StatusBadge shows the
 * same words as the server without a second copy.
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
            ->put('statuses', $this->statuses($locale))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function statuses(Locale $locale): array
    {
        return collect(File::files(lang_path($locale->value)))
            ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'php')
            ->flatMap(function (SplFileInfo $file) use ($locale): array {
                $domain = $file->getFilenameWithoutExtension();
                $enums = trans($domain === 'enums' ? 'enums' : "{$domain}.enums", [], $locale->value);

                return is_array($enums) ? $enums : [];
            })
            ->filter(fn (mixed $labels, int|string $key): bool => is_array($labels) && str_ends_with((string) $key, '_status'))
            ->sortKeys()
            ->all();
    }
}
