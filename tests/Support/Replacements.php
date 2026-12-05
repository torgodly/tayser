<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\RevealPickupCode;
use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\MarkOrderReady;
use App\Actions\Replacements\RequestReplacement;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\ReplacementRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Replacement test data built through the real actions: a pickup order delivered with the customer's code, and the
 * customer's request on its line with photos of the defect.
 */
final class Replacements
{
    /**
     * A delivered order of the variant, delivered `$daysAgo` days ago.
     */
    public static function delivered(User $staff, Customer $customer, Branch $branch, ProductVariant $variant, int $daysAgo = 2): Order
    {
        $order = Orders::place($customer, $branch, $variant);
        MarkOrderReady::run($staff, AcceptOrder::run($staff, $order));
        $delivered = HandOverOrder::run($staff, $branch, RevealPickupCode::run($customer, $order)->code, $order);
        $delivered->forceFill(['delivered_at' => now()->subDays($daysAgo)])->save();

        return $delivered->refresh();
    }

    public static function line(Order $order): OrderItem
    {
        return $order->items()->with('order')->firstOrFail();
    }

    /**
     * The customer's request on a newly delivered order.
     */
    public static function request(User $staff, Customer $customer, Branch $branch, ProductVariant $variant, int $daysAgo = 2): ReplacementRequest
    {
        $order = self::delivered($staff, $customer, $branch, $variant, $daysAgo);

        return RequestReplacement::run($customer, self::line($order), 'أزرار لوحة المفاتيح', 'بعض الأزرار لا تستجيب.', self::photos());
    }

    /**
     * @return list<UploadedFile>
     */
    public static function photos(int $count = 2): array
    {
        return array_map(fn (int $index): UploadedFile => UploadedFile::fake()->image("defect-{$index}.jpg", 320, 320), range(1, $count));
    }
}
