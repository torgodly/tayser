<?php

declare(strict_types=1);

namespace App\Actions\Risk;

use App\Actions\Governance\RequestApproval;
use App\Data\Risk\RiskFlagLiftChange;
use App\Enums\Risk\RiskFlagStatus;
use App\Models\ApprovalRequest;
use App\Models\RiskFlag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Operations ask to lift a customer's flag (A-2.1 «طلب رفع الإيقاف», GS7-04) with a reason and the
 * bank's receipt reference when the customer paid; risk and compliance approve it. The requester
 * then sees «بانتظار الموافقة الثانية»: the flag is stored as lift_requested in the request's
 * transaction (the flag row is locked first), and it keeps blocking purchases until it is lifted.
 */
class ProposeRiskFlagLift
{
    use AsAction;

    public function handle(User $actor, RiskFlag $flag, string $reason, ?string $receiptReference = null): ApprovalRequest
    {
        $receipt = $receiptReference === null || trim($receiptReference) === '' ? null : mb_substr(trim($receiptReference), 0, 64);

        return DB::transaction(function () use ($actor, $flag, $reason, $receipt): ApprovalRequest {
            $locked = RiskFlag::query()->lockForUpdate()->findOrFail($flag->id);
            $request = RequestApproval::run($actor, new RiskFlagLiftChange($receipt), $reason, $locked);
            $locked->forceFill(['status' => RiskFlagStatus::LiftRequested])->save();
            $flag->setRawAttributes($locked->getAttributes(), true);

            return $request;
        });
    }
}
