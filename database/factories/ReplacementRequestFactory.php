<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Orders\OrderItemStatus;
use App\Enums\Replacements\InspectionMethod;
use App\Enums\Replacements\ReplacementRejectionReason;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReplacementRequest;
use App\States\Replacements\ReplacementStatus\AcceptedForInspection;
use App\States\Replacements\ReplacementStatus\Disputed;
use App\States\Replacements\ReplacementStatus\Escalated;
use App\States\Replacements\ReplacementStatus\Inspecting;
use App\States\Replacements\ReplacementStatus\NewRequest;
use App\States\Replacements\ReplacementStatus\OutOfWindow;
use App\States\Replacements\ReplacementStatus\Rejected;
use App\Support\Calendar\BusinessDays;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A new replacement request on a delivered order's line (MW-5.1 «أزرار لوحة المفاتيح»), made today, two days after
 * delivery; the store, branch, customer and product follow the line.
 *
 * @extends Factory<ReplacementRequest>
 */
class ReplacementRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $line = fn (array $attributes): OrderItem => OrderItem::query()->with('order')->findOrFail((int) $attributes['order_item_id']);

        return [
            'order_item_id' => OrderItem::factory()->state(['status' => OrderItemStatus::Accepted])
                ->for(Order::factory()->delivered()->state(['delivered_at' => now()->subDays(2)])),
            'order_id' => fn (array $attributes): int => $line($attributes)->order_id,
            'merchant_id' => fn (array $attributes): int => $line($attributes)->order->merchant_id,
            'branch_id' => fn (array $attributes): int => $line($attributes)->order->branch_id,
            'customer_id' => fn (array $attributes): int => $line($attributes)->order->customer_id,
            'product_variant_id' => fn (array $attributes): int => (int) $line($attributes)->product_variant_id,
            'reference' => fn (): string => 'EX-'.fake()->unique()->numberBetween(1000, 9999),
            'status' => NewRequest::class,
            'defect_summary' => 'أزرار لوحة المفاتيح',
            'defect_description' => 'بعض أزرار لوحة المفاتيح لا تستجيب منذ اليوم الثاني.',
            'delivered_at' => fn (array $attributes) => $line($attributes)->order->delivered_at,
            'within_window' => true,
            'respond_by' => BusinessDays::after(now(), ReplacementRequest::RESPONSE_BUSINESS_DAYS),
        ];
    }

    public function outOfWindow(): static
    {
        return $this->state(['status' => OutOfWindow::class, 'within_window' => false]);
    }

    public function overdue(): static
    {
        return $this->state(['respond_by' => now()->subMinute()]);
    }

    public function acceptedForInspection(InspectionMethod $method = InspectionMethod::CustomerBrings): static
    {
        return $this->state(['status' => AcceptedForInspection::class, 'inspection_method' => $method, 'accepted_at' => now()]);
    }

    public function inspecting(): static
    {
        return $this->acceptedForInspection()->state([
            'status' => Inspecting::class,
            'received_at' => now(),
            'inspection_by' => BusinessDays::after(now(), ReplacementRequest::RESPONSE_BUSINESS_DAYS),
        ]);
    }

    public function rejected(ReplacementRejectionReason $reason = ReplacementRejectionReason::NoDefectFound): static
    {
        return $this->state([
            'status' => Rejected::class, 'rejection_reason' => $reason, 'decided_at' => now(), 'closed_at' => now(),
            'dispute_by' => $reason->disputable() ? now()->addHours(ReplacementRequest::DISPUTE_HOURS) : null,
        ]);
    }

    public function disputed(): static
    {
        return $this->rejected(ReplacementRejectionReason::MisuseDamage)->state(['status' => Disputed::class, 'disputed_at' => now(), 'closed_at' => null]);
    }

    public function escalated(): static
    {
        return $this->state(['status' => Escalated::class, 'respond_by' => now()->subHour(), 'escalated_at' => now()]);
    }
}
