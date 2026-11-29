<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Models\Bank;
use App\Models\DeductionBatch;
use App\Models\User;
use App\Policies\Concerns\ScopesBankActors;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Monthly deductions (B-5, bank-web.md §1.1): the bank's collection officers and manager follow,
 * reconcile and approve their own bank's batches, mark failed installments and close the month.
 * Tayser watches every bank read-only (A-4). Another bank and every merchant get 404.
 */
class DeductionBatchPolicy
{
    use ScopesBankActors, ScopesCatalogActors;

    /**
     * The deduction dashboard, files, results and failed deductions of a bank (B-5.0–B-5.3).
     */
    public function viewBank(User $actor, Bank $bank): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::BanksView);
        }

        return $this->bankStaff($actor, $bank->id, BankPermission::DeductionsManage);
    }

    /**
     * Results, discrepancy decisions, approval, branch payments and moving to the end of the plan.
     */
    public function manageBank(User $actor, Bank $bank): Response
    {
        return $this->isTayser($actor) ? Response::deny() : $this->bankStaff($actor, $bank->id, BankPermission::DeductionsManage);
    }

    public function closeMonth(User $actor, Bank $bank): Response
    {
        return $this->isTayser($actor) ? Response::deny() : $this->bankStaff($actor, $bank->id, BankPermission::MonthClose);
    }

    public function view(User $actor, DeductionBatch $batch): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::BanksView);
        }

        return $this->bankStaff($actor, $batch->bank_id, BankPermission::DeductionsManage);
    }

    public function manage(User $actor, DeductionBatch $batch): Response
    {
        return $this->isTayser($actor) ? Response::deny() : $this->bankStaff($actor, $batch->bank_id, BankPermission::DeductionsManage);
    }
}
