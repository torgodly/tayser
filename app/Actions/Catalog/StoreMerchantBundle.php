<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\BundleDetails;
use App\Http\Portals\PortalContext;
use App\Models\Bundle;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Catalog\BundleFormInput;
use App\Support\Catalog\CatalogRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «انشر الباقة» (MW-2.4 «باقة جديدة»): creates the bundle, shown in «العروض» right away when the
 * merchant keeps it on (at most 3 active bundles).
 */
class StoreMerchantBundle
{
    use AsAction;

    /** The new-bundle form's «صورة الباقة» tiles. */
    public const int MAX_IMAGES = 3;

    public function handle(User $actor, Merchant $merchant, BundleDetails $details, bool $active): Bundle
    {
        return CreateBundle::run($actor, $merchant, $details, $active);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...BundleFormInput::rules(),
            'images' => ['sometimes', 'array', 'max:'.self::MAX_IMAGES],
            'images.*' => CatalogRules::image()['image'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationMessages(): array
    {
        return BundleFormInput::messages();
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);

        $bundle = $this->handle($actor, $merchant, BundleFormInput::details($merchant, $request->validated()), $request->boolean('active', true));

        // «صورة الباقة» chosen in the new-bundle form, validated above, are added once the bundle exists.
        foreach ((array) $request->file('images', []) as $image) {
            if ($image instanceof UploadedFile) {
                AddBundleImage::run($actor, $bundle, $image);
            }
        }

        return back()->with('status', 'bundle_saved');
    }
}
