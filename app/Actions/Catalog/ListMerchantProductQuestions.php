<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\ProductQuestionStatus;
use App\Models\Merchant;
use App\Models\ProductQuestion;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The «أسئلة المنتجات» tab of the store's inbox (MW-10.2): questions on its products,
 * unanswered first, optionally one status only.
 */
class ListMerchantProductQuestions
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, ProductQuestion>
     */
    public function handle(User $actor, Merchant $merchant, ?ProductQuestionStatus $status = null, int $perPage = 25): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', [ProductQuestion::class, $merchant]);

        return ProductQuestion::query()
            ->whereHas('product', fn ($products) => $products->whereBelongsTo($merchant))
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->with(['product', 'answeredBy'])
            ->orderByRaw("case status when 'unanswered' then 0 else 1 end")
            ->latest()
            ->orderByDesc('id')
            ->paginate(min(max($perPage, 1), 100));
    }
}
