<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\BillingMessage;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\UserStatus;
use App\Models\Merchant;
use App\Models\User;
use App\Notifications\Billing\BillingNotification;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tells a store's owners about Tayser's share (merchant finance is owner-only, ADR 0006): an SMS in
 * each owner's language and a portal notification for owners who have signed in. After commit.
 */
class NotifyBillingOwners
{
    use AsAction;

    public function __construct(private readonly SmsGateway $sms) {}

    /**
     * @param  array<string, string>  $replace
     * @param  array<string, int|string|null>  $subject
     */
    public function handle(Merchant $merchant, BillingMessage $message, array $replace = [], array $subject = []): int
    {
        $owners = $merchant->users()->holdingStaffRole([MerchantRole::Owner])->whereNot('status', UserStatus::Suspended)->get();
        $replace = ['merchant' => $merchant->trade_name, ...$replace];

        $owners->each(function (User $owner) use ($message, $replace): void {
            $text = $message->text($replace, $owner->preferredLocale());
            DB::afterCommit(fn () => $this->sms->send($owner->phone, $text));
        });
        $owners->where('status', UserStatus::Active)
            ->each(fn (User $owner) => $owner->notify(new BillingNotification($message->alert(), ['merchant' => $merchant->public_id, ...$subject])));

        return $owners->count();
    }
}
