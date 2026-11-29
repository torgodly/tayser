<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Http\Portals\PortalContext;
use App\Models\Merchant;
use App\Models\User;
use App\States\Catalog\ProductStatus\Archived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «إخفاء» on the selected rows (MW-2.0 bulk action): a merchant hides products by archiving them;
 * they leave the store at once, open orders complete, and they come back from «مؤرشف».
 */
class ArchiveProducts
{
    use AsAction;

    /**
     * @param  list<string>  $publicIds
     */
    public function handle(User $actor, Merchant $merchant, array $publicIds): int
    {
        $products = $merchant->products()->whereIn('public_id', $publicIds)->whereNotState('status', Archived::class)->get();

        DB::transaction(function () use ($actor, $products): void {
            foreach ($products as $product) {
                ArchiveProduct::run($actor, $product);
            }
        });

        return $products->count();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'products' => ['required', 'array', 'min:1', 'max:100'],
            'products.*' => ['required', 'string'],
        ];
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        /** @var list<string> $publicIds */
        $publicIds = array_values(array_map(strval(...), (array) $request->validated('products')));
        $this->handle($actor, $merchant, $publicIds);

        return back()->with('status', 'products_archived');
    }
}
