<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Data\Organizations\VerifiedApplicant;
use App\Models\MerchantApplication;
use App\Support\Money\Lyd;
use App\Support\Money\Rate;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The basic terms of the merchant agreement (MW-0.5 «الشروط الأساسية») for an approved application:
 * the rate p Tayser approved, a worked example of the customer price and of Tayser's share inside a
 * monthly installment (ADR 0002 §4, §6), and the partner banks that transfer installments.
 */
class PreviewMerchantAgreement
{
    use AsAction;

    /** The example drawn in the design: a store price of 3,750.00 and an installment of 375.00. */
    private const string EXAMPLE_PRICE = '3750.00';

    private const string EXAMPLE_INSTALLMENT = '375.00';

    /**
     * @return array{rate_bps: int, example_price: int, example_customer_price: int, example_installment: int, example_share: int, banks: list<string>}
     */
    public function handle(VerifiedApplicant $applicant, MerchantApplication $application): array
    {
        Gate::forUser(null)->authorize('edit', [$application, $applicant]);
        $rate = Rate::ofBasisPoints($application->rate_bps ?? 0);

        return [
            'rate_bps' => $application->rate_bps ?? 0,
            'example_price' => Lyd::of(self::EXAMPLE_PRICE)->dirham(),
            'example_customer_price' => Lyd::of(self::EXAMPLE_PRICE)->withMarkup($rate)->dirham(),
            'example_installment' => Lyd::of(self::EXAMPLE_INSTALLMENT)->dirham(),
            'example_share' => Lyd::of(self::EXAMPLE_INSTALLMENT)->shareAt($rate)->dirham(),
            'banks' => array_map(fn (array $bank): string => $bank['name'], ListPartnerBanks::run()),
        ];
    }
}
