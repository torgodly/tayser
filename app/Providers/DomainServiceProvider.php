<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Catalog\RefreshBundlesOfProduct;
use App\Actions\Fulfilment\AccrueCashShareOnDelivery;
use App\Actions\LimitIncrease\CancelLimitIncreasesOfSuspendedCustomer;
use App\Actions\Orders\HoldOrdersOfSuspendedCustomer;
use App\Contracts\Billing\AutoDebitGateway;
use App\Contracts\Customers\CustomerCapacity;
use App\Contracts\Orders\BankPlanPinning;
use App\Contracts\Orders\LimitIncreaseOffers;
use App\Contracts\Organizations\BranchOpenOrders;
use App\Contracts\Organizations\DocumentReader;
use App\Contracts\TayserShare\ShareCharges;
use App\Contracts\TayserShare\SharePayments;
use App\Contracts\Transfers\MerchantTransfersPaused;
use App\Events\Catalog\ProductRestocked;
use App\Events\Catalog\ProductSoldOut;
use App\Events\Customers\CustomerSuspended;
use App\Events\Orders\OrderDelivered;
use App\Models\AutoDebitMandate;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\CashCollection;
use App\Models\Checkout;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Driver;
use App\Models\DriverCashSettlement;
use App\Models\FinanceExport;
use App\Models\LimitIncreaseRequest;
use App\Models\MerchantPayment;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\OrderRating;
use App\Models\PickupCode;
use App\Models\ReplacementRequest;
use App\Models\SaleSession;
use App\Models\TayserInvoice;
use App\Support\Billing\FakeAutoDebitGateway;
use App\Support\Billing\InvoicedShareCharges;
use App\Support\Customers\CustomerCapacityLedger;
use App\Support\Fulfilment\BranchOpenWork;
use App\Support\Orders\LimitIncreaseHistoryOffers;
use App\Support\Orders\NoBankPlanPinning;
use App\Support\Organizations\ManualEntryDocumentReader;
use App\Support\TayserShare\LedgerSharePayments;
use App\Support\Transfers\AccountChangeTransfersPause;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Wiring of the business domains: cross-domain contracts bound to their implementations, morph
 * aliases merged into the enforced map, and domain event listeners (ADR 0006). Kept apart from
 * AppServiceProvider so each domain adds its lines here.
 */
class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Tayser-share statement sources: issued invoices (and accruals not billed yet), and the
        // payments applied to Tayser's book.
        $this->app->bind(ShareCharges::class, InvoicedShareCharges::class);
        $this->app->bind(SharePayments::class, LedgerSharePayments::class);
        // Customers: the capacity contract other domains call. Committed installments, running
        // deductions and the bank file net of Tayser's own deductions are bound by
        // CollectionsServiceProvider (Plans and Deductions).
        $this->app->bind(CustomerCapacity::class, CustomerCapacityLedger::class);
        // Organizations and Transfers: a branch's open work (Orders and Fulfilment) and the transfer pause.
        $this->app->bind(BranchOpenOrders::class, BranchOpenWork::class);
        $this->app->bind(MerchantTransfersPaused::class, AccountChangeTransfersPause::class);
        // Orders: the limit-increase offer at an over-limit in-store sale (LimitIncrease domain).
        $this->app->bind(LimitIncreaseOffers::class, LimitIncreaseHistoryOffers::class);
        // Integration stand-ins until the external systems exist (ADR 0006, Integration stand-ins):
        // the bank's auto-debit, the document reader (OCR, ADR 0001 §9) and pinning a plan at the bank.
        $this->app->singletonIf(AutoDebitGateway::class, FakeAutoDebitGateway::class);
        $this->app->bindIf(DocumentReader::class, ManualEntryDocumentReader::class);
        $this->app->bindIf(BankPlanPinning::class, NoBankPlanPinning::class);
    }

    public function boot(): void
    {
        $this->configureLimitIncreases();
        $this->configureBilling();
        $this->configureCatalog();
        $this->configureOrders();
        $this->configureFulfilment();
    }

    /**
     * Morph aliases of the limit-increase domain, merged into the enforced map (ADR 0006).
     */
    protected function configureLimitIncreases(): void
    {
        Relation::morphMap(['limit_increase_request' => LimitIncreaseRequest::class]);
    }

    /**
     * Morph aliases of the share-billing domain, merged into the enforced map (ADR 0006).
     */
    protected function configureBilling(): void
    {
        Relation::morphMap([
            'tayser_invoice' => TayserInvoice::class,
            'merchant_payment' => MerchantPayment::class,
            'auto_debit_mandate' => AutoDebitMandate::class,
            'finance_export' => FinanceExport::class,
        ]);
    }

    /**
     * Bundles follow their products' stock (MW-2.4): a sold-out item stops them, a restock resumes them.
     */
    protected function configureCatalog(): void
    {
        Event::listen(ProductSoldOut::class, RefreshBundlesOfProduct::class);
        Event::listen(ProductRestocked::class, RefreshBundlesOfProduct::class);
    }

    /**
     * The Orders and Sales morph aliases (added to the enforced map), and a customer suspended by
     * the bank putting their open installment orders on hold (GS5-06).
     */
    protected function configureOrders(): void
    {
        Relation::morphMap([
            'checkout' => Checkout::class,
            'sale_session' => SaleSession::class,
            'order' => Order::class,
            'order_item' => OrderItem::class,
            'order_event' => OrderEvent::class,
        ]);
        Event::listen(CustomerSuspended::class, HoldOrdersOfSuspendedCustomer::class);
        Event::listen(CustomerSuspended::class, CancelLimitIncreasesOfSuspendedCustomer::class);
    }

    /**
     * The Fulfilment morph aliases (drivers are ledger counterparties), and Tayser's cash share
     * accrued when a cash sale is delivered.
     */
    protected function configureFulfilment(): void
    {
        Relation::morphMap([
            'driver' => Driver::class,
            'delivery' => Delivery::class,
            'pickup_code' => PickupCode::class,
            'cash_collection' => CashCollection::class,
            'driver_cash_settlement' => DriverCashSettlement::class,
            'order_rating' => OrderRating::class,
            'replacement_request' => ReplacementRequest::class,
        ]);
        Event::listen(OrderDelivered::class, AccrueCashShareOnDelivery::class);
    }
}
