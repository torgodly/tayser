<?php

declare(strict_types=1);

use App\Actions\Replacements\AcceptReplacementForInspection;
use App\Actions\Replacements\DisputeReplacementRejection;
use App\Actions\Replacements\RevealReplacementCode;
use App\Enums\Identity\MerchantRole;
use App\Enums\Replacements\InspectionMethod;
use App\Enums\Replacements\ReplacementRejectionReason;
use App\Models\Branch;
use App\Models\BranchStock;
use App\States\Replacements\ReplacementStatus\AcceptedForInspection;
use App\States\Replacements\ReplacementStatus\Inspecting;
use App\States\Replacements\ReplacementStatus\NoReplacement;
use App\States\Replacements\ReplacementStatus\Rejected;
use App\States\Replacements\ReplacementStatus\Replaced;
use App\States\Replacements\ReplacementStatus\ReplacementReady;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Orders;
use Tests\Support\Replacements;

beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->branch = Orders::branch();
    $this->phone = Orders::phone($this->branch);
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->customer = Orders::customer();
    $this->request = Replacements::request($this->owner, $this->customer, $this->branch, $this->phone);
    $this->owner->forceFill(['locale' => 'ar'])->save();
    $this->manager->forceFill(['locale' => 'ar'])->save();
    $this->panel = route('merchant.exchanges', ['request' => $this->request->public_id]);
});

it('accepts for inspection with the chosen method and flashes the result; refuses an unknown method in Arabic', function (): void {
    $this->actingAs($this->manager)->from($this->panel)
        ->post(route('merchant.exchanges.acceptance.store', $this->request), ['method' => 'teleport'])
        ->assertSessionHasErrors(['method' => 'حقل طريقة الوصول للفحص المختار غير صالح.']);

    $this->from($this->panel)->post(route('merchant.exchanges.acceptance.store', $this->request), ['method' => 'customer_brings'])
        ->assertRedirect($this->panel)->assertInertiaFlash('replacement_result.kind', 'accepted');

    expect($this->request->refresh()->status)->toBeInstanceOf(AcceptedForInspection::class);
    $this->from($this->panel)->post(route('merchant.exchanges.acceptance.store', $this->request), ['method' => 'customer_brings'])
        ->assertSessionHasErrors('request');
});

it('records the arrival, confirms from the branch stock and hands over with the code', function (): void {
    AcceptReplacementForInspection::run($this->manager, $this->request, InspectionMethod::CustomerBrings);

    $this->actingAs($this->manager)->post(route('merchant.exchanges.arrival.store', $this->request))->assertRedirect();
    expect($this->request->refresh()->status)->toBeInstanceOf(Inspecting::class);

    $this->post(route('merchant.exchanges.replacement.store', $this->request))->assertInertiaFlash('replacement_result.kind', 'ready');
    expect($this->request->refresh()->status)->toBeInstanceOf(ReplacementReady::class);

    $this->post(route('merchant.exchanges.handover.store', $this->request), ['code' => '99999'])->assertSessionHasErrors('code');
    $this->post(route('merchant.exchanges.handover.store', $this->request), ['code' => RevealReplacementCode::run($this->customer, $this->request->refresh())])
        ->assertInertiaFlash('replacement_result.kind', 'replaced');
    expect($this->request->refresh()->status)->toBeInstanceOf(Replaced::class);
});

it('confirms from another branch by its public id, refuses an empty branch, and orders from the supplier', function (): void {
    AcceptReplacementForInspection::run($this->manager, $this->request, InspectionMethod::CustomerBrings);
    $dahra = Branch::factory()->for($this->branch->merchant)->create(['name' => 'فرع الظهرة']);
    BranchStock::factory()->for($this->phone, 'variant')->for($dahra)->create(['quantity' => 0]);

    $this->actingAs($this->owner)->post(route('merchant.exchanges.replacement.store', $this->request), ['branch' => $dahra->public_id])
        ->assertSessionHasErrors(['branch' => 'لا يتوفر بديل في فرع الظهرة.']);
    $this->post(route('merchant.exchanges.replacement.store', $this->request), ['branch' => 'not-a-branch'])->assertSessionHasErrors('branch');

    $this->post(route('merchant.exchanges.supplier-order.store', $this->request))->assertInertiaFlash('replacement_result.kind', 'supplier');
    expect($this->request->refresh()->status)->toBeInstanceOf(NoReplacement::class);
});

it('rejects with a reason and inspection photos, and attaches evidence to a dispute', function (): void {
    $this->actingAs($this->manager)->post(route('merchant.exchanges.rejection.store', $this->request), ['reason' => 'other', 'note' => 'لا'])
        ->assertSessionHasErrors('note');
    $this->post(route('merchant.exchanges.rejection.store', $this->request), ['reason' => 'no_defect_found', 'photos' => Replacements::photos(2)])
        ->assertInertiaFlash('replacement_result.kind', 'rejected');
    expect($this->request->refresh()->status)->toBeInstanceOf(Rejected::class);

    $this->post(route('merchant.exchanges.evidence.store', $this->request), ['photos' => Replacements::photos(1)])->assertSessionHasErrors('request');
    DisputeReplacementRejection::run($this->customer, $this->request);
    $this->post(route('merchant.exchanges.evidence.store', $this->request), ['photos' => Replacements::photos(1)])
        ->assertInertiaFlash('replacement_result.kind', 'evidence');
});

it('refers an out-of-window request to the agent warranty', function (): void {
    $late = Replacements::request($this->owner, $this->customer, $this->branch, Orders::headphones($this->branch), daysAgo: 12);

    $this->actingAs($this->manager)->post(route('merchant.exchanges.rejection.store', $late), ['reason' => 'agent_warranty'])
        ->assertInertiaFlash('replacement_result.kind', 'warranty');
    expect($late->refresh()->rejection_reason)->toBe(ReplacementRejectionReason::AgentWarranty);
});
