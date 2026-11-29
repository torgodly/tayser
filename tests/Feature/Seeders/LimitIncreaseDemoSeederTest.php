<?php

declare(strict_types=1);

use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\LimitIncreaseStatus;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => config(['app.demo_password' => 'demo-password-2026']));

it('seeds a limit-increase request in every status, idempotently, with the design\'s 58% example', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $statuses = LimitIncreaseRequest::query()->pluck('status')->map->getValue()->sort()->values()->all();
    $example = LimitIncreaseRequest::query()->where('status', 'awaiting_bank_manager')->sole();

    expect($statuses)->toBe(LimitIncreaseStatus::getStateMapping()->keys()->sort()->values()->all())
        ->and($example->customer->name)->toBe('سالم الورفلي')
        ->and($example->requested_amount)->toBe(750_000)
        ->and($example->approvalRequests()->pending()->count())->toBe(1)
        ->and(LimitIncreaseRequest::query()->where('status', 'partially_approved')->sole()->approved_ratio_bps)->toBe(5000);
});
