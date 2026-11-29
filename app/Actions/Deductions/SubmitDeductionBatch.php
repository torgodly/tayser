<?php

declare(strict_types=1);

namespace App\Actions\Deductions;

use App\Data\Deductions\DeductionSubmission;
use App\Enums\Deductions\CollectionAlert;
use App\Enums\Deductions\DeductionMethod;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Exceptions\Deductions\BankIntegrationDown;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\States\Deductions\Draft;
use App\States\Deductions\Exported;
use App\States\Plans\InstallmentStatus\PendingBankConfirmation;
use App\Support\Deductions\BankGateways;
use App\Support\Deductions\CollectionNotifier;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Sends a drafted batch to the bank through its gateway (R3.2). An API bank answers per
 * installment and the batch is settled at once; a manual bank gets the Excel deduction file and
 * its installments wait for the bank's confirmation (R3.3). When the API is down, the batch falls
 * back to a file and Tayser is told to consider manual mode (GS7-05). Idempotent: only a draft is
 * sent. Each plan is marked as known to the bank the first time (ADR 0006, existing deductions).
 */
class SubmitDeductionBatch
{
    use AsAction;

    public function __construct(private readonly BankGateways $gateways) {}

    public function handle(DeductionBatch $batch): DeductionBatch
    {
        if (! $batch->status instanceof Draft) {
            return $batch;
        }

        $batch->loadMissing('bank');
        $submission = $this->send($batch);

        $batch = DB::transaction(function () use ($batch, $submission): DeductionBatch {
            $locked = DeductionBatch::query()->with('bank')->lockForUpdate()->findOrFail($batch->id);

            if (! $locked->status instanceof Draft) {
                return $locked;
            }

            $locked->forceFill(['export_path' => $submission->filePath, 'exported_at' => now(), 'method' => $batch->method, 'integration_down_at' => $batch->integration_down_at]);
            $locked->status->transitionTo(Exported::class);
            $this->markSent($locked);

            return $locked;
        });

        return $submission->results === [] ? $batch : SettleApiResults::run($batch, $submission->results);
    }

    private function send(DeductionBatch $batch): DeductionSubmission
    {
        try {
            return $this->gateways->for($batch->bank)->submit($batch);
        } catch (BankIntegrationDown) {
            $batch->forceFill(['method' => DeductionMethod::File, 'integration_down_at' => now()]);
            $details = ['bank' => $batch->bank->public_id, 'bank_name' => $batch->bank->name, 'batch' => $batch->reference];
            CollectionNotifier::tayser(CollectionAlert::IntegrationDown, $details, AdminPermission::BanksManualModePropose);
            CollectionNotifier::bank($batch->bank, CollectionAlert::IntegrationDown, $details);

            return $this->gateways->manual()->submit($batch);
        }
    }

    /**
     * In manual mode nothing is paid until the bank confirms (R3.3).
     */
    private function markSent(DeductionBatch $batch): void
    {
        $batch->attempts()->with('installment.plan')->get()->each(function (DeductionAttempt $attempt) use ($batch): void {
            $installment = $attempt->installment;

            if ($batch->method === DeductionMethod::File && $installment->status->canTransitionTo(PendingBankConfirmation::class)) {
                $installment->status->transitionTo(PendingBankConfirmation::class);
            }

            if ($installment->plan->first_sent_to_bank_at === null) {
                $installment->plan->forceFill(['first_sent_to_bank_at' => now()])->save();
            }
        });
    }
}
