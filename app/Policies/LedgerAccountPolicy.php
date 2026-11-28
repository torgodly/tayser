<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Identity\Portal;
use App\Models\Bank;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use BackedEnum;
use Illuminate\Auth\Access\Response;

/**
 * Each organization reads only its own book (rules.md §8): merchant finance (owner), the bank's
 * accounting staff (collection officer, manager) and Tayser finance. Another organization's book
 * does not exist for the actor (404).
 */
class LedgerAccountPolicy
{
    public function viewBook(User $actor, Merchant|Bank|TayserOrganization $book): Response
    {
        return $this->decide($actor, $book->getMorphClass(), (int) $book->getKey(), $this->viewPermission($actor->portal()));
    }

    public function view(User $actor, LedgerAccount $account): Response
    {
        return $this->decide($actor, $account->book_type, $account->book_id, $this->viewPermission($actor->portal()));
    }

    public function exportBook(User $actor, Merchant|Bank|TayserOrganization $book): Response
    {
        return $this->decide($actor, $book->getMorphClass(), (int) $book->getKey(), $this->exportPermission($actor->portal()));
    }

    public function export(User $actor, LedgerAccount $account): Response
    {
        return $this->decide($actor, $account->book_type, $account->book_id, $this->exportPermission($actor->portal()));
    }

    private function decide(User $actor, string $bookType, int $bookId, BackedEnum $permission): Response
    {
        if ($actor->organization_type !== $bookType || $actor->organization_id !== $bookId) {
            return Response::denyAsNotFound();
        }

        return $actor->isActive() && $actor->hasPermissionTo($permission) ? Response::allow() : Response::deny();
    }

    private function viewPermission(Portal $portal): BackedEnum
    {
        return match ($portal) {
            Portal::Merchant => MerchantPermission::FinanceView,
            Portal::Bank => BankPermission::AccountingView,
            Portal::Admin => AdminPermission::FinanceManage,
        };
    }

    private function exportPermission(Portal $portal): BackedEnum
    {
        return match ($portal) {
            Portal::Merchant => MerchantPermission::FinanceExport,
            Portal::Bank => BankPermission::AccountingView,
            Portal::Admin => AdminPermission::LedgerExport,
        };
    }
}
