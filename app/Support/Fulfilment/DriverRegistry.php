<?php

declare(strict_types=1);

namespace App\Support\Fulfilment;

use App\Data\Fulfilment\DriverDetails;
use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Saves a driver's details for AddDriver and UpdateDriver: the branch must be the store's, the
 * phone unique within the store (MW-4.4 «الرقم مسجّل», also enforced by a unique index), and the
 * change is audited. Editing never touches orders already assigned to the driver.
 */
final class DriverRegistry
{
    public static function save(User $actor, Driver $driver, DriverDetails $details, AuditEvent $event): Driver
    {
        $fields = $details->validated();

        if ($details->branch->merchant_id !== $driver->merchant_id) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::BranchNotEligible);
        }

        self::refuseTakenPhone($driver, $fields['phone']->formatE164());

        $before = $driver->exists ? ['name' => $driver->name, 'branch' => $driver->branch_id, 'vehicle' => $driver->vehicle] : [];

        try {
            return DB::transaction(function () use ($actor, $driver, $details, $fields, $event, $before): Driver {
                $driver->fill($fields)->branch()->associate($details->branch);
                $driver->save();
                FulfilmentAudit::driver($event, $actor, $driver, $before, ['name' => $driver->name, 'branch' => $driver->branch_id, 'vehicle' => $driver->vehicle]);

                return $driver;
            });
        } catch (UniqueConstraintViolationException) {
            self::refuseTakenPhone($driver, $fields['phone']->formatE164());

            throw new FulfilmentRefusal(FulfilmentRefusalReason::PhoneTaken, ['driver' => '']);
        }
    }

    /**
     * MW-4.4 «الرقم مسجّل»: one phone per driver in a store; the refusal names the driver who has it («فرج ك.»).
     */
    private static function refuseTakenPhone(Driver $driver, string $phone): void
    {
        $holder = Driver::query()->where('merchant_id', $driver->merchant_id)->where('phone', $phone)
            ->when($driver->exists, fn ($others) => $others->whereKeyNot($driver->id))->first();

        if ($holder !== null) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::PhoneTaken, ['driver' => $holder->shortName()]);
        }
    }
}
