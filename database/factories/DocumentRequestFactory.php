<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Activation\DocumentRequestStatus;
use App\Enums\Activation\DocumentType;
use App\Models\ActivationRequest;
use App\Models\DocumentRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentRequest>
 */
class DocumentRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'activation_request_id' => ActivationRequest::factory(),
            'type' => DocumentType::SalaryStatement,
            'note' => null,
            'requested_by_id' => User::factory(),
            'status' => DocumentRequestStatus::Requested,
            'due_at' => now()->addDays(DocumentRequest::UPLOAD_DAYS),
        ];
    }

    public function overdue(): static
    {
        return $this->state(['due_at' => now()->subMinute()]);
    }

    public function expired(): static
    {
        return $this->state(['status' => DocumentRequestStatus::Expired, 'due_at' => now()->subDay(), 'expired_at' => now()->subDay()]);
    }
}
