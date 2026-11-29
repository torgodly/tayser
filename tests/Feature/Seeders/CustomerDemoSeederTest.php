<?php

declare(strict_types=1);

use App\Enums\Activation\MatchOutcome;
use App\Models\ActivationRequest;
use App\Models\Customer;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => config(['app.demo_password' => 'demo-password-2026']));

it('seeds demo customers at every activation step with the design\'s amounts, idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    // The activation demo's own customers; other demo seeders (and the MW-3 orders customers, all matched) use other numbers.
    $activationDemo = fn () => Customer::query()->where('phone', 'like', '+21892555010%');
    $limits = $activationDemo()->whereNotNull('available_amount')->orderBy('id')->pluck('available_amount')->all();

    expect($activationDemo()->count())->toBe(8)
        ->and($limits)->toBe([823_000, 957_000, 907_500])
        ->and(ActivationRequest::query()->pluck('match_outcome')->map->value->sort()->values()->all())
        ->toBe(collect([MatchOutcome::Matched, MatchOutcome::Matched, MatchOutcome::Matched, MatchOutcome::SalaryMismatch, MatchOutcome::NameMismatch, MatchOutcome::NotBankCustomer, MatchOutcome::Matched, ...array_fill(0, 7, MatchOutcome::Matched)])->map->value->sort()->values()->all());
});
