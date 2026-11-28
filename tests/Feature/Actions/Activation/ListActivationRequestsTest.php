<?php

declare(strict_types=1);

use App\Actions\Activation\ListActivationRequests;
use App\Data\Activation\ActivationListCriteria;
use App\Enums\Activation\MatchOutcome;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Models\ActivationRequest;
use App\Models\Bank;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->bank = Bank::factory()->create();
    $this->officer = staffMember(BankRole::ActivationOfficer, $this->bank);
});

it('shows an empty page when nothing is waiting', function (): void {
    expect(ListActivationRequests::run($this->officer)->total())->toBe(0);
});

it('lists the bank\'s requests closest to their deadline first (B2-01)', function (): void {
    $later = ActivationRequest::factory()->for($this->bank)->create(['due_at' => now()->addHours(20)]);
    $sooner = ActivationRequest::factory()->for($this->bank)->create(['due_at' => now()->addHours(2)]);
    ActivationRequest::factory()->create();

    $page = ListActivationRequests::run($this->officer);

    expect($page->total())->toBe(2)
        ->and(collect($page->items())->map->id->all())->toBe([$sooner->id, $later->id]);
});

it('filters by status, match result, mine and reference', function (): void {
    $mine = ActivationRequest::factory()->for($this->bank)->underReview($this->officer)->create(['match_outcome' => MatchOutcome::SalaryMismatch]);
    ActivationRequest::factory()->for($this->bank)->create();

    expect(ListActivationRequests::run($this->officer, new ActivationListCriteria(status: 'under_review'))->total())->toBe(1)
        ->and(ListActivationRequests::run($this->officer, new ActivationListCriteria(outcome: MatchOutcome::SalaryMismatch))->total())->toBe(1)
        ->and(ListActivationRequests::run($this->officer, new ActivationListCriteria(onlyMine: true))->items()[0]->is($mine))->toBeTrue()
        ->and(ListActivationRequests::run($this->officer, new ActivationListCriteria(search: strtolower($mine->reference)))->total())->toBe(1)
        ->and(fn () => new ActivationListCriteria(status: 'nope'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => new ActivationListCriteria(perPage: 500))->toThrow(InvalidArgumentException::class);
});

it('loads a page in a fixed number of queries', function (): void {
    ActivationRequest::factory()->count(2)->for($this->bank)->underReview($this->officer)->create();
    $touch = fn () => ListActivationRequests::run($this->officer)->each(fn (ActivationRequest $r) => [$r->customer->name, $r->bank->name, $r->assignedTo?->name]);

    $touch(); // warms the permission cache
    DB::enableQueryLog();
    $touch();
    $baseline = count(DB::getQueryLog());
    ActivationRequest::factory()->count(6)->for($this->bank)->underReview($this->officer)->create();
    DB::flushQueryLog();
    $touch();

    expect(count(DB::getQueryLog()))->toBe($baseline);
});

it('lets Tayser monitor every bank, and refuses merchants and collection officers', function (): void {
    ActivationRequest::factory()->for($this->bank)->create();
    ActivationRequest::factory()->create();

    expect(ListActivationRequests::run(staffMember(TayserRole::Operations))->total())->toBe(2)
        ->and(fn () => ListActivationRequests::run(staffMember(MerchantRole::Owner)))->toThrow(AuthorizationException::class)
        ->and(fn () => ListActivationRequests::run(staffMember(BankRole::CollectionOfficer, $this->bank)))->toThrow(AuthorizationException::class);
});
