<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AuditEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditEntry>
 */
class AuditEntryFactory extends Factory
{
    protected $model = AuditEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'log_name' => 'audit',
            'description' => 'governance.example',
            'event' => 'governance.example',
            'properties' => ['reason' => 'Example'],
        ];
    }
}
