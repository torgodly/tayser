<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Catalog\RefreshBundlesOfProduct;
use App\Actions\Fulfilment\AccrueCashShareOnDelivery;
use App\Actions\Orders\HoldOrdersOfSuspendedCustomer;
use App\Contracts\Activation\BankCustomerDirectory;
use App\Contracts\Customers\CommittedObligations;
use App\Contracts\Customers\CustomerCapacity;
use App\Contracts\Customers\DeductionActivity;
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
use App\Models\AccountChangeRequest;
use App\Models\ActivationRequest;
use App\Models\ApprovalRequest;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\BankCustomerRecord;
use App\Models\Banner;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Bundle;
use App\Models\CapacityHold;
use App\Models\CashCollection;
use App\Models\Category;
use App\Models\Checkout;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DocumentRequest;
use App\Models\Driver;
use App\Models\DriverCashSettlement;
use App\Models\Invitation;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\LedgerAdjustment;
use App\Models\LimitIncreaseRequest;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\OrderRating;
use App\Models\Organization;
use App\Models\OtpChallenge;
use App\Models\PickupCode;
use App\Models\Product;
use App\Models\ProductImport;
use App\Models\ProductQuestion;
use App\Models\ProductReport;
use App\Models\ProductVariant;
use App\Models\SalaryUpdate;
use App\Models\SaleSession;
use App\Models\SensitiveReveal;
use App\Models\ShareAccrual;
use App\Models\StockMovement;
use App\Models\TayserOrganization;
use App\Models\TransferAccount;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Support\Activation\StoredBankCustomerDirectory;
use App\Support\Audit\AuditContext;
use App\Support\Customers\CustomerCapacityLedger;
use App\Support\Customers\NoCommittedObligations;
use App\Support\Customers\NoDeductionActivity;
use App\Support\Orders\LimitIncreaseHistoryOffers;
use App\Support\Orders\NoBankPlanPinning;
use App\Support\Orders\OrdersOfBranch;
use App\Support\Organizations\ManualEntryDocumentReader;
use App\Support\Sms\ArraySmsGateway;
use App\Support\Sms\LogSmsGateway;
use App\Support\Sms\SmsGateway;
use App\Support\TayserShare\AccruedShareCharges;
use App\Support\TayserShare\LedgerSharePayments;
use App\Support\Transfers\AccountChangeTransfersPause;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;
use Lorisleiva\Actions\Facades\Actions;
use Spatie\Activitylog\Actions\LogActivityAction;
use Spatie\Activitylog\Contracts\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SmsGateway::class, fn (Application $app): SmsGateway => match (config('services.sms.driver')) {
            'log' => new LogSmsGateway($app->isProduction()),
            'array' => new ArraySmsGateway,
            default => throw new InvalidArgumentException('Unsupported SMS driver ['.(string) config('services.sms.driver').'].'),
        });

        // Tayser-share statement sources: accruals and ledger payments until invoices and payments land.
        $this->app->bind(ShareCharges::class, AccruedShareCharges::class);
        $this->app->bind(SharePayments::class, LedgerSharePayments::class);
        // Customers: the capacity contract other domains call, and stand-ins the Plans and
        // Deductions domains replace with their own bindings.
        $this->app->bind(CustomerCapacity::class, CustomerCapacityLedger::class);
        $this->app->bindIf(CommittedObligations::class, NoCommittedObligations::class);
        $this->app->bindIf(DeductionActivity::class, NoDeductionActivity::class);
        $this->app->bind(BankCustomerDirectory::class, StoredBankCustomerDirectory::class);
        // Organizations and Transfers: the OCR stand-in until a provider is chosen (ADR 0001 §9),
        // open orders per branch (from the Orders domain), and the transfer pause.
        $this->app->bindIf(DocumentReader::class, ManualEntryDocumentReader::class);
        $this->app->bind(BranchOpenOrders::class, OrdersOfBranch::class);
        $this->app->bind(MerchantTransfersPaused::class, AccountChangeTransfersPause::class);
        // Orders: hooks the bank integration and the LimitIncrease domain replace with their own.
        $this->app->bindIf(BankPlanPinning::class, NoBankPlanPinning::class);
        $this->app->bindIf(LimitIncreaseOffers::class, LimitIncreaseHistoryOffers::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureModels();
        $this->configureLimitIncreases();
        $this->configureDefaults();
        $this->configureAudit();
        $this->configureCatalog();
        $this->configureOrders();
        $this->configureFulfilment();

        if ($this->app->runningInConsole()) {
            Actions::registerCommands();
        }
    }

    /**
     * Morph aliases of the limit-increase domain, merged into the enforced map (ADR 0006).
     */
    protected function configureLimitIncreases(): void
    {
        Relation::morphMap(['limit_increase_request' => LimitIncreaseRequest::class]);
    }

    /**
     * Strict models everywhere but production, and short, stable morph aliases (ADR 0001 §2).
     */
    protected function configureModels(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Relation::enforceMorphMap([
            'organization' => Organization::class,
            'merchant' => Merchant::class,
            'bank' => Bank::class,
            'tayser' => TayserOrganization::class,
            'branch' => Branch::class,
            'user' => User::class,
            'invitation' => Invitation::class,
            'trusted_device' => TrustedDevice::class,
            'otp_challenge' => OtpChallenge::class,
            'approval_request' => ApprovalRequest::class,
            'sensitive_reveal' => SensitiveReveal::class,
            'audit_entry' => AuditEntry::class,
            'ledger_account' => LedgerAccount::class,
            'ledger_adjustment' => LedgerAdjustment::class,
            'journal_entry' => JournalEntry::class,
            'journal_line' => JournalLine::class,
            'share_accrual' => ShareAccrual::class,
            'customer' => Customer::class,
            'bank_customer_record' => BankCustomerRecord::class,
            'activation_request' => ActivationRequest::class,
            'document_request' => DocumentRequest::class,
            'salary_update' => SalaryUpdate::class,
            'capacity_hold' => CapacityHold::class,
            'category' => Category::class,
            'product' => Product::class,
            'product_variant' => ProductVariant::class,
            'branch_stock' => BranchStock::class,
            'stock_movement' => StockMovement::class,
            'bundle' => Bundle::class,
            'product_import' => ProductImport::class,
            'product_question' => ProductQuestion::class,
            'product_report' => ProductReport::class,
            ...$this->contentAndOnboardingMorphs(),
        ]);
    }

    /**
     * Morph aliases of banners and of the onboarding and transfer-account records (kept apart so
     * configureModels() stays short).
     *
     * @return array<string, class-string<Model>>
     */
    protected function contentAndOnboardingMorphs(): array
    {
        return [
            'banner' => Banner::class,
            'merchant_application' => MerchantApplication::class,
            'transfer_account' => TransferAccount::class,
            'account_change_request' => AccountChangeRequest::class,
        ];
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
        ]);
        Event::listen(OrderDelivered::class, AccrueCashShareOnDelivery::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            $this->app->isProduction(),
        );

        // No composition rules (secure-coding); new devices always need an SMS code (ADR 0005).
        Password::defaults(function (): Password {
            $rule = Password::min(12)->max(64);

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });
    }

    /**
     * The one place that adds the request's IP address and user agent to every audit entry (ADR 0003 §3).
     */
    protected function configureAudit(): void
    {
        LogActivityAction::beforeLogging(function (Activity $activity): void {
            if (! $activity instanceof Model) {
                return;
            }

            $properties = $activity->getAttribute('properties');
            $current = $properties instanceof Collection ? $properties->all() : [];
            $activity->setAttribute('properties', collect([...$current, ...AuditContext::current()]));
        });
    }
}
