<?php

declare(strict_types=1);

namespace App\States\Transfers\MerchantTransferStatus;

use App\Models\MerchantTransfer;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * The bank's monthly transfer to a merchant (docs/domain.md §5, B-6.1): scheduled for the transfer
 * day, paused while the store's account is not payable, late once the day passes, failed when the
 * payments system does not answer (back to scheduled for a retry), sent, then received with the
 * bank's reference.
 *
 * @extends State<MerchantTransfer>
 */
abstract class MerchantTransferStatus extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Scheduled::class)
            ->allowTransition([Scheduled::class, Late::class, Failed::class], Paused::class)
            ->allowTransition([Paused::class, Failed::class], Scheduled::class)
            ->allowTransition([Scheduled::class, Paused::class], Late::class)
            ->allowTransition([Scheduled::class, Late::class], Failed::class)
            ->allowTransition([Scheduled::class, Late::class, Failed::class], Sent::class)
            ->allowTransition(Sent::class, Received::class);
    }

    public function label(): string
    {
        return (string) __('collections.enums.merchant_transfer_status.'.$this->getValue());
    }

    /**
     * Not paid yet: installments may still be added and the bank may still execute it.
     */
    public function isOpen(): bool
    {
        return in_array($this->getValue(), self::openValues(), true);
    }

    public function isExecutable(): bool
    {
        return $this instanceof Scheduled || $this instanceof Late || $this instanceof Failed;
    }

    /**
     * @return list<string>
     */
    public static function openValues(): array
    {
        return [Scheduled::$name, Paused::$name, Late::$name, Failed::$name];
    }
}
