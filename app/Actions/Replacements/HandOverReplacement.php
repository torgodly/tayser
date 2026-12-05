<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Governance\AuditEvent;
use App\Enums\Replacements\ReplacementMessage;
use App\Enums\Replacements\ReplacementRefusalReason;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Http\Portals\PortalContext;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\States\Replacements\ReplacementStatus\Replaced;
use App\States\Replacements\ReplacementStatus\ReplacementReady;
use App\Support\Replacements\ReplacementAudit;
use App\Support\Replacements\ReplacementCode;
use App\Support\Replacements\ReplacementLifecycle;
use App\Support\Replacements\ReplacementStock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * «تسليم البديل برمز الاستلام» (MW-5.3 «تم الاستبدال»): the customer's code is checked and the reserved piece leaves
 * the stock; the request is replaced. A wrong code costs an attempt (kept even though the handover is refused), and
 * 3 wrong ones lock the code for 15 minutes. The installment plan is unchanged; no ledger entry is made.
 */
class HandOverReplacement
{
    use AsAction;

    public function handle(User $actor, ReplacementRequest $request, string $code): ReplacementRequest
    {
        Gate::forUser($actor)->authorize('respond', $request);

        $outcome = DB::transaction(function () use ($actor, $request, $code): ReplacementRequest|ReplacementRefusal {
            $locked = ReplacementLifecycle::lock($request);
            $before = $locked->status->getValue();
            ReplacementLifecycle::ensureIn($locked, [ReplacementReady::class], Replaced::class);

            if ($locked->isCodeLocked(now())) {
                return new ReplacementRefusal(ReplacementRefusalReason::CodeLocked, ['minutes' => (string) max(1, (int) ceil(now()->diffInMinutes($locked->handover_locked_until)))]);
            }

            if (! ReplacementCode::matches($locked, trim($code))) {
                return $this->wrongCode($actor, $locked);
            }

            ReplacementStock::commit($locked);
            ReplacementLifecycle::move($locked, Replaced::class, [
                'replaced_at' => now(), 'replaced_by_id' => $actor->id, 'closed_at' => now(),
                'handover_code' => null, 'handover_code_hash' => null, 'handover_attempts' => 0, 'handover_locked_until' => null,
            ]);
            ReplacementAudit::record(AuditEvent::ReplacementHandedOver, $actor, $locked, $before);
            NotifyReplacementCustomer::run($locked, ReplacementMessage::Replaced);

            return $locked;
        });

        return $outcome instanceof ReplacementRefusal ? throw $outcome : $outcome;
    }

    private function wrongCode(User $actor, ReplacementRequest $request): ReplacementRefusal
    {
        $attempts = $request->handover_attempts + 1;
        $locks = $attempts >= ReplacementRequest::MAX_CODE_ATTEMPTS;
        $request->forceFill([
            'handover_attempts' => $locks ? 0 : $attempts,
            'handover_locked_until' => $locks ? now()->addMinutes(ReplacementRequest::CODE_LOCK_MINUTES) : null,
        ])->save();

        if ($locks) {
            ReplacementAudit::record(AuditEvent::ReplacementCodeLocked, $actor, $request, $request->status->getValue());

            return new ReplacementRefusal(ReplacementRefusalReason::CodeLocked, ['minutes' => (string) ReplacementRequest::CODE_LOCK_MINUTES]);
        }

        return new ReplacementRefusal(ReplacementRefusalReason::CodeInvalid, ['attempts' => (string) (ReplacementRequest::MAX_CODE_ATTEMPTS - $attempts)]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:12']];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['code' => __('replacements.attributes.code')];
    }

    /**
     * «تأكيد الرمز»; «سلّمت البديل» opens over the list.
     */
    public function asController(ActionRequest $request, ReplacementRequest $replacement): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $this->handle($actor, $replacement, $request->string('code')->toString());
        Inertia::flash('replacement_result', ['kind' => 'replaced', 'request' => $replacement->public_id]);

        return back();
    }
}
