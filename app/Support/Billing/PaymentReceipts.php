<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Enums\Billing\BillingRefusalReason;
use App\Exceptions\Billing\BillingRefused;
use App\Models\MerchantPayment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

/**
 * Receipt images of payments (R5.5 «صورة الإيصال»): JPEG, PNG, WebP or PDF up to 10 MB, checked by
 * content and kept with medialibrary on the private `local` disk under a random name.
 */
final class PaymentReceipts
{
    public static function validate(UploadedFile $file): void
    {
        $rules = ['file' => ['required', 'file', 'mimetypes:'.implode(',', MerchantPayment::RECEIPT_MIME_TYPES), 'max:'.MerchantPayment::RECEIPT_MAX_KILOBYTES]];

        if (! $file->isValid() || Validator::make(['file' => $file], $rules)->fails()) {
            throw new BillingRefused(BillingRefusalReason::InvalidReceipt);
        }
    }

    public static function attach(MerchantPayment $payment, UploadedFile $file): void
    {
        $payment->addMedia($file)
            ->usingFileName(str()->ulid()->toBase32().'.'.$file->guessExtension())
            ->toMediaCollection(MerchantPayment::RECEIPT);
        $payment->unsetRelation('media');
    }
}
