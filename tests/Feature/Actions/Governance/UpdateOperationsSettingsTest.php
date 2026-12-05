<?php

declare(strict_types=1);

use App\Actions\Governance\UpdateOperationsSettings;
use App\Data\Governance\OperationsSettingsChange;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Governance\ProposalChangesNothing;
use App\Models\AuditEntry;
use App\Settings\OperationsSettings;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * UpdateOperationsSettings (ADR 0006 «Operations settings»): the general manager applies a change at
 * once; it is audited with the reason and the values before and after. Nobody else may change them.
 */
function operationsChange(bool $prepare = true, int $length = 6, bool $respond = false, bool $prices = false): OperationsSettingsChange
{
    return new OperationsSettingsChange($prepare, $length, $respond, $prices);
}

/**
 * @return array<string, mixed>
 */
function operationsPayload(array $overrides = []): array
{
    return [
        'prepare_before_customer_confirms' => true,
        'pickup_code_length' => 6,
        'sellers_respond_to_orders' => false,
        'sellers_see_product_prices' => false,
        'reason' => 'Owner decision on seller permissions',
        ...$overrides,
    ];
}

it('starts from the owner\'s defaults', function (): void {
    expect(OperationsSettingsChange::current(app(OperationsSettings::class))->toArray())->toBe([
        'prepare_before_customer_confirms' => false,
        'pickup_code_length' => 4,
        'sellers_respond_to_orders' => true,
        'sellers_see_product_prices' => true,
    ]);
});

it('applies the general manager\'s change at once and audits it with before and after', function (): void {
    $manager = staffMember(TayserRole::GeneralManager);

    UpdateOperationsSettings::run($manager, operationsChange(), 'Owner decision on seller permissions');

    $settings = app(OperationsSettings::class);
    $settings->refresh();
    $entry = AuditEntry::query()->where('event', AuditEvent::OperationsSettingsChanged->value)->sole();

    expect($settings->prepare_before_customer_confirms)->toBeTrue()
        ->and($settings->pickup_code_length)->toBe(6)
        ->and($settings->sellers_respond_to_orders)->toBeFalse()
        ->and($settings->sellers_see_product_prices)->toBeFalse()
        ->and($entry->causer?->is($manager))->toBeTrue()
        ->and($entry->organization_id)->toBe($manager->organization_id)
        ->and($entry->properties['reason'])->toBe('Owner decision on seller permissions')
        ->and($entry->properties['before'])->toBe(['prepare_before_customer_confirms' => false, 'pickup_code_length' => 4, 'sellers_respond_to_orders' => true, 'sellers_see_product_prices' => true])
        ->and($entry->properties['after'])->toBe(['prepare_before_customer_confirms' => true, 'pickup_code_length' => 6, 'sellers_respond_to_orders' => false, 'sellers_see_product_prices' => false]);
});

it('refuses a change that keeps every value, and audits nothing', function (): void {
    expect(fn () => UpdateOperationsSettings::run(staffMember(TayserRole::GeneralManager), operationsChange(false, 4, true, true), 'Nothing new here'))
        ->toThrow(ProposalChangesNothing::class)
        ->and(AuditEntry::query()->where('event', AuditEvent::OperationsSettingsChanged->value)->exists())->toBeFalse();
});

it('lets only the Tayser general manager change them', function (mixed $role): void {
    expect(fn () => UpdateOperationsSettings::run(staffMember($role), operationsChange(), 'Trying to change'))->toThrow(AuthorizationException::class)
        ->and(app(OperationsSettings::class)->sellers_respond_to_orders)->toBeTrue();
})->with([
    'operations' => [TayserRole::Operations],
    'finance' => [TayserRole::Finance],
    'merchant owner' => [MerchantRole::Owner],
    'bank manager' => [BankRole::Manager],
]);

it('saves the change through the admin route', function (): void {
    $this->actingAs(staffMember(TayserRole::GeneralManager))
        ->put(route('admin.settings.operations.update'), operationsPayload())
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'operations_settings_updated');

    expect(app(OperationsSettings::class)->refresh()->pickup_code_length)->toBe(6);
});

it('forbids the route to other Tayser roles, merchant staff and bank staff', function (mixed $role): void {
    $this->actingAs(staffMember($role))
        ->put(route('admin.settings.operations.update'), operationsPayload())
        ->assertForbidden();

    expect(AuditEntry::query()->where('event', AuditEvent::OperationsSettingsChanged->value)->exists())->toBeFalse();
})->with([
    'operations' => [TayserRole::Operations],
    'merchant owner' => [MerchantRole::Owner],
    'bank manager' => [BankRole::Manager],
]);

it('validates the pickup code length between 4 and 8 and requires a reason', function (array $overrides, string $field): void {
    $this->actingAs(staffMember(TayserRole::GeneralManager))
        ->put(route('admin.settings.operations.update'), operationsPayload($overrides))
        ->assertSessionHasErrors($field);

    expect(app(OperationsSettings::class)->refresh()->pickup_code_length)->toBe(4);
})->with([
    'too short' => [['pickup_code_length' => 3], 'pickup_code_length'],
    'too long' => [['pickup_code_length' => 9], 'pickup_code_length'],
    'not a flag' => [['sellers_see_product_prices' => 'maybe'], 'sellers_see_product_prices'],
    'no reason' => [['reason' => ''], 'reason'],
]);

it('rejects a pickup code length outside 4 to 8 in the change itself', function (int $length): void {
    expect(fn () => operationsChange(length: $length))->toThrow(InvalidArgumentException::class);
})->with([3, 9]);
