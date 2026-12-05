<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\I18n\LoadFrontendTranslations;
use App\Actions\Navigation\BuildNavigation;
use App\Actions\Navigation\CountShellBadges;
use App\Enums\Identity\Portal;
use App\Enums\Locale;
use App\Http\Portals\PortalContext;
use App\Models\PickupCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Middleware;
use Inertia\Support\Header;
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
            // Tayser support's phone for «تواصل مع الدعم» on public screens; null until configured.
            'support_phone' => config('services.support.phone'),
            'flash' => [
                // An error page before the session started (maintenance) has no flash.
                'status' => $request->hasSession() ? $request->session()->get('status') : null,
            ],
            // The portal shell (sidebar, context card, links) for a signed-in member of the current portal.
            'shell' => fn (): ?array => $this->shell($request),
            // Counters arrive after the page so they never slow a visit down, and are reused for a minute across visits;
            // a partial reload that names them (a decision on an order, the orders list's polling) gets them fresh.
            'shell_counts' => Inertia::defer(fn (): ?array => $this->shellCounts($request), 'shell')
                ->once(as: 'shell_counts.'.($request->user()->public_id ?? 'guest'), until: 60)
                ->fresh(in_array('shell_counts', explode(',', (string) $request->header(Header::PARTIAL_ONLY)), true)),
        ];
    }

    /**
     * @return array{navigation: array<string, mixed>, context: array{organization: string, branch: string|null, team: string|null}, notifications: array{feed_url: string, page_url: string}|null, pickup_code_length: int|null}|null
     */
    private function shell(Request $request): ?array
    {
        $staff = $this->portalStaff($request);

        if ($staff === null) {
            return null;
        }

        [$user, $portal] = $staff;
        $user->loadMissing(['organization', 'branch']);

        return [
            'navigation' => BuildNavigation::run($user, $portal, $request->route()?->getName()),
            'context' => [
                'organization' => $user->organization->displayName(),
                'branch' => $user->branch?->name,
                // The context card's second line where there is no branch (a key, labelled on the client).
                'team' => $this->team($user, $portal),
            ],
            // The bell's feed and the notifications page, once the portal has them (MW-1.3).
            'notifications' => Route::has("{$portal->value}.notifications.feed") ? [
                'feed_url' => route("{$portal->value}.notifications.feed", [], false),
                'page_url' => route("{$portal->value}.notifications.index", [], false),
            ] : null,
            // The pickup-code window's digits (MW-1.4, the operations setting `pickup_code_length`), for merchant staff.
            'pickup_code_length' => $portal === Portal::Merchant ? PickupCode::length() : null,
        ];
    }

    /**
     * @return array{notifications: int, needs_action: int, items: array<string, int>|object, late_bank: string|null}|null
     */
    private function shellCounts(Request $request): ?array
    {
        $staff = $this->portalStaff($request);

        return $staff === null ? null : CountShellBadges::run(...$staff);
    }

    /**
     * Tayser staff see their team (the role); bank staff are bank-wide until bank branches exist («كل الفروع»).
     */
    private function team(User $user, Portal $portal): ?string
    {
        return match ($portal) {
            Portal::Admin => ($role = $user->staffRole()) === null ? null : (string) $role->value,
            Portal::Bank => 'all_branches',
            Portal::Merchant => null,
        };
    }

    /**
     * The signed-in user and portal when the user works in this request's portal.
     *
     * @return array{0: User, 1: Portal}|null
     */
    private function portalStaff(Request $request): ?array
    {
        $user = $request->user();
        $portal = PortalContext::find($request);

        return $user instanceof User && $portal !== null && $user->portal() === $portal ? [$user, $portal] : null;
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
