<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Data\Replacements\ReplacementListFilter;
use App\Exports\Replacements\MerchantReplacementsExport;
use App\Http\Portals\PortalContext;
use App\Models\Merchant;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\Support\Replacements\ReplacementFilters;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * «تصدير» on «الاستبدال» (MW-5.0): the requests the actor may see, with the list's current filters, as an Excel sheet.
 * Branch-bound staff export their branch only.
 */
class ExportMerchantReplacements
{
    use AsAction;

    public function handle(User $actor, Merchant $merchant, ReplacementListFilter $filter): MerchantReplacementsExport
    {
        Gate::forUser($actor)->authorize('viewAny', [ReplacementRequest::class, $merchant]);

        return new MerchantReplacementsExport($actor, $filter);
    }

    public function asController(ActionRequest $request): BinaryFileResponse
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);
        $filter = ReplacementFilters::fromRequest($request, $actor, $merchant, ShowMerchantReplacements::PER_PAGE);

        return Excel::download($this->handle($actor, $merchant, $filter), 'tayser-replacements-'.now()->setTimezone(ReplacementListFilter::TIMEZONE)->format('Y-m-d').'.xlsx');
    }
}
