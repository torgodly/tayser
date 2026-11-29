<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\UserStatus;
use App\Enums\Organizations\MerchantMessage;
use App\Enums\Organizations\OnboardingAlert;
use App\Models\Merchant;
use App\Models\User;
use App\Notifications\Organizations\OnboardingNotification;
use App\Support\Sms\SmsGateway;
use Closure;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tells a store's owner about a change to the store (suspension, rate, transfer account): an SMS in
 * the owner's language and, once they have signed in, a portal notification. After commit.
 */
class NotifyMerchantOwners
{
    use AsAction;

    public function __construct(private readonly SmsGateway $sms) {}

    /**
     * @param  array<string, string|Closure(string): string>  $replace  a closure is rendered in each owner's language
     * @param  array<string, int|string|null>  $subject
     */
    public function handle(Merchant $merchant, MerchantMessage $message, OnboardingAlert $alert, array $replace = [], array $subject = []): int
    {
        $owners = $merchant->users()->holdingStaffRole([MerchantRole::Owner])->whereNot('status', UserStatus::Suspended)->get();
        $replace = ['merchant' => $merchant->trade_name, ...$replace];

        $owners->each(function (User $owner) use ($message, $replace): void {
            $locale = $owner->preferredLocale();
            $text = $message->text(array_map(fn (string|Closure $value): string => $value instanceof Closure ? $value($locale) : $value, $replace), $locale);
            DB::afterCommit(fn () => $this->sms->send($owner->phone, $text));
        });
        $owners->where('status', UserStatus::Active)
            ->each(fn (User $owner) => $owner->notify(OnboardingNotification::about($alert, ['merchant' => $merchant->public_id, ...$subject])));

        return $owners->count();
    }
}
