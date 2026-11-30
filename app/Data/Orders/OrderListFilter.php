<?php

declare(strict_types=1);

namespace App\Data\Orders;

use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\OrderSource;
use App\Enums\Orders\PaymentType;
use App\Models\Branch;
use App\Models\Merchant;
use App\States\Orders\OrderStatus\Accepted;
use App\States\Orders\OrderStatus\AutoRejected;
use App\States\Orders\OrderStatus\CancelledByCustomer;
use App\States\Orders\OrderStatus\Completed;
use App\States\Orders\OrderStatus\Delivered;
use App\States\Orders\OrderStatus\NewOrder;
use App\States\Orders\OrderStatus\OnHold;
use App\States\Orders\OrderStatus\PartiallyRejected;
use App\States\Orders\OrderStatus\Preparing;
use App\States\Orders\OrderStatus\Ready;
use App\States\Orders\OrderStatus\Rejected;
use App\States\Orders\OrderStatus\WithDriver;
use Carbon\CarbonImmutable;

/**
 * Filters of the orders lists (MW-3.0, A-5.0): a status tab, the branch, a date range (Tripoli
 * calendar days), the way of paying, the source, pickup or delivery («الاستلام»), a search by
 * reference or customer name, and, for Tayser, the store. `settledSince` keeps the delivered or
 * closed tab to orders delivered or closed since then (MW-3.0 «46 هذا الشهر», «3 ملغاة هذا الأسبوع»).
 */
final readonly class OrderListFilter
{
    public const string TIMEZONE = 'Africa/Tripoli';

    /** @var array<string, list<string>> */
    public const array TABS = [
        'needs_action' => ['new', 'on_hold'],
        'new' => ['new'],
        'preparing' => ['accepted', 'preparing', 'partially_rejected'],
        'ready' => ['ready', 'with_driver'],
        'delivered' => ['delivered', 'completed'],
        'closed' => ['rejected', 'auto_rejected', 'cancelled_by_customer'],
    ];

    public function __construct(
        public ?string $tab = null,
        public ?Branch $branch = null,
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $to = null,
        public ?PaymentType $paymentType = null,
        public ?OrderSource $source = null,
        public ?string $search = null,
        public ?Merchant $merchant = null,
        public int $perPage = 20,
        public ?FulfilmentMethod $fulfilment = null,
        public ?CarbonImmutable $settledSince = null,
    ) {}

    /**
     * The statuses of the chosen tab; null for every status.
     *
     * @return list<string>|null
     */
    public function statuses(): ?array
    {
        return $this->tab === null ? null : (self::TABS[$this->tab] ?? []);
    }

    /**
     * Every status name, to check the tabs stay in step with the state machine.
     *
     * @return list<string>
     */
    public static function allStatuses(): array
    {
        return array_map(fn (string $state): string => $state::$name, [
            NewOrder::class, Accepted::class, Preparing::class, Ready::class, WithDriver::class, Delivered::class,
            Completed::class, Rejected::class, PartiallyRejected::class, AutoRejected::class, CancelledByCustomer::class,
            OnHold::class,
        ]);
    }
}
