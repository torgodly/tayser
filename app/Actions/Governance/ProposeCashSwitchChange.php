<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\CashSwitchChange;
use App\Enums\Governance\CashPurchaseMode;
use App\Http\Portals\PortalContext;
use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Proposes a new cash-purchase mode; it applies only once a different person approves it.
 */
class ProposeCashSwitchChange
{
    use AsAction;

    public function handle(User $actor, CashPurchaseMode $mode, string $reason): ApprovalRequest
    {
        return RequestApproval::run($actor, new CashSwitchChange($mode), $reason);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::enum(CashPurchaseMode::class)],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        $actor = PortalContext::staff($request);

        $this->handle($actor, CashPurchaseMode::from($request->string('mode')->toString()), $request->string('reason')->toString());

        return back()->with('status', 'approval_requested');
    }
}
