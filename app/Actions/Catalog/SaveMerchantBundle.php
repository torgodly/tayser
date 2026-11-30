<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\BundleDetails;
use App\Http\Portals\PortalContext;
use App\Models\Bundle;
use App\Models\User;
use App\Support\Catalog\BundleFormInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «حفظ التعديلات» (MW-2.4 «تعديل باقة»): saves the bundle (a new price is for new orders only) and
 * turns it on or off with «تظهر في العروض».
 */
class SaveMerchantBundle
{
    use AsAction;

    public function handle(User $actor, Bundle $bundle, BundleDetails $details, bool $active): Bundle
    {
        return DB::transaction(function () use ($actor, $bundle, $details, $active): Bundle {
            $saved = UpdateBundle::run($actor, $bundle, $details);

            return match (true) {
                $active && ! $saved->isActive() => ActivateBundle::run($actor, $saved),
                ! $active && $saved->isActive() => StopBundle::run($actor, $saved),
                default => $saved,
            };
        });
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return BundleFormInput::rules();
    }

    /**
     * @return array<string, string>
     */
    public function getValidationMessages(): array
    {
        return BundleFormInput::messages();
    }

    public function asController(ActionRequest $request, Bundle $bundle): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);

        $this->handle($actor, $bundle, BundleFormInput::details($merchant, $request->validated()), $request->boolean('active'));

        return back()->with('status', 'bundle_saved');
    }
}
