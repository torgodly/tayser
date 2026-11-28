<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\I18n\LoadFrontendTranslations;
use App\Enums\Locale;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = Locale::from(app()->getLocale());

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => $locale->value,
            'dir' => $locale->direction(),
            'translations' => Inertia::once(fn (): array => LoadFrontendTranslations::run($locale))
                ->as("translations.{$locale->value}"),
            'auth' => [
                'user' => $request->user(),
            ],
        ];
    }
}
