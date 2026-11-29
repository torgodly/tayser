<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\Locale;
use App\Enums\Orders\OrderMessage;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Texts a customer about an order or an in-store sale once the surrounding transaction commits,
 * in Arabic (customers have no language preference yet, ADR 0006 Customers §14). The text names
 * the reference and customer amounts only, never the rate or the merchant's prices.
 */
class NotifyOrderCustomer
{
    use AsAction;

    public function __construct(private readonly SmsGateway $sms) {}

    /**
     * @param  array<string, string>  $replace
     */
    public function handle(PhoneNumber $phone, OrderMessage $message, array $replace = []): void
    {
        $previous = App::getLocale();
        App::setLocale(Locale::Arabic->value);

        try {
            $text = $message->text($replace);
        } finally {
            App::setLocale($previous);
        }

        DB::afterCommit(fn () => $this->sms->send($phone, $text));
    }
}
