<?php

declare(strict_types=1);

use App\Actions\Replacements\RequestReplacement;
use App\Enums\Identity\MerchantRole;
use App\Enums\Replacements\ReplacementNotice;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Models\ReplacementRequest;
use App\Notifications\Replacements\ReplacementNotification;
use App\States\Replacements\ReplacementStatus\NewRequest;
use App\States\Replacements\ReplacementStatus\OutOfWindow;
use App\Support\Calendar\BusinessDays;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Orders;
use Tests\Support\Replacements;

beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->customer = Orders::customer();
});

it('opens a new request inside the 7 days with photos, a 2-business-day deadline, the team told and the customer texted', function (): void {
    $this->freezeSecond();
    $order = Replacements::delivered($this->owner, $this->customer, $this->branch, $this->phone, daysAgo: 3);

    $request = RequestReplacement::run($this->customer, Replacements::line($order), 'أزرار لوحة المفاتيح', 'بعض الأزرار لا تستجيب.', Replacements::photos(2));

    expect($request->status)->toBeInstanceOf(NewRequest::class)
        ->and($request->reference)->toBe(sprintf('EX-%04d', 2000 + $request->id))
        ->and($request->within_window)->toBeTrue()
        ->and($request->respond_by->equalTo(BusinessDays::after(now(), 2)))->toBeTrue()
        ->and($request->branch_id)->toBe($this->branch->id)
        ->and($request->product_variant_id)->toBe($this->phone->id)
        ->and($request->getMedia(ReplacementRequest::CUSTOMER_PHOTOS))->toHaveCount(2)
        ->and(sms()->lastMessageTo($this->customer->phone->formatE164()))->toContain((string) $request->reference);

    Notification::assertSentTo([$this->owner, $this->manager], ReplacementNotification::class, fn (ReplacementNotification $n): bool => $n->notice === ReplacementNotice::Requested
        && $n->subject['replacement'] === $request->public_id && ! array_key_exists('phone', $n->subject));
    Notification::assertNotSentTo($this->seller, ReplacementNotification::class);
});

it('opens a late request out of the window, still answered within 2 business days', function (): void {
    $order = Replacements::delivered($this->owner, $this->customer, $this->branch, $this->phone, daysAgo: 12);

    $request = RequestReplacement::run($this->customer, Replacements::line($order), 'الشاشة تومض', 'تومض عند خفض السطوع.', Replacements::photos(1));

    expect($request->status)->toBeInstanceOf(OutOfWindow::class)->and($request->within_window)->toBeFalse()->and($request->windowDay())->toBe(12);
});

it('refuses another customer, an undelivered order, missing photos or description, and a second open request', function (): void {
    $order = Replacements::delivered($this->owner, $this->customer, $this->branch, $this->phone);
    $line = Replacements::line($order);

    expect(fn () => RequestReplacement::run(Orders::customer(), $line, 'عيب', 'وصف', Replacements::photos()))->toThrow(AuthorizationException::class)
        ->and(fn () => RequestReplacement::run($this->customer, $line, 'عيب', 'وصف', []))->toThrow(ReplacementRefusal::class, 'photos_required')
        ->and(fn () => RequestReplacement::run($this->customer, $line, 'عيب', 'وصف', Replacements::photos(6)))->toThrow(ReplacementRefusal::class, 'photos_required')
        ->and(fn () => RequestReplacement::run($this->customer, $line, ' ', 'وصف', Replacements::photos()))->toThrow(ReplacementRefusal::class, 'defect_required');

    RequestReplacement::run($this->customer, $line, 'عيب', 'وصف', Replacements::photos());
    expect(fn () => RequestReplacement::run($this->customer, $line->refresh(), 'عيب', 'وصف', Replacements::photos()))->toThrow(ReplacementRefusal::class, 'already_requested');

    $open = Replacements::line(Orders::place($this->customer, $this->branch, $this->phone));
    expect(fn () => RequestReplacement::run($this->customer, $open, 'عيب', 'وصف', Replacements::photos()))->toThrow(ReplacementRefusal::class, 'not_delivered');
});
