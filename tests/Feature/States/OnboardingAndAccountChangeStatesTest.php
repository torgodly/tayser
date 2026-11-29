<?php

declare(strict_types=1);

use App\Models\AccountChangeRequest;
use App\Models\MerchantApplication;
use App\States\Organizations\Activated;
use App\States\Organizations\Approved;
use App\States\Organizations\Draft;
use App\States\Organizations\MissingInfo;
use App\States\Organizations\Rejected;
use App\States\Organizations\Submitted;
use App\States\Transfers\Active;
use App\States\Transfers\BankConfirming;
use App\States\Transfers\PendingOtp;
use App\States\Transfers\Rejected as AccountRejected;
use App\States\Transfers\TayserReview;
use Spatie\ModelStates\Exceptions\CouldNotPerformTransition;

it('allows only the application transitions of MW-0.4 and A-3.1', function (string $from, string $to, bool $allowed): void {
    $application = MerchantApplication::factory()->create(['status' => $from]);

    expect($application->status->canTransitionTo($to))->toBe($allowed);
})->with([
    'draft → submitted' => [Draft::class, Submitted::class, true],
    'submitted → missing items' => [Submitted::class, MissingInfo::class, true],
    'missing items → submitted' => [MissingInfo::class, Submitted::class, true],
    'missing items → rejected' => [MissingInfo::class, Rejected::class, true],
    'submitted → approved' => [Submitted::class, Approved::class, true],
    'approved → activated' => [Approved::class, Activated::class, true],
    'rejected → draft (re-apply)' => [Rejected::class, Draft::class, true],
    'draft → approved' => [Draft::class, Approved::class, false],
    'missing items → approved' => [MissingInfo::class, Approved::class, false],
    'approved → rejected' => [Approved::class, Rejected::class, false],
    'activated → draft' => [Activated::class, Draft::class, false],
    'submitted → activated' => [Submitted::class, Activated::class, false],
]);

it('allows only the account-change transitions of GS9', function (string $from, string $to, bool $allowed): void {
    $request = AccountChangeRequest::factory()->create(['status' => $from]);

    expect($request->status->canTransitionTo($to))->toBe($allowed);
})->with([
    'code → Tayser' => [PendingOtp::class, TayserReview::class, true],
    'Tayser → bank' => [TayserReview::class, BankConfirming::class, true],
    'bank → active' => [BankConfirming::class, Active::class, true],
    'Tayser rejects' => [TayserReview::class, AccountRejected::class, true],
    'bank rejects' => [BankConfirming::class, AccountRejected::class, true],
    'code → bank' => [PendingOtp::class, BankConfirming::class, false],
    'Tayser → active' => [TayserReview::class, Active::class, false],
    'rejected → active' => [AccountRejected::class, Active::class, false],
]);

it('throws on an illegal transition and reports which states edit, pause or stay open', function (): void {
    $application = MerchantApplication::factory()->create();
    $request = AccountChangeRequest::factory()->atTayser()->create();

    expect(fn () => $application->status->transitionTo(Approved::class))->toThrow(CouldNotPerformTransition::class)
        ->and($application->status->isEditable())->toBeTrue()
        ->and($application->status->label())->not->toBe('')
        ->and($request->status->pausesTransfers())->toBeTrue()
        ->and($request->status->isOpen())->toBeTrue();
});
