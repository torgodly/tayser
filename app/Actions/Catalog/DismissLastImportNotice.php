<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Identity\Permissions\MerchantPermission;
use App\Http\Portals\PortalContext;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The staff member closed the products list's «آخر استيراد» notice (MW-2.0): the imports already finished stop
 * showing it to them, on any device, while a later import that leaves rows to fix shows it again. The moment is
 * kept per user (`users.import_notice_dismissed_at`), like the home tour.
 */
class DismissLastImportNotice
{
    use AsAction;

    public function handle(User $user): User
    {
        $user->forceFill(['import_notice_dismissed_at' => now()])->save();

        return $user;
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(MerchantPermission::ProductsManage);
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        $this->handle(PortalContext::staff($request));

        return back();
    }
}
