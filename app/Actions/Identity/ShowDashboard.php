<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Http\Portals\PortalContext;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A portal's home page. Phase 0 shows who is signed in; the real dashboards come with each portal.
 */
class ShowDashboard
{
    use AsAction;

    /**
     * @return array{organization: string, branch: string|null}
     */
    public function handle(User $user): array
    {
        $user->loadMissing(['organization', 'branch']);

        return [
            'organization' => $user->organization->displayName(),
            'branch' => $user->branch?->name,
        ];
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(PortalContext::of($request)->dashboardPermission());
    }

    public function asController(ActionRequest $request): Response
    {
        $user = PortalContext::staff($request);

        return Inertia::render(PortalContext::of($request)->value.'/dashboard', $this->handle($user));
    }
}
