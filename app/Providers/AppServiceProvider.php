<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\TayserShare\ShareCharges;
use App\Contracts\TayserShare\SharePayments;
use App\Models\ApprovalRequest;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Invitation;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\LedgerAdjustment;
use App\Models\Merchant;
use App\Models\Organization;
use App\Models\OtpChallenge;
use App\Models\SensitiveReveal;
use App\Models\ShareAccrual;
use App\Models\TayserOrganization;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Support\Audit\AuditContext;
use App\Support\Sms\ArraySmsGateway;
use App\Support\Sms\LogSmsGateway;
use App\Support\Sms\SmsGateway;
use App\Support\TayserShare\AccruedShareCharges;
use App\Support\TayserShare\LedgerSharePayments;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureModels();
        $this->configureDefaults();
        $this->configureAudit();

        if ($this->app->runningInConsole()) {
            Actions::registerCommands();
        }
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
        ]);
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
