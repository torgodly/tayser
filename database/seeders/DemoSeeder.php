<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Contracts\StaffRole;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Identity\UserStatus;
use App\Enums\Organizations\BranchStatus;
use App\Enums\Organizations\MerchantStatus;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Local demo data: Tayser with one user per role, مصرف الجمهورية with one user per role, and two
 * merchants with branches and staff, plus demo customers at every activation step
 * (CustomerDemoSeeder), limit increases in every status (LimitIncreaseDemoSeeder), store applications in every state
 * (OnboardingDemoSeeder), orders in every state (OrderDemoSeeder), drivers with deliveries in every
 * state (FulfilmentDemoSeeder), two months of plans, deductions and transfers (CollectionDemoSeeder)
 * Tayser share invoices and payments (BillingDemoSeeder), and twelve months of sales for the merchant home (MerchantHistoryDemoSeeder in bulk, the last
 * 30 days through the actions in MerchantHomeDemoSeeder) plus a customer near their limit for the in-store sale. Every account signs in with DEMO_PASSWORD (.env).
 */
class DemoSeeder extends Seeder
{
    /** @var list<array{string, string, string, string, string}> */
    private array $credentials = [];

    public function run(): void
    {
        $password = config('app.demo_password');

        if (app()->isProduction() || ! is_string($password) || strlen($password) < 6) {
            throw new RuntimeException('Demo data is local-only and needs DEMO_PASSWORD (6+ characters, the staff password rule, D9) in .env.');
        }

        $this->seedTayser($password);
        $this->seedBank($password);
        $this->seedMerchants($password);
        $this->call(LedgerDemoSeeder::class);
        $this->call(CustomerDemoSeeder::class);
        $this->call(CatalogDemoSeeder::class);
        $this->call(MerchantHistoryDemoSeeder::class);
        $this->call(LimitIncreaseDemoSeeder::class);
        $this->call(OnboardingDemoSeeder::class);
        $this->call(OrderDemoSeeder::class);
        $this->call(FulfilmentDemoSeeder::class);
        $this->call(CollectionDemoSeeder::class);
        $this->call(BillingDemoSeeder::class);
        // Before the home history: its month tops up to Figma's figures around the replacement demo's delivered orders.
        $this->call(ReplacementDemoSeeder::class);
        $this->call(MerchantHomeDemoSeeder::class);

        $this->command?->info("Demo accounts (password: {$password}). The first sign-in on a browser asks for an SMS code: see storage/logs/sms.log.");
        $this->command?->table(['Portal', 'Organization', 'Role', 'Name', 'Phone'], $this->credentials);
    }

    private function seedTayser(string $password): void
    {
        $tayser = TayserOrganization::query()->firstOrCreate([], ['name' => 'تيسير']);
        $names = ['سامي الترهوني', 'نادية السويحلي', 'خالد بن حليم', 'ريم بن سعود', 'منير الككلي', 'رحاب الشريف'];

        foreach (TayserRole::cases() as $index => $role) {
            $this->staff($tayser, $role, $names[$index], '+21891100000'.($index + 1), $password);
        }
    }

    private function seedBank(string $password): void
    {
        $bank = Bank::query()->firstOrCreate(['code' => 'JMH'], ['name' => 'مصرف الجمهورية']);
        $names = ['هدى القماطي', 'سالم الورفلي', 'فاطمة الزوي', 'عمر الشريف'];

        foreach (BankRole::cases() as $index => $role) {
            $this->staff($bank, $role, $names[$index], '+21892100000'.($index + 1), $password);
        }
    }

    private function seedMerchants(string $password): void
    {
        $merchants = [
            ['الريادة للإلكترونيات', 'شركة الريادة للإلكترونيات', 2000, ['فرع قرجي', 'فرع الظهرة'], '+2189410000'],
            ['دار الأناقة', 'شركة دار الأناقة للأزياء', 1500, ['فرع بنغازي'], '+2189510000'],
        ];

        foreach ($merchants as [$tradeName, $legalName, $rate, $branchNames, $phonePrefix]) {
            $merchant = Merchant::query()->firstOrCreate(['trade_name' => $tradeName], [
                'legal_name' => $legalName, 'rate_bps' => $rate, 'status' => MerchantStatus::Active,
            ]);
            $this->staff($merchant, MerchantRole::Owner, "مالك {$tradeName}", "{$phonePrefix}01", $password);

            foreach ($branchNames as $index => $branchName) {
                $branch = $merchant->branches()->firstOrCreate(['name' => $branchName], ['status' => BranchStatus::Active]);
                $this->staff($merchant, MerchantRole::BranchManager, "مدير {$branchName}", $phonePrefix.(2 + $index * 2).'0', $password, $branch);
                $this->staff($merchant, MerchantRole::Seller, "بائع {$branchName}", $phonePrefix.(3 + $index * 2).'0', $password, $branch);
            }
        }
    }

    private function staff(Merchant|Bank|TayserOrganization $organization, StaffRole $role, string $name, string $phone, string $password, ?Branch $branch = null): void
    {
        $user = User::query()->where('phone', $phone)->first() ?? new User(['phone' => $phone]);
        $user->fill(['name' => $name, 'locale' => 'ar'])->forceFill(['password' => $password, 'status' => UserStatus::Active]);
        $user->organization()->associate($organization);
        $user->branch()->associate($branch)->save();
        $user->assignStaffRole($role);

        $this->credentials[] = [$role->portal()->value, $organization->displayName(), $role->roleName(), $name, $phone];
    }
}
