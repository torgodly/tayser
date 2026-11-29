<?php

declare(strict_types=1);

namespace App\Actions\Navigation;

use App\Enums\Catalog\ProductQuestionStatus;
use App\Enums\Identity\Permissions\MerchantPermission as Can;
use App\Models\LimitIncreaseRequest;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\ProductQuestion;
use App\Models\User;
use App\States\Orders\OrderStatus\NewOrder;
use Illuminate\Database\Eloquent\Builder;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The merchant sidebar's count pills (merchant-web.md §2): الطلبات (new orders) and رفع الحد (open requests),
 * both scoped to the user's branch when they have one, and المحادثات (unanswered product questions, the
 * «أسئلة المنتجات» tab of the inbox; merchant–bank chat has no domain yet).
 */
class CountMerchantBadges
{
    use AsAction;

    /**
     * @return array<string, int>
     */
    public function handle(User $user): array
    {
        $merchant = $user->organization;

        if (! $merchant instanceof Merchant) {
            return [];
        }

        $counts = [
            'orders' => [Can::OrdersView, fn (): int => Order::query()->visibleTo($user)->whereState('status', NewOrder::class)->count()],
            'limit_requests' => [Can::LimitRequestsCreate, fn (): int => LimitIncreaseRequest::query()->whereBelongsTo($merchant)
                ->when($user->branch, fn (Builder $query, $branch) => $query->whereBelongsTo($branch))
                ->open()->count()],
            'conversations' => [Can::ConversationsUse, fn (): int => ProductQuestion::query()
                ->where('status', ProductQuestionStatus::Unanswered)
                ->whereHas('product', fn (Builder $product) => $product->whereBelongsTo($merchant))
                ->count()],
        ];

        return array_map(
            fn (array $count): int => $count[1](),
            array_filter($counts, fn (array $count): bool => $user->hasPermissionTo($count[0])),
        );
    }
}
