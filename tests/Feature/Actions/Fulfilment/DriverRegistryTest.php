<?php

declare(strict_types=1);

use App\Actions\Fulfilment\AddDriver;
use App\Actions\Fulfilment\ReactivateDriver;
use App\Actions\Fulfilment\SuspendDriver;
use App\Actions\Fulfilment\UpdateDriver;
use App\Data\Fulfilment\DriverDetails;
use App\Enums\Fulfilment\DriverStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\AuditEntry;
use App\Models\Branch;
use App\Models\Driver;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\Orders;

beforeEach(function (): void {
    $this->branch = Orders::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $this->manager = staffMember(MerchantRole::BranchManager, branch: $this->branch);
});

it('adds a driver with name, phone, branch and vehicle; no account is created (MW-4.4)', function (): void {
    $driver = AddDriver::run($this->manager, new DriverDetails(' فرج الككلي ', '091-234-5678', $this->branch, 'هيونداي أكسنت'));

    expect($driver->name)->toBe('فرج الككلي')
        ->and($driver->phone->formatE164())->toBe('+218912345678')
        ->and($driver->status)->toBe(DriverStatus::Active)
        ->and($driver->merchant_id)->toBe($this->branch->merchant_id)
        ->and($driver->toArray())->not->toHaveKeys(['id', 'merchant_id', 'branch_id'])
        ->and(AuditEntry::query()->where('event', AuditEvent::DriverAdded->value)->count())->toBe(1);
});

it('refuses a duplicate phone in the store in any notation, a bad phone, an empty name or a long vehicle', function (): void {
    AddDriver::run($this->owner, new DriverDetails('فرج الككلي', '0912345678', $this->branch));
    $other = Orders::branch();

    expect(fn () => AddDriver::run($this->owner, new DriverDetails('علي', '+218912345678', $this->branch)))->toThrow(FulfilmentRefusal::class, 'phone_taken')
        ->and(fn () => AddDriver::run($this->owner, new DriverDetails('علي', '12345', $this->branch)))->toThrow(FulfilmentRefusal::class, 'phone_invalid')
        ->and(fn () => AddDriver::run($this->owner, new DriverDetails('  ', '0921234567', $this->branch)))->toThrow(FulfilmentRefusal::class, 'name_required')
        ->and(fn () => AddDriver::run($this->owner, new DriverDetails('علي', '0921234567', $this->branch, str_repeat('س', 81))))->toThrow(FulfilmentRefusal::class, 'vehicle_too_long')
        ->and(AddDriver::run(staffMember(MerchantRole::Owner, $other->merchant), new DriverDetails('فرج', '0912345678', $other))->exists)->toBeTrue();
});

it('edits a driver and keeps the phone unique', function (): void {
    $driver = AddDriver::run($this->owner, new DriverDetails('فرج الككلي', '0912345678', $this->branch));
    AddDriver::run($this->owner, new DriverDetails('علي بن عمران', '0922222222', $this->branch));
    $dahra = Branch::factory()->for($this->branch->merchant)->create();

    $edited = UpdateDriver::run($this->owner, $driver, new DriverDetails('فرج ك.', '0912345678', $dahra, 'كيا بيكانتو'));

    expect($edited->name)->toBe('فرج ك.')->and($edited->branch_id)->toBe($dahra->id)->and($edited->vehicle)->toBe('كيا بيكانتو')
        ->and(fn () => UpdateDriver::run($this->owner, $driver, new DriverDetails('فرج', '0922222222', $dahra)))->toThrow(FulfilmentRefusal::class, 'phone_taken')
        ->and(AuditEntry::query()->where('event', AuditEvent::DriverUpdated->value)->count())->toBe(1);
});

it('suspends and reactivates a driver, audited, idempotently', function (): void {
    $driver = Driver::factory()->for($this->branch)->create(['merchant_id' => $this->branch->merchant_id]);

    expect(SuspendDriver::run($this->manager, $driver)->status)->toBe(DriverStatus::Suspended)
        ->and(SuspendDriver::run($this->manager, $driver)->status)->toBe(DriverStatus::Suspended)
        ->and(ReactivateDriver::run($this->manager, $driver)->status)->toBe(DriverStatus::Active)
        ->and(AuditEntry::query()->where('event', AuditEvent::DriverSuspended->value)->count())->toBe(1)
        ->and(AuditEntry::query()->where('event', AuditEvent::DriverReactivated->value)->count())->toBe(1);
});

it('lets a branch manager manage only their branch\'s drivers; sellers, Tayser and other stores cannot', function (): void {
    $dahra = Branch::factory()->for($this->branch->merchant)->create();
    $theirs = Driver::factory()->for($dahra)->create(['merchant_id' => $dahra->merchant_id]);
    $ours = Driver::factory()->for($this->branch)->create(['merchant_id' => $this->branch->merchant_id]);
    $notFound = fn (AuthorizationException $e) => expect($e->status())->toBe(404);
    $details = new DriverDetails('فرج', '0915555555', $this->branch);

    expect(fn () => SuspendDriver::run($this->manager, $theirs))->toThrow($notFound)
        ->and(fn () => AddDriver::run($this->manager, new DriverDetails('فرج', '0915555555', $dahra)))->toThrow($notFound)
        ->and(fn () => UpdateDriver::run($this->manager, $ours, new DriverDetails('فرج', '0915555555', $dahra)))->toThrow($notFound)
        ->and(fn () => AddDriver::run(staffMember(MerchantRole::Seller, branch: $this->branch), $details))->toThrow(AuthorizationException::class)
        ->and(fn () => AddDriver::run(staffMember(TayserRole::Operations), $details))->toThrow(AuthorizationException::class)
        ->and(fn () => SuspendDriver::run(staffMember(MerchantRole::Owner), $ours))->toThrow($notFound)
        ->and(Driver::query()->count())->toBe(2);
});
