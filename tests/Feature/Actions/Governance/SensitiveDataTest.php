<?php

declare(strict_types=1);

use App\Actions\Governance\PresentSensitiveValue;
use App\Actions\Governance\RevealSensitiveField;
use App\Enums\Governance\AuditEvent;
use App\Enums\Governance\SensitiveField;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Models\AuditEntry;
use App\Models\User;
use App\Support\Governance\SensitiveMask;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;

it('masks the national ID to its last 4 digits and hides the salary', function (): void {
    expect(SensitiveMask::mask(SensitiveField::NationalId, '119900123456'))->toBe('•••••••• 3456')
        ->and(SensitiveMask::mask(SensitiveField::Salary, Lyd::of('2400')))->toBe('•••••• د.ل')
        ->and(SensitiveMask::reveal(SensitiveField::Salary, Lyd::of('2400')))->toBe('2,400.00 د.ل');
});

it('reveals one field of one record to one user for 5 minutes, with a reason, audited', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);
    $colleague = staffMember(BankRole::CollectionOfficer, $officer->organization);
    $subject = User::factory()->create();

    $reveal = RevealSensitiveField::run($officer, $subject, SensitiveField::NationalId, 'Customer called about a deduction');

    $shown = fn (User $viewer, SensitiveField $field = SensitiveField::NationalId) => PresentSensitiveValue::run($viewer, $subject, $field, '119900123456');
    expect($reveal->expires_at->diffInSeconds(now(), true))->toEqualWithDelta(300, 1)
        ->and($shown($officer)->display)->toBe('119900123456')
        ->and($shown($officer)->isRevealed())->toBeTrue()
        ->and($shown($officer, SensitiveField::Salary)->isRevealed())->toBeFalse()
        ->and($shown($colleague)->display)->toBe('•••••••• 3456')
        ->and(PresentSensitiveValue::run($officer, User::factory()->create(), SensitiveField::NationalId, '119900123456')->isRevealed())->toBeFalse();

    $entry = AuditEntry::query()->where('event', AuditEvent::SensitiveFieldRevealed->value)->sole();
    expect($entry->properties['reason'])->toBe('Customer called about a deduction')
        ->and($entry->properties['after']['field'])->toBe('national_id');

    $this->travel(301)->seconds();
    expect($shown($officer)->toArray())->toBe(['display' => '•••••••• 3456', 'revealed' => false, 'revealed_until' => null]);
});

it('lets Tayser roles with the permission reveal, and never merchants', function (): void {
    $subject = User::factory()->create();

    expect(RevealSensitiveField::run(staffMember(TayserRole::RiskCompliance), $subject, SensitiveField::Salary, 'Fraud review')->field)->toBe(SensitiveField::Salary)
        ->and(fn () => RevealSensitiveField::run(staffMember(TayserRole::Content), $subject, SensitiveField::Salary, 'Curious'))->toThrow(AuthorizationException::class)
        ->and(fn () => RevealSensitiveField::run(staffMember(MerchantRole::Owner), $subject, SensitiveField::Salary, 'Curious'))->toThrow(AuthorizationException::class);
});
