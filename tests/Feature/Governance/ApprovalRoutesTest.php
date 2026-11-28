<?php

declare(strict_types=1);

use App\Enums\Governance\ApprovalStatus;
use App\Enums\Governance\CashPurchaseMode;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\TayserRole;
use App\Models\ApprovalRequest;
use App\Models\TayserOrganization;
use App\Settings\PlatformSettings;

it('runs maker-checker end to end over HTTP', function (): void {
    $operations = staffMember(TayserRole::Operations);
    $manager = staffMember(TayserRole::GeneralManager, $operations->organization);

    $this->actingAs($operations)->from(route('admin.dashboard'))
        ->post(route('admin.approvals.cash-switch.store'), ['mode' => 'all', 'reason' => 'Holiday season', 'status' => 'approved'])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHas('status', 'approval_requested');

    $request = ApprovalRequest::query()->sole();
    expect($request->status)->toBe(ApprovalStatus::Pending);

    $this->actingAs($operations)->post(route('admin.approvals.decision.store', $request), ['decision' => 'approve'])
        ->assertForbidden();

    $this->actingAs($manager)->post(route('admin.approvals.decision.store', $request), ['decision' => 'approve'])
        ->assertSessionHas('status', 'approval_approved');

    expect(app(PlatformSettings::class)->cash_purchase_mode)->toBe(CashPurchaseMode::All);
});

it('refuses self-approval over HTTP even for a general manager', function (): void {
    $manager = staffMember(TayserRole::GeneralManager);

    $this->actingAs($manager)->post(route('admin.approvals.cash-switch.store'), ['mode' => 'all', 'reason' => 'My own idea']);
    $request = ApprovalRequest::query()->sole();

    $this->actingAs($manager)->from(route('admin.dashboard'))
        ->post(route('admin.approvals.decision.store', $request), ['decision' => 'approve'])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHasErrors(['approval' => __('governance.approvals.self_approval')]);

    expect($request->refresh()->isPending())->toBeTrue();
});

it('validates proposals and decisions', function (): void {
    $finance = staffMember(TayserRole::Finance);
    $manager = staffMember(TayserRole::GeneralManager, $finance->organization);

    $this->actingAs($finance)->post(route('admin.approvals.dunning-durations.store'), ['reminder_days' => 30, 'suspend_days' => 10, 'reason' => ''])
        ->assertSessionHasErrors(['suspend_days', 'reason']);
    $this->actingAs($finance)->post(route('admin.approvals.cash-switch.store'), ['mode' => 'sometimes', 'reason' => 'Because'])
        ->assertSessionHasErrors('mode');
    $this->actingAs($finance)->post(route('admin.approvals.cash-switch.store'), ['mode' => 'all', 'reason' => 'Because'])
        ->assertForbidden();

    $this->actingAs($finance)->post(route('admin.approvals.dunning-durations.store'), ['reminder_days' => 10, 'suspend_days' => 45, 'reason' => 'More time'])
        ->assertSessionHas('status', 'approval_requested');
    $request = ApprovalRequest::query()->sole();

    $this->actingAs($manager)->post(route('admin.approvals.decision.store', $request), ['decision' => 'reject'])
        ->assertSessionHasErrors('note');
    $this->actingAs($manager)->post(route('admin.approvals.decision.store', $request), ['decision' => 'maybe'])
        ->assertSessionHasErrors('decision');
});

it('lets the requester withdraw over HTTP and nobody else', function (): void {
    $operations = staffMember(TayserRole::Operations);
    $request = ApprovalRequest::factory()->create(['requested_by_id' => $operations->id, 'organization_id' => $operations->organization_id]);

    $this->actingAs(staffMember(TayserRole::GeneralManager, $operations->organization))
        ->post(route('admin.approvals.cancellation.store', $request))->assertForbidden();
    $this->actingAs($operations)->post(route('admin.approvals.cancellation.store', $request))
        ->assertSessionHas('status', 'approval_cancelled');
});

it('hides another Tayser organization\'s requests and keeps other portals out', function (): void {
    $request = ApprovalRequest::factory()->create();
    $outsider = staffMember(TayserRole::GeneralManager, TayserOrganization::factory()->create());

    $this->actingAs($outsider)->post(route('admin.approvals.decision.store', $request), ['decision' => 'approve'])->assertNotFound();
    $this->actingAs(staffMember(BankRole::Manager))->post(route('admin.approvals.decision.store', $request), ['decision' => 'approve'])->assertForbidden();
});

it('sends guests to sign in', function (): void {
    $request = ApprovalRequest::factory()->create();

    $this->post(route('admin.approvals.decision.store', $request), ['decision' => 'approve'])->assertRedirect(route('admin.login'));
});

it('stops cash at once over HTTP with a reason', function (): void {
    $manager = staffMember(TayserRole::GeneralManager);

    $this->actingAs($manager)->post(route('admin.cash.emergency-stop.store'), ['reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($manager)->post(route('admin.cash.emergency-stop.store'), ['reason' => 'Fraud wave'])->assertSessionHas('status', 'cash_stopped');
    $this->actingAs(staffMember(TayserRole::Operations, $manager->organization))
        ->post(route('admin.cash.emergency-stop.store'), ['reason' => 'Fraud wave'])->assertForbidden();
});
