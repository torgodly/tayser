<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Exports\Transfers\TransferStatementExport;
use App\Http\Portals\PortalContext;
use App\Models\MerchantTransfer;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * «تحميل كشف التحويل · Excel» (MW-6.3 «تفاصيل تحويل»): the installments one transfer pays. Another store's transfer
 * is a 404.
 */
class DownloadTransferStatement
{
    use AsAction;

    public function handle(User $actor, MerchantTransfer $transfer): TransferStatementExport
    {
        Gate::forUser($actor)->authorize('view', $transfer);

        return new TransferStatementExport($transfer);
    }

    public function asController(ActionRequest $request, MerchantTransfer $transfer): BinaryFileResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        abort_unless($transfer->merchant_id === $merchant->id, 404);

        return Excel::download($this->handle($actor, $transfer), 'tayser-transfer-'.$transfer->reference().'.xlsx');
    }
}
