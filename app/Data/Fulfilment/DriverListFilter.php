<?php

declare(strict_types=1);

namespace App\Data\Fulfilment;

use App\Enums\Fulfilment\DriverStatus;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * The driver registry's filters (MW-4.4): status, branch, and a search by name or phone.
 */
final readonly class DriverListFilter
{
    public function __construct(
        public ?DriverStatus $status = null,
        public ?Branch $branch = null,
        public ?string $search = null,
        public int $perPage = 20,
    ) {}

    /**
     * The registry's URL query: `status`, `search` and the owner's `branch` (branch-bound staff see their own).
     */
    public static function fromRequest(Request $request, User $actor, Merchant $merchant, int $perPage = 20): self
    {
        $branch = $request->query('branch');
        $search = $request->query('search');
        $status = $request->query('status');

        return new self(
            status: DriverStatus::tryFrom(is_string($status) ? $status : ''),
            branch: $actor->branch_id === null && is_string($branch) ? $merchant->branches()->where('public_id', $branch)->firstOrFail() : null,
            search: is_string($search) ? mb_substr($search, 0, 100) : null,
            perPage: $perPage,
        );
    }
}
