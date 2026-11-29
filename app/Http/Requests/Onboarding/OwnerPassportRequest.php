<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use App\Data\Organizations\OwnerPassportDetails;
use Illuminate\Foundation\Http\FormRequest;

/**
 * MW-0.4 step 3, validated by the step's own rules; the expiry is checked by the action.
 */
class OwnerPassportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return OwnerPassportDetails::rules();
    }

    public function details(): OwnerPassportDetails
    {
        return new OwnerPassportDetails(
            $this->string('full_name')->toString(),
            $this->string('passport_number')->toString(),
            $this->string('nationality')->toString(),
            $this->string('birth_date')->toString(),
            $this->string('expires_on')->toString(),
        );
    }
}
