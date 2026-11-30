<?php

declare(strict_types=1);

use App\Enums\Catalog\ProductImportStatus;
use App\Enums\Identity\MerchantRole;
use App\Models\ProductImport;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Catalog;

beforeEach(function (): void {
    $this->branch = Catalog::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
    $this->seller = staffMember(MerchantRole::Seller, branch: $this->branch);
    $this->partial = fn (string $at): ProductImport => ProductImport::factory()->create([
        'branch_id' => $this->branch->id,
        'uploaded_by_id' => $this->owner->id,
        'status' => ProductImportStatus::Partial,
        'error_rows' => 3,
        'created_at' => $at,
        'finished_at' => $at,
    ]);
});

it('hides the «آخر استيراد» notice for the user who closed it, on any device, until a later import needs fixing', function (): void {
    Carbon::setTestNow('2026-11-30 09:00');
    $first = ($this->partial)('2026-11-30 08:00');

    $this->actingAs($this->owner)->get(route('merchant.products'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('last_import.public_id', $first->public_id));

    $this->post(route('merchant.products.imports.notice.dismiss'))->assertRedirect();
    expect($this->owner->refresh()->import_notice_dismissed_at?->toDateTimeString())->toBe('2026-11-30 09:00:00');

    $this->get(route('merchant.products'))->assertInertia(fn (Assert $page): Assert => $page->where('last_import', null));
    $this->actingAs($this->manager)->get(route('merchant.products'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('last_import.public_id', $first->public_id));

    $second = ($this->partial)('2026-11-30 09:05');

    $this->actingAs($this->owner)->get(route('merchant.products'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('last_import.public_id', $second->public_id));
});

it('lets only staff who import close the notice', function (): void {
    $this->actingAs($this->seller)->post(route('merchant.products.imports.notice.dismiss'))->assertForbidden();

    expect($this->seller->refresh()->import_notice_dismissed_at)->toBeNull();
});
