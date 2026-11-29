<?php

declare(strict_types=1);

namespace App\Actions\Navigation;

use App\Enums\Identity\Permissions\AdminPermission as Can;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\DeductionDiscrepancy;
use App\Models\Invitation;
use App\Models\MerchantApplication;
use App\Models\RiskFlag;
use App\Models\User;
use App\States\Organizations\Submitted;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The admin sidebar's count pills (admin-web.md §2): المهام (approvals waiting on Tayser), المحلات (submitted
 * applications), المصارف (banks whose link is down on an open deduction batch), المالية (undecided deduction
 * discrepancies), المخاطر (raised flags) and الإعدادات (pending team invitations). التذاكر has no domain yet.
 */
class CountAdminBadges
{
    use AsAction;

    /**
     * @return array<string, int>
     */
    public function handle(User $user): array
    {
        $tayser = $user->organization;
        $counts = [
            'tasks' => [Can::ApprovalsView, fn (): int => ApprovalRequest::query()->whereMorphedTo('approverOrganization', $tayser)->pending()->count()],
            'merchants' => [Can::MerchantsView, fn (): int => MerchantApplication::query()->whereState('status', Submitted::class)->count()],
            'banks' => [Can::BanksView, fn (): int => Bank::query()->linkLate()->count()],
            'finance' => [Can::FinanceManage, fn (): int => DeductionDiscrepancy::query()->undecided()->count()],
            'risk' => [Can::RiskManage, fn (): int => RiskFlag::query()->raised()->count()],
            'settings' => [Can::UsersManage, fn (): int => Invitation::query()->whereMorphedTo('organization', $tayser)
                ->whereNull('accepted_at')->where('expires_at', '>', now())->count()],
        ];

        return array_map(
            fn (array $count): int => $count[1](),
            array_filter($counts, fn (array $count): bool => $user->hasPermissionTo($count[0])),
        );
    }
}
