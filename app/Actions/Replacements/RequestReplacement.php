<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Orders\OrderItemStatus;
use App\Enums\Replacements\ReplacementMessage;
use App\Enums\Replacements\ReplacementNotice;
use App\Enums\Replacements\ReplacementRefusalReason;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Models\Customer;
use App\Models\OrderItem;
use App\Models\ReplacementRequest;
use App\States\Orders\OrderStatus\Completed;
use App\States\Orders\OrderStatus\Delivered;
use App\States\Replacements\ReplacementStatus\NewRequest;
use App\States\Replacements\ReplacementStatus\OutOfWindow;
use App\Support\Calendar\BusinessDays;
use App\Support\Replacements\ReplacementPhotos;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step: asks the store to replace a defective product of a delivered order with the same one (GS10-01), with
 * a short summary, a description and 1–5 photos. Inside the 7 days from delivery the request is new; later it is out
 * of the window and the store may still accept it out of goodwill. Either way the store answers within 2 business
 * days. Bundles are not replaced piece by piece, and a line has one open request at a time.
 */
class RequestReplacement
{
    use AsAction;

    /**
     * @param  list<UploadedFile>  $photos
     */
    public function handle(Customer $customer, OrderItem $item, string $summary, string $description, array $photos): ReplacementRequest
    {
        $order = $item->order;

        if ($order->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        $this->ensureReplaceable($item);

        if (trim($summary) === '' || trim($description) === '') {
            throw new ReplacementRefusal(ReplacementRefusalReason::DefectRequired);
        }

        ReplacementPhotos::ensureValid($photos);

        try {
            $request = DB::transaction(fn (): ReplacementRequest => $this->open($customer, $item, trim($summary), trim($description), $photos));
        } catch (UniqueConstraintViolationException) {
            throw new ReplacementRefusal(ReplacementRefusalReason::AlreadyRequested);
        }

        return $request;
    }

    private function ensureReplaceable(OrderItem $item): void
    {
        $order = $item->order;

        if ((! $order->status instanceof Delivered && ! $order->status instanceof Completed) || $order->delivered_at === null) {
            throw new ReplacementRefusal(ReplacementRefusalReason::NotDelivered);
        }

        if ($item->status !== OrderItemStatus::Accepted || $item->product_variant_id === null) {
            throw new ReplacementRefusal(ReplacementRefusalReason::ItemNotReplaceable);
        }

        if ($item->replacementRequests()->whereNotIn('status', ['replaced', 'rejected'])->exists()) {
            throw new ReplacementRefusal(ReplacementRefusalReason::AlreadyRequested);
        }
    }

    /**
     * @param  list<UploadedFile>  $photos
     */
    private function open(Customer $customer, OrderItem $item, string $summary, string $description, array $photos): ReplacementRequest
    {
        $order = $item->order;
        $now = now();
        $withinWindow = $now->lessThanOrEqualTo(ReplacementRequest::windowEndsAt($order->delivered_at));

        $request = new ReplacementRequest;
        $request->forceFill([
            'defect_summary' => mb_substr($summary, 0, 120), 'defect_description' => mb_substr($description, 0, 1000),
            'merchant_id' => $order->merchant_id, 'branch_id' => $order->branch_id, 'order_id' => $order->id,
            'order_item_id' => $item->id, 'customer_id' => $customer->id, 'product_variant_id' => $item->product_variant_id,
            'status' => $withinWindow ? NewRequest::class : OutOfWindow::class,
            'delivered_at' => $order->delivered_at, 'within_window' => $withinWindow,
            'respond_by' => BusinessDays::after($now, ReplacementRequest::RESPONSE_BUSINESS_DAYS),
        ])->save();
        $request->forceFill(['reference' => sprintf('EX-%04d', 2000 + $request->id)])->save();

        ReplacementPhotos::attach($request, ReplacementRequest::CUSTOMER_PHOTOS, $photos);
        $request->load(['merchant', 'customer']);
        NotifyReplacementTeam::run($request, ReplacementNotice::Requested);
        NotifyReplacementCustomer::run($request, ReplacementMessage::Received);

        return $request;
    }
}
