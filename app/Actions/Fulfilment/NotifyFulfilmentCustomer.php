<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\FulfilmentMessage;
use App\Enums\Locale;
use App\Models\Order;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Texts the customer about their delivery once the surrounding transaction commits, in Arabic
 * (customers have no language preference yet, ADR 0006 Customers §14). Needs the order's
 * customer, merchant and branch loaded.
 */
class NotifyFulfilmentCustomer
{
    use AsAction;

    public function __construct(private readonly SmsGateway $sms) {}

    /**
     * @param  array<string, string>  $replace
     */
    public function handle(Order $order, FulfilmentMessage $message, array $replace = []): void
    {
        $previous = App::getLocale();
        App::setLocale(Locale::Arabic->value);

        try {
            $text = $message->text([
                'reference' => (string) $order->reference,
                'store' => $order->merchant->displayName(),
                'branch' => $order->branch->name,
                ...$replace,
            ]);
        } finally {
            App::setLocale($previous);
        }

        $phone = $order->customer->phone;
        DB::afterCommit(fn () => $this->sms->send($phone, $text));
    }
}
