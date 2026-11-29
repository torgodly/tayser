<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Models\MerchantApplication;
use App\States\Organizations\Draft;
use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Deletes drafts not saved for 30 days, with their documents (MW-0.4: a draft is kept 30 days); the
 * personal data they hold is not kept longer than promised. Scheduled daily; idempotent.
 */
class ExpireMerchantApplicationDrafts
{
    use AsAction;

    public string $commandSignature = 'onboarding:expire-drafts';

    public string $commandDescription = 'Delete store application drafts older than 30 days.';

    public function handle(): int
    {
        $deleted = 0;

        MerchantApplication::query()
            ->where('status', Draft::$name)
            ->where('expires_at', '<=', now())
            ->chunkById(100, function ($drafts) use (&$deleted): void {
                foreach ($drafts as $draft) {
                    $deleted += $draft->delete() === true ? 1 : 0;
                }
            });

        return $deleted;
    }

    public function asCommand(Command $command): void
    {
        $command->info("Deleted {$this->handle()} expired application draft(s).");
    }
}
