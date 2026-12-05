<?php

declare(strict_types=1);

namespace App\Actions\Plans;

use App\Data\Plans\InstallmentListFilter;
use App\Exports\Plans\MerchantInstallmentsExport;
use App\Http\Portals\PortalContext;
use App\Models\InstallmentPlan;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * «تصدير» on the installments page (MW-6.0): the month's installments as filtered now, an Excel sheet.
 */
class ExportMerchantInstallments
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, InstallmentListFilter $filter): MerchantInstallmentsExport
    {
        Gate::forUser($actor)->authorize('viewMerchant', [InstallmentPlan::class, $merchant]);

        return new MerchantInstallmentsExport($actor, $merchant, $filter);
    }

    public function asController(ActionRequest $request): BinaryFileResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $filter = InstallmentListFilter::fromRequest($request, $actor, $merchant, FindCollectionMonth::run($merchant));

        return Excel::download($this->handle($actor, $merchant, $filter), 'tayser-installments-'.$filter->month->format('Y-m').'.xlsx');
    }
}
