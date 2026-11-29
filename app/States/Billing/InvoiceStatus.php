<?php

declare(strict_types=1);

namespace App\States\Billing;

use App\Models\TayserInvoice;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * A share invoice's life (domain.md §6, MW-7.0/7.1): upcoming while its month runs (a projection,
 * refreshed daily), issued on the 1st of the next month, overdue once its due date passes unpaid,
 * and paid when its payments cover it. A partly paid invoice stays issued or overdue; the amounts
 * tell it apart.
 *
 * @extends State<TayserInvoice>
 */
abstract class InvoiceStatus extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Upcoming::class)
            ->allowTransition(Upcoming::class, Issued::class)
            ->allowTransition(Issued::class, Overdue::class)
            ->allowTransition([Issued::class, Overdue::class], Paid::class);
    }

    public function label(?string $locale = null): string
    {
        return __('billing.enums.invoice_status.'.$this->getValue(), [], $locale);
    }

    /**
     * Issued and not yet fully paid: payments are allocated to it.
     */
    public function isOpen(): bool
    {
        return $this instanceof Issued || $this instanceof Overdue;
    }

    /**
     * @return list<string>
     */
    public static function openValues(): array
    {
        return [Issued::$name, Overdue::$name];
    }

    /**
     * @return list<string>
     */
    public static function billedValues(): array
    {
        return [Issued::$name, Overdue::$name, Paid::$name];
    }
}
