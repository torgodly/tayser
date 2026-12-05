<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Exports\Transfers\MerchantTransfersExport;
use App\Http\Portals\PortalContext;
use App\Models\Merchant;
use App\Models\MerchantTransfer;
use App\Models\User;
use App\Support\Deductions\DeductionCalendar;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * «تصدير» on the bank transfers page (MW-6.3): every monthly transfer, an Excel sheet.
 */
class ExportMerchantTransfers
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant): MerchantTransfersExport
    {
        Gate::forUser($actor)->authorize('viewMerchant', [MerchantTransfer::class, $merchant]);

        return new MerchantTransfersExport($merchant);
    }

    public function asController(ActionRequest $request): BinaryFileResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);

        return Excel::download($this->handle($actor, $merchant), 'tayser-transfers-'.DeductionCalendar::today()->toDateString().'.xlsx');
    }
}
