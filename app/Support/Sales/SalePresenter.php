<?php

declare(strict_types=1);

namespace App\Support\Sales;

use App\Models\ProductVariant;
use App\Models\SaleSession;
use App\Support\Phone\LibyanPhone;
use Illuminate\Support\Collection;

/**
 * The in-store sale as the seller sees it (MW-1.2): allow-listed fields only. The customer is the abbreviated name
 * and the masked phone («سالم و.», «091 ••• 5678»); a number without an account shows masked too. The customer's
 * limit is never shown, only the monthly difference over it (kept by the page from the link check).
 */
final class SalePresenter
{
    /**
     * Needs customer, order and seller loaded.
     *
     * @param  Collection<int, ProductVariant>  $variants  the cart's variants (with product), keyed by id
     * @return array<string, mixed>
     */
    public static function row(SaleSession $session, Collection $variants): array
    {
        $names = array_values(array_filter(array_map(fn (array $line): ?string => $variants->get($line['variant_id'])?->product->name, $session->cart)));

        return [
            'public_id' => $session->public_id,
            'reference' => $session->limitIncreaseReference(),
            'status' => $session->status->getValue(),
            'outcome' => $session->outcome?->value,
            'customer' => self::customer($session),
            'items' => ['count' => array_sum(array_column($session->cart, 'quantity')), 'names' => array_slice($names, 0, 2)],
            'amount' => $session->cartTotalAmount(),
            'confirm_by' => $session->confirm_by?->toIso8601String(),
            'created_at' => $session->created_at->toIso8601String(),
            'order' => $session->order === null ? null : ['public_id' => $session->order->public_id, 'reference' => $session->order->reference],
        ];
    }

    /**
     * Everything the sale's panel needs: the row plus the cart lines, the active link code (shown as a QR) and the
     * figures of the last link check.
     *
     * @param  Collection<int, ProductVariant>  $variants
     * @param  array{code: string, expires_at: string}|null  $linkCode
     * @param  array<string, mixed>|null  $check  the figures kept from the last link check (SaleSessionCheck::figures())
     * @return array<string, mixed>
     */
    public static function details(SaleSession $session, Collection $variants, ?array $linkCode, ?array $check): array
    {
        return [
            ...self::row($session, $variants),
            'lines' => array_map(function (array $line) use ($variants): array {
                $variant = $variants->get($line['variant_id']);

                return [
                    'variant' => $variant?->public_id,
                    'name' => $variant?->product->name,
                    'options' => $variant === null || $variant->options === [] ? null : implode(' · ', $variant->options),
                    'sku' => $variant === null ? null : ($variant->sku ?? $variant->product->sku),
                    'quantity' => $line['quantity'],
                    'unit_amount' => $line['unit_amount'],
                ];
            }, $session->cart),
            'link_code' => $linkCode === null ? null : [...$linkCode, 'qr' => LinkCodeQr::dataUri($linkCode['code'])],
            'check' => $check,
        ];
    }

    /**
     * @return array{name: string|null, phone: string}|null
     */
    private static function customer(SaleSession $session): ?array
    {
        if ($session->customer !== null) {
            return ['name' => $session->customer->shopperDisplayName(), 'phone' => LibyanPhone::mask($session->customer->phone)];
        }

        $phone = $session->customer_phone === null ? null : LibyanPhone::parse($session->customer_phone);

        return $phone === null ? null : ['name' => null, 'phone' => LibyanPhone::mask($phone)];
    }
}
