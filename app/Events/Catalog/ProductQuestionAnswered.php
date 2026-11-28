<?php

declare(strict_types=1);

namespace App\Events\Catalog;

use App\Models\ProductQuestion;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A merchant published an answer (MW-10.2 «أُبلغ صاحب السؤال»). The Customers/Notifications
 * domain listens to tell the asker; the Catalog does not know how customers are reached.
 */
final class ProductQuestionAnswered implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly ProductQuestion $question) {}
}
