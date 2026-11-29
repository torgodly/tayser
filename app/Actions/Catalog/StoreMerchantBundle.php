<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\BundleDetails;
use App\Http\Portals\PortalContext;
use App\Models\Bundle;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Catalog\BundleFormInput;
use Illuminate\Http\RedirectResponse;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «انشر الباقة» (MW-2.4 «باقة جديدة»): creates the bundle, shown in «العروض» right away when the
 * merchant keeps it on (at most 3 active bundles).
 */
class StoreMerchantBundle
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, BundleDetails $details, bool $active): Bundle
    {
        return CreateBundle::run($actor, $merchant, $details, $active);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return BundleFormInput::rules();
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);

        $this->handle($actor, $merchant, BundleFormInput::details($merchant, $request->validated()), $request->boolean('active', true));

        return back()->with('status', 'bundle_saved');
    }
}
