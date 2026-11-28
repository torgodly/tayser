<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\DunningDurationsChange;
use App\Http\Portals\PortalContext;
use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Proposes new dunning durations (reminder, then suspension); they apply once a different person approves.
 */
class ProposeDunningDurations
{
    use AsAction;

    public function handle(User $actor, DunningDurationsChange $change, string $reason): ApprovalRequest
    {
        return RequestApproval::run($actor, $change, $reason);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reminder_days' => ['required', 'integer', 'min:1', 'max:'.(DunningDurationsChange::MAX_DAYS - 1)],
            'suspend_days' => ['required', 'integer', 'gt:reminder_days', 'max:'.DunningDurationsChange::MAX_DAYS],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        $actor = PortalContext::staff($request);

        $this->handle(
            $actor,
            new DunningDurationsChange($request->integer('reminder_days'), $request->integer('suspend_days')),
            $request->string('reason')->toString(),
        );

        return back()->with('status', 'approval_requested');
    }
}
