<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\Identity\Permissions\MerchantPermission;
use App\Http\Portals\PortalContext;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The staff member finished or skipped the home tour (MW-1.0 «جولة 1 من 2» 4103:43398): it is not shown to them
 * again, on any device. «أعد عرض الجولة» in «شرح الصفحة» still replays it. Idempotent: the first moment stays.
 */
class DismissHomeTour
{
    use AsAction;

    public function handle(User $user): User
    {
        if ($user->home_tour_seen_at === null) {
            $user->forceFill(['home_tour_seen_at' => now()])->save();
        }

        return $user;
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(MerchantPermission::DashboardView);
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        $this->handle(PortalContext::staff($request));

        return back();
    }
}
