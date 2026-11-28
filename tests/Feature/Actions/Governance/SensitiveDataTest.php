<?php

declare(strict_types=1);

use App\Actions\Governance\LoadActiveReveals;
use App\Actions\Governance\RevealSensitiveField;
use App\Enums\Governance\AuditEvent;
use App\Enums\Governance\SensitiveField;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Governance\RevealReasonTooShort;
use App\Models\AuditEntry;
use App\Models\User;
use App\Support\Governance\SensitiveMask;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakeSensitiveSubject;

beforeEach(fn () => FakeSensitiveSubject::prepare());

function sensitiveSubjectFor(User $viewer): FakeSensitiveSubject
{
    return FakeSensitiveSubject::query()->create(['visible_to_organization_id' => $viewer->organization_id, 'national_id' => '119900123456']);
}

it('masks the national ID to its last 4 digits and hides the salary', function (): void {
    expect(SensitiveMask::mask(SensitiveField::NationalId, '119900123456'))->toBe('•••••••• 3456')
        ->and(SensitiveMask::mask(SensitiveField::Salary, Lyd::of('2400')))->toBe('•••••• د.ل')
        ->and(SensitiveMask::reveal(SensitiveField::Salary, Lyd::of('2400')))->toBe('2,400.00 د.ل');
});

it('reveals one field of one record to one user for 5 minutes, with a reason, audited', function (): void {
    $this->freezeSecond();
    $officer = staffMember(BankRole::ActivationOfficer);
    $colleague = staffMember(BankRole::CollectionOfficer, $officer->organization);
    $subject = sensitiveSubjectFor($officer);
    $other = sensitiveSubjectFor($officer);

    $reveal = RevealSensitiveField::run($officer, $subject, SensitiveField::NationalId, '  Customer called about a deduction  ');

    $shown = fn (User $viewer, FakeSensitiveSubject $record, SensitiveField $field = SensitiveField::NationalId) => LoadActiveReveals::run($viewer, [$subject, $other])
        ->present($record, $field, $record->national_id);
    expect($reveal->expires_at->equalTo(now()->addMinutes(5)))->toBeTrue()
        ->and($reveal->reason)->toBe('Customer called about a deduction')
        ->and($shown($officer, $subject)->display)->toBe('119900123456')
        ->and($shown($officer, $subject)->isRevealed())->toBeTrue()
        ->and($shown($officer, $subject, SensitiveField::Salary)->isRevealed())->toBeFalse()
        ->and($shown($officer, $other)->isRevealed())->toBeFalse()
        ->and($shown($colleague, $subject)->display)->toBe('•••••••• 3456');

    $entry = AuditEntry::query()->where('event', AuditEvent::SensitiveFieldRevealed->value)->sole();
    expect($entry->properties['reason'])->toBe('Customer called about a deduction')
        ->and($entry->properties['after']['field'])->toBe('national_id');

    $this->travel(301)->seconds();
    expect($shown($officer, $subject)->toArray())->toBe(['display' => '•••••••• 3456', 'revealed' => false, 'revealed_until' => null]);
});

it('loads a whole page of reveals in one query (M11)', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);
    $subjects = collect(range(1, 20))->map(fn (): FakeSensitiveSubject => sensitiveSubjectFor($officer));
    $subjects->take(5)->each(fn ($subject) => RevealSensitiveField::run($officer, $subject, SensitiveField::NationalId, 'Batch review of files'));

    DB::enableQueryLog();
    $reveals = LoadActiveReveals::run($officer, $subjects);
    $revealed = $subjects->filter(fn ($subject): bool => $reveals->present($subject, SensitiveField::NationalId, $subject->national_id)->isRevealed());

    expect(DB::getQueryLog())->toHaveCount(1)
        ->and($revealed)->toHaveCount(5)
        ->and(LoadActiveReveals::run($officer, [])->present($subjects->first(), SensitiveField::Salary, '1')->isRevealed())->toBeFalse();
});

it('needs a reason of at least 10 characters (M11)', function (string $reason): void {
    $officer = staffMember(BankRole::ActivationOfficer);

    expect(fn () => RevealSensitiveField::run($officer, sensitiveSubjectFor($officer), SensitiveField::Salary, $reason))
        ->toThrow(RevealReasonTooShort::class);
})->with(['', '          ', 'too short']);

it('asks the subject who may reveal, on top of the portal permission (M11)', function (): void {
    $officer = staffMember(BankRole::ActivationOfficer);
    $otherBank = staffMember(BankRole::ActivationOfficer);
    $subject = sensitiveSubjectFor($officer);

    expect(fn () => RevealSensitiveField::run($otherBank, $subject, SensitiveField::Salary, 'Not our customer at all'))
        ->toThrow(AuthorizationException::class);
});

it('lets Tayser roles with the permission reveal, and never merchants', function (): void {
    $risk = staffMember(TayserRole::RiskCompliance);
    $content = staffMember(TayserRole::Content, $risk->organization);
    $owner = staffMember(MerchantRole::Owner);

    expect(RevealSensitiveField::run($risk, sensitiveSubjectFor($risk), SensitiveField::Salary, 'Fraud review of the file')->field)->toBe(SensitiveField::Salary)
        ->and(fn () => RevealSensitiveField::run($content, sensitiveSubjectFor($content), SensitiveField::Salary, 'Just curious about it'))->toThrow(AuthorizationException::class)
        ->and(fn () => RevealSensitiveField::run($owner, sensitiveSubjectFor($owner), SensitiveField::Salary, 'Just curious about it'))->toThrow(AuthorizationException::class);
});
