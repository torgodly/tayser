<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\I18n\LoadFrontendTranslations;
use App\Enums\Locale;
use App\Http\Portals\PortalContext;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Spatie\Permission\Models\Permission;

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
     * Define the props that are shared by default. Only explicit, non-sensitive fields leave the server.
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
            // Resolved at render time: the portal is set by route middleware that runs after this one.
            'portal' => fn (): ?array => $this->portal($request),
            'auth' => [
                'user' => $this->user($request->user()),
            ],
            'flash' => [
                'status' => $request->session()->get('status'),
            ],
        ];
    }

    /**
     * @return array{key: string, idle_timeout_minutes: int}|null
     */
    private function portal(Request $request): ?array
    {
        $portal = PortalContext::find($request);

        return $portal === null ? null : ['key' => $portal->value, 'idle_timeout_minutes' => $portal->idleTimeoutMinutes()];
    }

    /**
     * @return array{public_id: string, name: string, organization: string, role: string|null, permissions: list<string>}|null
     */
    private function user(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        return [
            'public_id' => $user->public_id,
            'name' => $user->name,
            'organization' => $user->organization->displayName(),
            'role' => $user->staffRole()?->roleName(),
            'permissions' => array_values($user->getAllPermissions()->map(fn (Permission $permission): string => $permission->name)->all()),
        ];
    }
}
