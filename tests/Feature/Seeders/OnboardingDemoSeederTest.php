<?php

declare(strict_types=1);

use App\Contracts\Transfers\MerchantTransfersPaused;
use App\Enums\Organizations\MerchantStatus;
use App\Models\AccountChangeRequest;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use App\States\Transfers\BankConfirming;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => config(['app.demo_password' => 'demo-password-2026']));

it('seeds applications in every state, confirmed accounts and an account change at the bank, idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->sole();
    $anaqa = Merchant::query()->where('trade_name', 'دار الأناقة')->sole();
    $pause = app(MerchantTransfersPaused::class);

    expect(MerchantApplication::query()->pluck('status')->map->getValue()->sort()->values()->all())
        ->toBe(['activated', 'approved', 'draft', 'missing_info', 'rejected', 'submitted'])
        ->and(Merchant::query()->where('trade_name', 'صيدلية الشفاء')->sole()->status)->toBe(MerchantStatus::PendingActivation)
        ->and($riyada->activeTransferAccount->maskedIban())->toBe('••• 5678')
        ->and($pause->isPausedFor($riyada))->toBeFalse()
        ->and(AccountChangeRequest::query()->where('status', BankConfirming::$name)->sole()->merchant->is($anaqa))->toBeTrue()
        ->and($pause->isPausedFor($anaqa))->toBeTrue();
});
