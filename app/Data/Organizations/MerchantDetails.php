<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use App\Models\ApprovalRequest;
use App\Models\Merchant;
use Illuminate\Support\Collection;

/**
 * Tayser's merchant drawer (A-3.2): the store with its branches, active transfer account, open
 * account change and owner, plus the rate or suspension proposals waiting for a second approval
 * («تغيير النسبة أو الإيقاف يحتاج موافقة ثانية»).
 */
final readonly class MerchantDetails
{
    /**
     * @param  Collection<int, ApprovalRequest>  $pendingApprovals
     */
    public function __construct(public Merchant $merchant, public Collection $pendingApprovals) {}
}
