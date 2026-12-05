<?php

declare(strict_types=1);

use App\Actions\Replacements\AcceptReplacementForInspection;
use App\Actions\Replacements\RejectReplacement;
use App\Enums\Identity\MerchantRole;
use App\Enums\Replacements\InspectionMethod;
use App\Enums\Replacements\ReplacementRejectionReason;
use App\Exports\Replacements\MerchantReplacementsExport;
use App\Models\Branch;
use App\Models\ReplacementRequest;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\Orders;
use Tests\Support\Replacements;

beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->branch = Orders::branch();
    $this->merchant = $this->branch->merchant;
    $this->phone = Orders::phone($this->branch);
    $this->owner = staffMember(MerchantRole::Owner, $this->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->customer = Orders::customer();
    $this->request = Replacements::request($this->owner, $this->customer, $this->branch, $this->phone);
});

it('opens on the new requests with explicit fields, the deferred KPI counts and no panel', function (): void {
    $inspecting = AcceptReplacementForInspection::run($this->manager, Replacements::request($this->owner, $this->customer, $this->branch, Orders::headphones($this->branch)), InspectionMethod::CustomerBrings);

    $this->actingAs($this->manager)->get(route('merchant.exchanges'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/exchanges')
            ->where('filters.status', 'new')
            ->where('branch.name', 'فرع قرجي')
            ->where('requests.meta.total', 1)
            ->has('requests.data.0', fn (Assert $row): Assert => $row
                ->where('public_id', $this->request->public_id)
                ->where('reference', $this->request->reference)
                ->where('status', 'new')
                ->where('defect_summary', 'أزرار لوحة المفاتيح')
                ->where('order.total_amount', 4_500_000)
                ->where('customer.phone', fn (string $phone): bool => str_contains($phone, '•••'))
                ->missing('id')->missing('customer_id')->missing('handover_code')->missing('customer.national_id')
                ->etc())
            ->where('request', null)
            ->missing('counts')
            ->loadDeferredProps(fn (Assert $reload): Assert => $reload
                ->where('counts.new', 1)->where('counts.inspecting', 1)->where('counts.replaced', 0)->where('counts.rejected', 0)));

    $this->get(route('merchant.exchanges', ['status' => 'inspecting']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('requests.data.0.public_id', $inspecting->public_id));
});

it('filters by tab, search, pickup or delivery and period, and pages on the server', function (): void {
    RejectReplacement::run($this->manager, Replacements::request($this->owner, $this->customer, $this->branch, Orders::headphones($this->branch)), ReplacementRejectionReason::NoDefectFound);

    $this->actingAs($this->owner)->get(route('merchant.exchanges', ['status' => 'rejected']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.recent', 'month')->where('requests.meta.total', 1));
    $this->get(route('merchant.exchanges', ['search' => (string) $this->request->reference]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.status', null)->where('requests.meta.total', 1));
    $this->get(route('merchant.exchanges', ['search' => 'سالم', 'status' => 'all']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('requests.meta.total', 2));
    $this->get(route('merchant.exchanges', ['status' => 'all', 'fulfilment' => 'delivery']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.fulfilment', 'delivery')->where('requests.meta.total', 0));
    $this->get(route('merchant.exchanges', ['status' => 'all', 'from' => now()->addDay()->toDateString()]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('requests.meta.total', 0));
    $this->get(route('merchant.exchanges', ['status' => 'all', 'branch' => $this->branch->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('filters.branch', $this->branch->public_id)->where('requests.meta.total', 2));

    ReplacementRequest::factory()->count(10)->create(['branch_id' => $this->branch->id, 'merchant_id' => $this->merchant->id]);
    $this->get(route('merchant.exchanges', ['page' => 2]))
        ->assertInertia(fn (Assert $page): Assert => $page->where('requests.meta.current_page', 2)->where('requests.meta.last_page', 2)->has('requests.data', 1));
});

it('opens the side panel with the defect, photos, the window, the plan and the stock of each branch', function (): void {
    $this->actingAs($this->manager)->get(route('merchant.exchanges', ['request' => $this->request->public_id]))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('request.public_id', $this->request->public_id)
            ->where('request.defect_description', 'بعض الأزرار لا تستجيب.')
            ->where('request.window_days', 7)
            ->where('request.plan.months', 12)
            ->where('request.plan.monthly_amount', 375_000)
            ->has('request.photos.customer', 2)
            ->where('request.stock.0.own', true)
            ->where('request.stock.0.available', 4)
            ->missing('request.handover_code')
            ->missing('request.handover_code_hash'));

    $photo = $this->request->getFirstMedia(ReplacementRequest::CUSTOMER_PHOTOS);
    $this->get(route('merchant.exchanges.photos.show', [$this->request, (string) $photo?->uuid]))->assertOk();
});

it('lets owners and branch managers in: sellers 403, another store 404, another branch 404', function (): void {
    $this->actingAs(staffMember(MerchantRole::Seller, branch: $this->branch))->get(route('merchant.exchanges'))->assertForbidden();
    $this->post(route('merchant.exchanges.acceptance.store', $this->request), ['method' => 'customer_brings'])->assertForbidden();

    $stranger = staffMember(MerchantRole::Owner, Orders::branch()->merchant);
    $this->actingAs($stranger)->get(route('merchant.exchanges', ['request' => $this->request->public_id]))->assertNotFound();
    $this->post(route('merchant.exchanges.acceptance.store', $this->request), ['method' => 'customer_brings'])->assertNotFound();
    $photo = $this->request->getFirstMedia(ReplacementRequest::CUSTOMER_PHOTOS);
    $this->get(route('merchant.exchanges.photos.show', [$this->request, (string) $photo?->uuid]))->assertNotFound();

    $elsewhere = staffMember(MerchantRole::BranchManager, branch: Branch::factory()->for($this->merchant)->create());
    $this->actingAs($elsewhere)->get(route('merchant.exchanges', ['status' => 'all']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('requests.meta.total', 0));
    $this->get(route('merchant.exchanges', ['request' => $this->request->public_id]))->assertNotFound();
    $this->post(route('merchant.exchanges.arrival.store', $this->request))->assertNotFound();
});

it('exports the filtered requests as an Excel sheet with masked customers', function (): void {
    Excel::fake();

    $this->actingAs($this->manager)->get(route('merchant.exchanges.export', ['status' => 'all']))->assertOk();

    Excel::assertDownloaded('tayser-replacements-'.now()->setTimezone('Africa/Tripoli')->format('Y-m-d').'.xlsx', function (MerchantReplacementsExport $export): bool {
        $rows = iterator_to_array($export->generator(), false);

        return count($rows) === 1 && $rows[0][0] === $this->request->reference && str_contains((string) $rows[0][5], '•••');
    });

    $this->actingAs(staffMember(MerchantRole::Seller, branch: $this->branch))->get(route('merchant.exchanges.export'))->assertForbidden();
});
