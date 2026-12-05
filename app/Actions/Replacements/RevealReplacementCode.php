<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Replacements\ReplacementRefusalReason;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Models\Customer;
use App\Models\ReplacementRequest;
use App\States\Replacements\ReplacementStatus\ReplacementReady;
use Illuminate\Auth\Access\AuthorizationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step: shows the code for collecting the replacement once it is reserved (MW-5.1 «يُسلَّم برمز الاستلام»).
 */
class RevealReplacementCode
{
    use AsAction;

    public function handle(Customer $customer, ReplacementRequest $request): string
    {
        if ($request->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        if (! $request->status instanceof ReplacementReady || $request->handover_code === null) {
            throw new ReplacementRefusal(ReplacementRefusalReason::TransitionNotAllowed, ['status' => $request->status->label()]);
        }

        return $request->handover_code;
    }
}
