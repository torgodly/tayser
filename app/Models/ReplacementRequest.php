<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Replacements\ArbitrationDecision;
use App\Enums\Replacements\EscalationReason;
use App\Enums\Replacements\InspectionMethod;
use App\Enums\Replacements\ReplacementRejectionReason;
use App\Models\Concerns\HasPublicId;
use App\States\Replacements\ReplacementStatus\ReplacementStatus;
use Carbon\CarbonInterface;
use Database\Factories\ReplacementRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\ModelStates\HasStates;

/**
 * A customer's request to replace a defective product with the same one (MW5, GS10, ADR 0006 Replacements): the
 * delivered order line, the defect with the customer's photos, the store's answer within 2 business days, the
 * inspection (with the store's photos), the replacement reserved from branch stock and handed over by a code, or a
 * refusal the customer may dispute and Tayser arbitrates. The installment never changes.
 *
 * @property int $id
 * @property string $public_id
 * @property string|null $reference
 * @property int $merchant_id
 * @property int $branch_id
 * @property int $order_id
 * @property int $order_item_id
 * @property int $customer_id
 * @property int $product_variant_id
 * @property ReplacementStatus $status
 * @property string $defect_summary
 * @property string $defect_description
 * @property Carbon $delivered_at
 * @property bool $within_window
 * @property Carbon $respond_by
 * @property InspectionMethod|null $inspection_method
 * @property bool $goodwill
 * @property Carbon|null $accepted_at
 * @property int|null $accepted_by_id
 * @property Carbon|null $received_at
 * @property Carbon|null $inspection_by
 * @property Carbon|null $decided_at
 * @property int|null $decided_by_id
 * @property ReplacementRejectionReason|null $rejection_reason
 * @property string|null $rejection_note
 * @property Carbon|null $dispute_by
 * @property Carbon|null $supplier_ordered_at
 * @property int|null $replacement_branch_id
 * @property string|null $stock_reference
 * @property Carbon|null $replacement_ready_at
 * @property string|null $handover_code_hash
 * @property string|null $handover_code
 * @property int $handover_attempts
 * @property Carbon|null $handover_locked_until
 * @property Carbon|null $replaced_at
 * @property int|null $replaced_by_id
 * @property Carbon|null $disputed_at
 * @property string|null $dispute_note
 * @property Carbon|null $escalated_at
 * @property EscalationReason|null $escalation_reason
 * @property ArbitrationDecision|null $arbitration_decision
 * @property string|null $arbitration_note
 * @property Carbon|null $arbitrated_at
 * @property int|null $arbitrated_by_id
 * @property Carbon|null $replace_by
 * @property Carbon|null $closed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Merchant $merchant
 * @property-read Branch $branch
 * @property-read Order $order
 * @property-read OrderItem $item
 * @property-read Customer $customer
 * @property-read ProductVariant $variant
 * @property-read Branch|null $replacementBranch
 */
#[Hidden(['id', 'merchant_id', 'branch_id', 'order_id', 'order_item_id', 'customer_id', 'product_variant_id', 'replacement_branch_id', 'handover_code_hash', 'handover_code', 'handover_attempts', 'accepted_by_id', 'decided_by_id', 'replaced_by_id', 'arbitrated_by_id'])]
#[RouteKey('public_id')]
class ReplacementRequest extends Model implements HasMedia
{
    /** @use HasFactory<ReplacementRequestFactory> */
    use HasFactory, HasPublicId, HasStates, InteractsWithMedia;

    public const string CUSTOMER_PHOTOS = 'customer_photos';

    public const string INSPECTION_PHOTOS = 'inspection_photos';

    /** The replacement window after delivery (R: «خلال 7 أيام من الاستلام»). */
    public const int WINDOW_DAYS = 7;

    /** The store's answer, and the inspection once the product arrived, in business days. */
    public const int RESPONSE_BUSINESS_DAYS = 2;

    /** The customer may dispute a refusal within 48 hours (MW-5.2 «تأكيد الرفض»). */
    public const int DISPUTE_HOURS = 48;

    /** After Tayser rules for the customer, the store replaces within 3 days (A-5.2). */
    public const int ARBITRATED_REPLACE_DAYS = 3;

    /** The supplier's usual delivery of a missing replacement (MW-5.4 «من المورد · خلال 5 أيام»). */
    public const int SUPPLIER_DAYS = 5;

    public const int MAX_CODE_ATTEMPTS = 3;

    public const int CODE_LOCK_MINUTES = 15;

    public const int MAX_PHOTOS = 5;

    public const int PHOTO_MAX_KILOBYTES = 5120;

    /** @var list<string> */
    public const array PHOTO_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'goodwill' => false,
        'handover_attempts' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReplacementStatus::class,
            'delivered_at' => 'datetime',
            'within_window' => 'boolean',
            'respond_by' => 'datetime',
            'inspection_method' => InspectionMethod::class,
            'goodwill' => 'boolean',
            'accepted_at' => 'datetime',
            'received_at' => 'datetime',
            'inspection_by' => 'datetime',
            'decided_at' => 'datetime',
            'rejection_reason' => ReplacementRejectionReason::class,
            'dispute_by' => 'datetime',
            'supplier_ordered_at' => 'datetime',
            'replacement_ready_at' => 'datetime',
            'handover_code' => 'encrypted',
            'handover_attempts' => 'integer',
            'handover_locked_until' => 'datetime',
            'replaced_at' => 'datetime',
            'disputed_at' => 'datetime',
            'escalated_at' => 'datetime',
            'escalation_reason' => EscalationReason::class,
            'arbitration_decision' => ArbitrationDecision::class,
            'arbitrated_at' => 'datetime',
            'replace_by' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::CUSTOMER_PHOTOS)->useDisk('local')->acceptsMimeTypes(self::PHOTO_MIME_TYPES);
        $this->addMediaCollection(self::INSPECTION_PHOTOS)->useDisk('local')->acceptsMimeTypes(self::PHOTO_MIME_TYPES);
    }

    /**
     * @return BelongsTo<Merchant, $this>
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * The branch whose stock the replacement piece is reserved from (this branch, or another one of the store).
     *
     * @return BelongsTo<Branch, $this>
     */
    public function replacementBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'replacement_branch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replaced_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function arbitratedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'arbitrated_by_id');
    }

    /**
     * Requests a staff member may see: their store, and only their branch when branch-bound.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $actor): void
    {
        $query->where('merchant_id', $actor->organization_id)
            ->when($actor->branch_id !== null, fn (Builder $scoped) => $scoped->where('branch_id', $actor->branch_id));
    }

    /**
     * The last moment of the replacement window: 7 days after delivery.
     */
    public static function windowEndsAt(CarbonInterface $deliveredAt): Carbon
    {
        return Carbon::instance($deliveredAt)->addDays(self::WINDOW_DAYS);
    }

    /**
     * The day of the window the request was made on («اليوم 4 من 7»), from 1.
     */
    public function windowDay(): int
    {
        return max(1, (int) ceil($this->delivered_at->diffInSeconds($this->created_at) / 86_400));
    }

    public function isCodeLocked(CarbonInterface $now): bool
    {
        return $this->handover_locked_until !== null && $this->handover_locked_until->isAfter($now);
    }
}
