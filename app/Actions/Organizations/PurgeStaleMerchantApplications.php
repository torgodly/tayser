<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Models\MerchantApplication;
use App\States\Organizations\MissingInfo;
use App\States\Organizations\Rejected;
use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Deletes applications left waiting on the applicant (missing information) or rejected and not
 * touched for 90 days, with their documents (ADR 0006, Merchant onboarding QA fixes): they hold
 * passport data, and the applicant can always start again. Scheduled daily; idempotent.
 */
class PurgeStaleMerchantApplications
{
    use AsAction;

    public const int RETENTION_DAYS = 90;

    public string $commandSignature = 'onboarding:purge-stale-applications';

    public string $commandDescription = 'Delete store applications left in missing information or rejected for 90 days.';

    public function handle(): int
    {
        $deleted = 0;

        MerchantApplication::query()
            ->whereIn('status', [MissingInfo::$name, Rejected::$name])
            ->where('updated_at', '<=', now()->subDays(self::RETENTION_DAYS))
            ->chunkById(100, function ($applications) use (&$deleted): void {
                foreach ($applications as $application) {
                    $deleted += $application->delete() === true ? 1 : 0;
                }
            });

        return $deleted;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Deleted {$this->handle()} stale application(s).");
    }
}
