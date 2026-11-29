<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\Catalog\PricingTerms;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Plans\PlanDuration;
use App\Http\Portals\PortalContext;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use App\Settings\PlatformSettings;
use App\Support\Catalog\CustomerPricing;
use App\Support\Catalog\ProductEditorPresenter;
use App\Support\Money\Lyd;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «يراه الزبون …» while the merchant types a price (MW-2.1, MW-2.2): the customer's installment
 * price with its longest plan and the cash price, from the same pricing as checkout. JSON, for the
 * form's live preview; never the rate.
 */
class PreviewCustomerPrice
{
    use AsAction;

    public function __construct(private readonly PlatformSettings $settings) {}

    /**
     * @param  list<PlanDuration>  $months
     * @return array{installment_price: int|null, plan: array{months: int, monthly_amount: int, last_amount: int, total_amount: int}|null, cash_price: int|null}
     */
    public function handle(User $actor, Merchant $merchant, Category $category, ?Lyd $installment, ?Lyd $cash, array $months): array
    {
        Gate::forUser($actor)->authorize('create', [Product::class, $merchant]);

        return ProductEditorPresenter::quote(CustomerPricing::quote(
            PricingTerms::forPrices($merchant, [$category], $installment, $cash, $months, $this->settings->cash_purchase_mode),
        ));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::exists('categories', 'public_id')],
            'price' => ['nullable', 'decimal:0,3', 'gt:0', 'max:10000000'],
            'cash_price' => ['nullable', 'decimal:0,3', 'gt:0', 'max:10000000'],
            'plan_months' => ['sometimes', 'array'],
            'plan_months.*' => ['integer', Rule::enum(PlanDuration::class)],
        ];
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(MerchantPermission::ProductsManage);
    }

    public function asController(ActionRequest $request): JsonResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $months = $request->validated('plan_months');

        return response()->json($this->handle(
            $actor,
            $merchant,
            Category::query()->where('public_id', $request->validated('category'))->firstOrFail(),
            is_numeric($request->validated('price')) ? Lyd::of((string) $request->validated('price')) : null,
            is_numeric($request->validated('cash_price')) ? Lyd::of((string) $request->validated('cash_price')) : null,
            is_array($months) ? array_values(array_map(fn (mixed $value): PlanDuration => PlanDuration::from((int) $value), $months)) : $merchant->offeredPlanDurations(),
        ));
    }
}
