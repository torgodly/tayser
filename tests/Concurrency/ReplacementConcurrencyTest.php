<?php

declare(strict_types=1);

use App\Actions\Replacements\AcceptReplacementForInspection;
use App\Actions\Replacements\ConfirmReplacement;
use App\Actions\Replacements\EscalateOverdueReplacements;
use App\Actions\Replacements\HandOverReplacement;
use App\Actions\Replacements\RevealReplacementCode;
use App\Enums\Identity\MerchantRole;
use App\Enums\Replacements\InspectionMethod;
use App\Models\ReplacementRequest;
use App\States\Replacements\ReplacementStatus\Escalated;
use App\States\Replacements\ReplacementStatus\Replaced;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Concurrency;
use Tests\Support\Orders;
use Tests\Support\Replacements;

beforeEach(function (): void {
    Storage::fake('local');
    $this->branch = Orders::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
});

it('reserves the last piece for exactly one of two replacements confirmed at once (ADR 0006 Replacements)', function (): void {
    $phone = Orders::phone($this->branch, 3);
    $first = AcceptReplacementForInspection::run($this->owner, Replacements::request($this->owner, Orders::customer(), $this->branch, $phone), InspectionMethod::CustomerBrings);
    $second = AcceptReplacementForInspection::run($this->owner, Replacements::request($this->owner, Orders::customer(), $this->branch, $phone), InspectionMethod::CustomerBrings);
    expect(Orders::stock($phone, $this->branch)->available())->toBe(1);

    $outcomes = Concurrency::race([
        fn () => ConfirmReplacement::run($this->owner, $first),
        fn () => ConfirmReplacement::run($this->owner, $second),
    ]);

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and(array_count_values($outcomes)[Concurrency::OK] ?? 0)->toBe(1)
        ->and(implode(' ', $outcomes))->toContain('no_replacement_in_branch')
        ->and(Orders::stock($phone, $this->branch)->available())->toBe(0);
});

it('lets exactly one of an acceptance and the escalation at the deadline win', function (): void {
    $request = Replacements::request($this->owner, Orders::customer(), $this->branch, Orders::phone($this->branch));
    ReplacementRequest::query()->whereKey($request->id)->update(['respond_by' => now()->subSecond()]);

    $outcomes = Concurrency::race([
        fn () => EscalateOverdueReplacements::run(),
        fn () => AcceptReplacementForInspection::run($this->owner, $request, InspectionMethod::CustomerBrings),
    ]);

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and($outcomes[0])->toBe(Concurrency::OK)
        ->and($outcomes[1])->toMatch('/deadline_passed|transition_not_allowed/')
        ->and($request->refresh()->status)->toBeInstanceOf(Escalated::class);
});

it('hands a replacement over once when the code is entered twice at once', function (): void {
    $phone = Orders::phone($this->branch, 3);
    $customer = Orders::customer();
    $ready = ConfirmReplacement::run($this->owner, AcceptReplacementForInspection::run($this->owner, Replacements::request($this->owner, $customer, $this->branch, $phone), InspectionMethod::CustomerBrings));
    $code = RevealReplacementCode::run($customer, $ready);
    $before = Orders::stock($phone, $this->branch)->quantity;

    $outcomes = Concurrency::race([
        fn () => HandOverReplacement::run($this->owner, $ready, $code),
        fn () => HandOverReplacement::run($this->owner, $ready, $code),
    ]);

    expect(Concurrency::deadlocks($outcomes))->toBe(0)
        ->and(array_count_values($outcomes)[Concurrency::OK] ?? 0)->toBe(1)
        ->and(implode(' ', $outcomes))->toContain('transition_not_allowed')
        ->and($ready->refresh()->status)->toBeInstanceOf(Replaced::class)
        ->and(Orders::stock($phone, $this->branch)->quantity)->toBe($before - 1);
});
