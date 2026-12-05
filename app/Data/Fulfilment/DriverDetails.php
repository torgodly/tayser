<?php

declare(strict_types=1);

namespace App\Data\Fulfilment;

use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Models\Branch;
use App\Models\Merchant;
use App\Support\Phone\LibyanPhone;
use Illuminate\Http\Request;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * A driver's registry details (MW-4.4 «إضافة سائق»): name and phone required, the branch, and
 * the vehicle optional. `validated()` trims, normalises the phone to E.164 and refuses bad input.
 */
final readonly class DriverDetails
{
    public const int NAME_MAX = 120;

    public const int VEHICLE_MAX = 80;

    public function __construct(
        public string $name,
        public string $phone,
        public Branch $branch,
        public ?string $vehicle = null,
    ) {}

    /**
     * The «إضافة سائق» / «تعديل سائق» form (MW-4.4): the branch by its public id, within the store.
     */
    public static function fromRequest(Request $request, Merchant $merchant): self
    {
        $vehicle = $request->input('vehicle');

        return new self(
            name: $request->string('name')->toString(),
            phone: $request->string('phone')->toString(),
            branch: $merchant->branches()->where('public_id', $request->string('branch')->toString())->firstOrFail(),
            vehicle: is_string($vehicle) ? $vehicle : null,
        );
    }

    /**
     * @return array{name: string, phone: PhoneNumber, vehicle: string|null}
     */
    public function validated(): array
    {
        $name = trim($this->name);
        $vehicle = $this->vehicle === null ? null : trim($this->vehicle);

        if ($name === '' || mb_strlen($name) > self::NAME_MAX) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::NameRequired);
        }

        $phone = LibyanPhone::parse($this->phone) ?? throw new FulfilmentRefusal(FulfilmentRefusalReason::PhoneInvalid);

        if ($vehicle !== null && mb_strlen($vehicle) > self::VEHICLE_MAX) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::VehicleTooLong);
        }

        return ['name' => $name, 'phone' => $phone, 'vehicle' => $vehicle === '' ? null : $vehicle];
    }
}
