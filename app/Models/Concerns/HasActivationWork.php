<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\ActivationRequest;
use App\Models\Customer;
use App\Models\DocumentRequest;
use App\Models\SalaryUpdate;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A bank staff member's side of the customer and activation records they assigned, decided,
 * reopened, requested, activated, suspended or confirmed.
 */
trait HasActivationWork
{
    /**
     * @return HasMany<ActivationRequest, $this>
     */
    public function assignedActivationRequests(): HasMany
    {
        return $this->hasMany(ActivationRequest::class, 'assigned_to_id');
    }

    /**
     * @return HasMany<ActivationRequest, $this>
     */
    public function decidedActivationRequests(): HasMany
    {
        return $this->hasMany(ActivationRequest::class, 'decided_by_id');
    }

    /**
     * @return HasMany<ActivationRequest, $this>
     */
    public function reopenedActivationRequests(): HasMany
    {
        return $this->hasMany(ActivationRequest::class, 'reopened_by_id');
    }

    /**
     * @return HasMany<DocumentRequest, $this>
     */
    public function requestedDocuments(): HasMany
    {
        return $this->hasMany(DocumentRequest::class, 'requested_by_id');
    }

    /**
     * @return HasMany<Customer, $this>
     */
    public function activatedCustomers(): HasMany
    {
        return $this->hasMany(Customer::class, 'activated_by_id');
    }

    /**
     * @return HasMany<Customer, $this>
     */
    public function suspendedCustomers(): HasMany
    {
        return $this->hasMany(Customer::class, 'suspended_by_id');
    }

    /**
     * @return HasMany<SalaryUpdate, $this>
     */
    public function decidedSalaryUpdates(): HasMany
    {
        return $this->hasMany(SalaryUpdate::class, 'decided_by_id');
    }
}
