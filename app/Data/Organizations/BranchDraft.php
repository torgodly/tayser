<?php

declare(strict_types=1);

namespace App\Data\Organizations;

/**
 * A branch as listed in the application (MW-0.4 step 4); it becomes a Branch on approval.
 */
final readonly class BranchDraft
{
    public function __construct(public string $name, public string $address, public string $city) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'branches' => ['required', 'array', 'min:1', 'max:20'],
            'branches.*.name' => ['required', 'string', 'min:2', 'max:120', 'distinct'],
            'branches.*.address' => ['required', 'string', 'max:255'],
            'branches.*.city' => ['required', 'string', 'max:60'],
        ];
    }

    /**
     * @return array{name: string, address: string, city: string}
     */
    public function toArray(): array
    {
        return ['name' => trim($this->name), 'address' => trim($this->address), 'city' => trim($this->city)];
    }

    /**
     * @param  array{name: string, address: string, city: string}  $stored
     */
    public static function fromArray(array $stored): self
    {
        return new self($stored['name'], $stored['address'], $stored['city']);
    }
}
