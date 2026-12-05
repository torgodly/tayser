<?php

declare(strict_types=1);

use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\Portal;
use App\Enums\Identity\TayserRole;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(fn () => config(['app.demo_password' => 'demo-password-2026']));

it('seeds Tayser, مصرف الجمهورية and two merchants with a user per role', function (): void {
    $this->seed(DatabaseSeeder::class);

    $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->sole();
    $staffRoles = fn (string $type): array => User::query()->where('organization_type', $type)->with('roles')->get()
        ->map(fn (User $user): ?string => $user->staffRole()?->roleName())->filter()->unique()->sort()->values()->all(); // invited users get their role on acceptance

    expect(TayserOrganization::query()->count())->toBe(1)
        ->and(Bank::query()->where('name', 'مصرف الجمهورية')->exists())->toBeTrue()
        ->and(Merchant::query()->count())->toBe(3) // the two demo stores and صيدلية الشفاء, approved in OnboardingDemoSeeder
        ->and($riyada->rate_bps)->toBe(2000)
        ->and(Branch::query()->count())->toBe(4) // plus the approved store's branch, still being set up
        ->and($staffRoles('tayser'))->toBe(collect(TayserRole::cases())->map->roleName()->sort()->values()->all())
        ->and($staffRoles('bank'))->toBe(collect(BankRole::cases())->map->roleName()->sort()->values()->all())
        ->and($staffRoles('merchant'))->toBe(collect(MerchantRole::cases())->map->roleName()->sort()->values()->all())
        ->and(Hash::check('demo-password-2026', (string) User::query()->firstOrFail()->password))->toBeTrue();
});

it('names the demo staff as Figma personas, with realistic names for the other roles (MW4 QA 3)', function (): void {
    $this->seed(DatabaseSeeder::class);
    $name = fn (string $phone): ?string => User::query()->where('phone', $phone)->value('name');

    expect($name('+218941000020'))->toBe('هدى القماطي')
        ->and(User::query()->where('phone', '+218941000020')->sole()->staffRole())->toBe(MerchantRole::BranchManager)
        ->and($name('+218941000030'))->toBe('نبيل الككلي')
        ->and($name('+218941000001'))->toBe('مصطفى الدرسي')
        ->and($name('+218921000001'))->toBe('فاطمة الزوي')
        ->and($name('+218921000002'))->toBe('محمد الحاسي')
        ->and(User::query()->where('name', 'like', 'مدير %')->orWhere('name', 'like', 'بائع %')->orWhere('name', 'like', 'مالك %')->exists())->toBeFalse();
});

it('is idempotent', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(6 + 4 + 2 * 1 + 3 * 2 + 1) // + the approved store's invited owner
        ->and(User::query()->where('organization_type', Portal::Admin->organizationType()->value)->count())->toBe(6);
});

it('refuses to seed demo accounts without a strong demo password', function (): void {
    config(['app.demo_password' => 'short']);

    $this->seed(DemoSeeder::class);
})->throws(RuntimeException::class);
