<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\AuditRecord;
use App\Data\Governance\OperationsSettingsChange;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Governance\ProposalChangesNothing;
use App\Http\Portals\PortalContext;
use App\Models\User;
use App\Settings\OperationsSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Changes the operations settings (ADR 0006 «Operations settings»). The general manager applies
 * them at once, without a second approval, and every change is audited with the reason and the
 * values before and after. Saving the current values is refused, so the log holds only changes.
 */
class UpdateOperationsSettings
{
    use AsAction;

    public function __construct(private readonly OperationsSettings $settings) {}

    public function handle(User $actor, OperationsSettingsChange $change, string $reason): void
    {
        Gate::forUser($actor)->authorize('update', $this->settings);

        $before = OperationsSettingsChange::current($this->settings)->toArray();

        if ($before === $change->toArray()) {
            throw new ProposalChangesNothing;
        }

        DB::transaction(function () use ($actor, $change, $reason, $before): void {
            $this->settings->prepare_before_customer_confirms = $change->prepareBeforeCustomerConfirms;
            $this->settings->pickup_code_length = $change->pickupCodeLength;
            $this->settings->sellers_respond_to_orders = $change->sellersRespondToOrders;
            $this->settings->sellers_see_product_prices = $change->sellersSeeProductPrices;
            $this->settings->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::OperationsSettingsChanged,
                actor: $actor,
                organization: $actor->organization,
                reason: $reason,
                before: $before,
                after: $change->toArray(),
            ));
        });
    }

    public function authorize(ActionRequest $request): bool
    {
        return Gate::forUser(PortalContext::staff($request))->allows('update', $this->settings);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'prepare_before_customer_confirms' => ['required', 'boolean'],
            'pickup_code_length' => ['required', 'integer', 'between:'.OperationsSettings::PICKUP_CODE_MIN_LENGTH.','.OperationsSettings::PICKUP_CODE_MAX_LENGTH],
            'sellers_respond_to_orders' => ['required', 'boolean'],
            'sellers_see_product_prices' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function asController(ActionRequest $request): RedirectResponse
    {
        $this->handle(PortalContext::staff($request), new OperationsSettingsChange(
            $request->boolean('prepare_before_customer_confirms'),
            $request->integer('pickup_code_length'),
            $request->boolean('sellers_respond_to_orders'),
            $request->boolean('sellers_see_product_prices'),
        ), $request->string('reason')->toString());

        return back()->with('status', 'operations_settings_updated');
    }
}
