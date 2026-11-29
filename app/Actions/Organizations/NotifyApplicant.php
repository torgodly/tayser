<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Enums\Organizations\ApplicantMessage;
use App\Models\MerchantApplication;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Texts the applicant about their application's new status, in the language they applied in, once
 * the surrounding transaction commits (MW-0.4: every status change reaches the phone).
 */
class NotifyApplicant
{
    use AsAction;

    public function __construct(private readonly SmsGateway $sms) {}

    /**
     * @param  array<string, string>  $replace
     */
    public function handle(MerchantApplication $application, ApplicantMessage $message, array $replace = []): void
    {
        $phone = new PhoneNumber($application->owner_phone);
        $text = $message->text(['reference' => $application->reference(), ...$replace], $application->locale);

        DB::afterCommit(fn () => $this->sms->send($phone, $text));
    }
}
