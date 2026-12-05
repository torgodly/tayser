<?php

declare(strict_types=1);

namespace App\Support\Notifications;

use App\Notifications\Activation\ActivationRequestNotification;
use App\Notifications\Billing\BillingNotification;
use App\Notifications\Catalog\CatalogNotification;
use App\Notifications\Customers\CustomerSuspendedNotification;
use App\Notifications\Deductions\CollectionNotification;
use App\Notifications\Fulfilment\FulfilmentNotification;
use App\Notifications\Identity\SecurityEventNotification;
use App\Notifications\LimitIncrease\LimitIncreaseNotification;
use App\Notifications\Orders\OrderNotification;
use App\Notifications\Organizations\OnboardingNotification;
use App\Notifications\Replacements\ReplacementNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;

/**
 * Turns the database notifications every domain writes into one allow-listed shape for the notifications page and
 * the bell (MW-1.3): a `kind` the frontend words («طلب جديد من سالم و.»), the few display fields it may interpolate
 * (reference, masked customer name, amounts in dirham) and where it opens. Nothing else of the payload leaves.
 */
final class NotificationPresenter
{
    /** Domain of each notification class, and the payload key that names its event. */
    private const array DOMAINS = [
        OrderNotification::class => ['orders', 'notice'],
        FulfilmentNotification::class => ['fulfilment', 'notice'],
        ReplacementNotification::class => ['replacements', 'notice'],
        CatalogNotification::class => ['catalog', 'notice'],
        LimitIncreaseNotification::class => ['limit_increase', 'alert'],
        BillingNotification::class => ['billing', 'alert'],
        OnboardingNotification::class => ['onboarding', 'alert'],
        CollectionNotification::class => ['collections', 'alert'],
        SecurityEventNotification::class => ['security', 'event'],
        ActivationRequestNotification::class => ['activation', 'alert'],
        CustomerSuspendedNotification::class => ['customers', null],
    ];

    /** Merchant portal page each domain opens (nav route names). */
    private const array MERCHANT_TARGETS = [
        'orders' => 'orders',
        'fulfilment' => 'delivery',
        'replacements' => 'exchanges',
        'catalog' => 'products',
        'limit_increase' => 'limit-requests',
        'billing' => 'tayser-dues',
        'collections' => 'installments',
        'security' => 'settings.security',
        'onboarding' => 'settings.store',
        'customers' => 'orders',
    ];

    /** Display fields a notification may carry to the browser. */
    private const array PARAMS = ['reference', 'customer', 'customer_gender', 'customer_name', 'amount', 'difference_amount', 'increase_amount', 'branch', 'product', 'name', 'count'];

    /**
     * @return array{id: string, kind: string, params: array<string, int|string>, target: string|null, open_url: string|null, read: bool, created_at: string}
     */
    public static function present(DatabaseNotification $notification, string $portal): array
    {
        [$domain, $eventKey] = self::DOMAINS[$notification->type] ?? ['general', null];
        $data = $notification->data;
        $event = $eventKey === null ? 'suspended' : Arr::get($data, $eventKey);

        return [
            'id' => (string) $notification->id,
            'kind' => $domain.'.'.(is_string($event) ? $event : 'general'),
            'params' => self::params($data),
            'target' => self::target($domain, $data, $portal),
            'open_url' => Route::has("{$portal}.notifications.open") ? route("{$portal}.notifications.open", $notification->id, false) : null,
            'read' => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toIso8601String() ?? '',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, int|string>
     */
    private static function params(array $data): array
    {
        $flat = [
            'reference' => Arr::get($data, 'limit_increase_request.reference') ?? Arr::get($data, 'activation_request.reference'),
            'customer_name' => Arr::get($data, 'customer_name'),
            'name' => Arr::get($data, 'user.name'),
            'increase_amount' => Arr::get($data, 'increase_amount'),
            ...(is_array($data['subject'] ?? null) ? $data['subject'] : []),
        ];

        return array_filter(
            Arr::only($flat, self::PARAMS),
            fn (mixed $value): bool => is_string($value) || is_int($value),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function target(string $domain, array $data, string $portal): ?string
    {
        $subject = is_array($data['subject'] ?? null) ? $data['subject'] : [];

        if ($portal === 'merchant' && is_string($subject['sale_session'] ?? null)) {
            return route('merchant.sales.new', ['session' => $subject['sale_session']], false);
        }

        // A replacement notice opens its request's side panel (MW-5.1).
        if ($portal === 'merchant' && $domain === 'replacements' && is_string($subject['replacement'] ?? null)) {
            return route('merchant.exchanges', ['request' => $subject['replacement']], false);
        }

        // «انتهى الاستيراد» opens the import's own page (MW-2.3 4103:41515), with its rows and errors file.
        if ($portal === 'merchant' && $domain === 'catalog' && is_string($subject['import'] ?? null)) {
            return route('merchant.products.imports.show', ['import' => $subject['import']], false);
        }

        $page = $portal === 'merchant' ? (self::MERCHANT_TARGETS[$domain] ?? null) : null;

        return $page !== null && Route::has("merchant.{$page}") ? route("merchant.{$page}", [], false) : null;
    }
}
