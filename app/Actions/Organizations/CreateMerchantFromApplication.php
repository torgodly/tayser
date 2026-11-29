<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Actions\Identity\IssueStaffInvitation;
use App\Actions\Transfers\OpenTransferAccount;
use App\Data\Identity\StaffInvitation;
use App\Data\Transfers\TransferAccountDetails;
use App\Enums\Identity\MerchantRole;
use App\Enums\Organizations\BranchStatus;
use App\Enums\Organizations\MerchantStatus;
use App\Enums\Organizations\OnboardingRefusalReason;
use App\Exceptions\Organizations\OnboardingRefused;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use App\Models\User;
use Lorisleiva\Actions\Concerns\AsAction;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Turns an approved application into the store (docs/domain.md §1): the merchant pending activation
 * with the rate p Tayser set, its branches being set up, the owner invited with the owner role, and
 * the transfer account waiting for Tayser's and the bank's confirmation. Runs inside the approval.
 */
class CreateMerchantFromApplication
{
    use AsAction;

    public function handle(MerchantApplication $application, int $rateBps, User $approver): Merchant
    {
        $register = $application->commercial_register ?? throw new OnboardingRefused(OnboardingRefusalReason::Incomplete);

        if (Merchant::query()->where('cr_number', $register['cr_number'])->exists()) {
            throw new OnboardingRefused(OnboardingRefusalReason::CrAlreadyRegistered);
        }

        $merchant = $this->merchant($application, $register, $rateBps);
        $this->branches($merchant, $application);

        IssueStaffInvitation::run($merchant, new StaffInvitation(
            (string) $application->owner_name,
            new PhoneNumber($application->owner_phone),
            MerchantRole::Owner,
        ), $approver, $application->locale);

        OpenTransferAccount::run($merchant, new TransferAccountDetails(
            $application->transferBank()->firstOrFail(),
            (string) $application->transfer_iban,
            (string) $application->transfer_holder_name,
        ), null);

        return $merchant;
    }

    /**
     * @param  array<string, string>  $register
     */
    private function merchant(MerchantApplication $application, array $register, int $rateBps): Merchant
    {
        $settings = $application->salesSettings();

        return Merchant::query()->create([
            'legal_name' => $register['legal_name'],
            'trade_name' => $application->business['trade_name'] ?? $register['legal_name'],
            'cr_number' => $register['cr_number'],
            'activity' => $application->business['category'] ?? $register['activity'],
            'city' => $application->business['city'] ?? $register['city'],
            'rate_bps' => $rateBps,
            'status' => MerchantStatus::PendingActivation,
            'offered_plan_months' => $settings?->planMonths,
            'offers_pickup' => $settings->offersPickup ?? true,
            'offers_delivery' => $settings->offersDelivery ?? false,
        ]);
    }

    private function branches(Merchant $merchant, MerchantApplication $application): void
    {
        $settings = $application->salesSettings();

        foreach ($application->branchDrafts() as $draft) {
            $merchant->branches()->create([
                ...$draft->toArray(),
                'acceptance_mode' => $settings?->acceptanceMode,
                'response_hours' => $settings->responseHours ?? 24,
                'status' => BranchStatus::SettingUp,
            ]);
        }
    }
}
