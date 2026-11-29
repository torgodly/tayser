<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\IsAppendOnly;
use App\Support\Database\AppendOnlyBuilder;
use App\Support\Money\Lyd;
use Database\Factories\MerchantPaymentAllocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The part of an applied payment that settles one invoice, oldest invoice first. Append-only.
 *
 * @property int $id
 * @property int $merchant_payment_id
 * @property int $tayser_invoice_id
 * @property int $amount
 * @property Carbon $created_at
 * @property-read MerchantPayment $payment
 * @property-read TayserInvoice $invoice
 */
#[Fillable(['amount'])]
#[UseEloquentBuilder(AppendOnlyBuilder::class)]
class MerchantPaymentAllocation extends Model
{
    /** @use HasFactory<MerchantPaymentAllocationFactory> */
    use HasFactory, IsAppendOnly;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    /**
     * @return BelongsTo<MerchantPayment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(MerchantPayment::class, 'merchant_payment_id');
    }

    /**
     * @return BelongsTo<TayserInvoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(TayserInvoice::class, 'tayser_invoice_id');
    }

    public function amount(): Lyd
    {
        return Lyd::ofDirham($this->amount);
    }
}
