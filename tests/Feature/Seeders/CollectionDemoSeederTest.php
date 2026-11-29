<?php

declare(strict_types=1);

use App\Models\Installment;
use App\Models\InstallmentPlan;
use App\Models\Merchant;
use App\Models\MerchantTransfer;
use App\Models\ShareAccrual;
use App\States\Plans\InstallmentStatus\MovedToEnd;
use App\States\Plans\InstallmentStatus\Retrying;
use App\States\Transfers\MerchantTransferStatus\Received;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    config(['app.demo_password' => 'demo-password-2026']);
    Notification::fake();
});

it('seeds الريادة\'s plans, a paid October of 46,800.00 and a November with failures, idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->sole();
    $transfer = MerchantTransfer::query()->sole();
    $november = Installment::query()->ofMerchant($riyada)->whereDate('due_month', '2026-11-01');

    expect(InstallmentPlan::query()->whereBelongsTo($riyada)->count())->toBe(45)
        ->and($transfer->status)->toBeInstanceOf(Received::class)
        ->and($transfer->amount)->toBe(46_800_000)
        ->and($transfer->bank_reference)->toBe('JMH-ST-20931')
        ->and((int) ShareAccrual::query()->sum('share_amount'))->toBe(7_799_985)
        ->and((clone $november)->whereState('status', MovedToEnd::class)->count())->toBe(1)
        ->and((clone $november)->whereState('status', Retrying::class)->count())->toBe(0)
        ->and((clone $november)->where('deduction_method', 'branch')->count())->toBe(1)
        ->and((int) (clone $november)->whereIn('status', ['deducted', 'transferred'])->sum('amount'))->toBe(45_760_000);
});
