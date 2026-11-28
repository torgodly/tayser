<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Enums\Customers\CustomerMessage;
use App\Enums\Locale;
use App\Models\Customer;
use App\Support\Sms\SmsGateway;
use Closure;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Texts the customer through the SMS gateway once the surrounding transaction commits, so a
 * rolled-back decision never reaches them. Customers have no language preference yet, so messages
 * are in Arabic (ADR 0004 §5); a replacement given as a closure is rendered in that language too.
 * The message names no salary or national ID.
 */
class NotifyCustomer
{
    use AsAction;

    public function __construct(private readonly SmsGateway $sms) {}

    /**
     * @param  array<string, string|Closure(): string>  $replace
     */
    public function handle(Customer $customer, CustomerMessage $message, array $replace = []): void
    {
        $phone = $customer->phone;
        $previous = App::getLocale();
        App::setLocale(Locale::Arabic->value);

        try {
            $text = $message->text([
                'name' => $customer->name,
                ...array_map(fn (string|Closure $value): string => $value instanceof Closure ? $value() : $value, $replace),
            ]);
        } finally {
            App::setLocale($previous);
        }

        DB::afterCommit(fn () => $this->sms->send($phone, $text));
    }
}
