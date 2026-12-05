<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Locale;
use App\Enums\Replacements\ReplacementMessage;
use App\Models\ReplacementRequest;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Texts the customer about their replacement request once the surrounding transaction commits, in Arabic (customers
 * have no language preference yet): the reference, the store and what happens next, never the store's prices.
 */
class NotifyReplacementCustomer
{
    use AsAction;

    public function __construct(private readonly SmsGateway $sms) {}

    /**
     * Needs the customer and merchant loaded.
     *
     * @param  array<string, string>  $replace
     */
    public function handle(ReplacementRequest $request, ReplacementMessage $message, array $replace = []): void
    {
        $previous = App::getLocale();
        App::setLocale(Locale::Arabic->value);

        try {
            $text = $message->text([
                'reference' => (string) $request->reference,
                'store' => $request->merchant->displayName(),
                ...$replace,
            ]);
        } finally {
            App::setLocale($previous);
        }

        $phone = $request->customer->phone;
        DB::afterCommit(fn () => $this->sms->send($phone, $text));
    }
}
