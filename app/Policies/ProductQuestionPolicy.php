<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Models\Merchant;
use App\Models\ProductQuestion;
use App\Models\User;
use App\Policies\Concerns\ScopesCatalogActors;
use Illuminate\Auth\Access\Response;

/**
 * Product questions (MW-10.2) live in the merchant's conversations inbox: staff who use
 * conversations answer them; owners and branch managers hide them with a reason, and so does
 * the Tayser moderation team.
 */
class ProductQuestionPolicy
{
    use ScopesCatalogActors;

    public function viewAny(User $actor, Merchant $merchant): Response
    {
        return $this->merchantStaff($actor, $merchant->id, MerchantPermission::ConversationsUse);
    }

    public function answer(User $actor, ProductQuestion $question): Response
    {
        return $this->merchantStaff($actor, $question->product->merchant_id, MerchantPermission::ConversationsUse);
    }

    public function hide(User $actor, ProductQuestion $question): Response
    {
        if ($this->isTayser($actor)) {
            return $this->tayserStaff($actor, AdminPermission::CatalogModerate);
        }

        return $this->merchantStaff($actor, $question->product->merchant_id, MerchantPermission::ProductsManage);
    }
}
