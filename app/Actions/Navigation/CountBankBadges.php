<?php

declare(strict_types=1);

namespace App\Actions\Navigation;

use App\Enums\Customers\SalaryUpdateStatus;
use App\Enums\Deductions\DeductionResult;
use App\Enums\Identity\Permissions\BankPermission as Can;
use App\Models\AccountChangeRequest;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\DeductionAttempt;
use App\Models\RiskFlag;
use App\Models\SalaryUpdate;
use App\Models\User;
use App\States\Deductions\Exported;
use App\States\Deductions\Reconciled;
use App\States\Deductions\ResultsImported;
use App\States\LimitIncrease\AtBank;
use App\States\LimitIncrease\AwaitingBankManager;
use App\States\Transfers\BankConfirming;
use Illuminate\Database\Eloquent\Builder;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank sidebar's count pills (bank-web.md §2), all scoped to the user's bank: مهامي (second approvals
 * waiting on the bank), طلبات التفعيل, رفع الحد (at the bank), المخاطر ونقل المرتب (raised flags and pending
 * salary updates), ملفات الخصم (exported, waiting for results), الخصومات الفاشلة (failures in batches still
 * being worked) and تغيير الحسابات (waiting for the bank's confirmation). المحادثات has no domain yet.
 */
class CountBankBadges
{
    use AsAction;

    /**
     * @return array<string, int>
     */
    public function handle(User $user): array
    {
        $bank = $user->organization;

        if (! $bank instanceof Bank) {
            return [];
        }

        $counts = [
            'tasks' => [Can::DashboardView, fn (): int => ApprovalRequest::query()->whereMorphedTo('approverOrganization', $bank)->pending()->count()],
            'activations' => [Can::ActivationsReview, fn (): int => $bank->activationRequests()->open()->count()],
            'limit_requests' => [Can::LimitsDecide, fn (): int => $bank->limitIncreaseRequests()->whereState('status', [AtBank::class, AwaitingBankManager::class])->count()],
            'risk' => [Can::RiskManage, fn (): int => $this->risk($bank)],
            'deduction_files' => [Can::DeductionsManage, fn (): int => $bank->deductionBatches()->whereState('status', Exported::class)->count()],
            'failed_deductions' => [Can::DeductionsManage, fn (): int => $this->failedDeductions($bank)],
            'account_changes' => [Can::MerchantAccountsConfirm, fn (): int => AccountChangeRequest::query()->whereBelongsTo($bank)->whereState('status', BankConfirming::class)->count()],
        ];

        return array_map(
            fn (array $count): int => $count[1](),
            array_filter($counts, fn (array $count): bool => $user->hasPermissionTo($count[0])),
        );
    }

    private function risk(Bank $bank): int
    {
        $ofBank = fn (Builder $customer) => $customer->whereBelongsTo($bank);

        return RiskFlag::query()->raised()->whereHas('customer', $ofBank)->count()
            + SalaryUpdate::query()->where('status', SalaryUpdateStatus::Pending)->whereHas('customer', $ofBank)->count();
    }

    private function failedDeductions(Bank $bank): int
    {
        return DeductionAttempt::query()
            ->whereIn('result', [DeductionResult::Failed, DeductionResult::PartialAsFailed])
            ->whereHas('batch', fn (Builder $batch) => $batch->whereBelongsTo($bank)
                ->whereState('status', [ResultsImported::class, Reconciled::class]))
            ->count();
    }
}
