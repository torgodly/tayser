<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use App\Data\Organizations\CommercialRegisterDetails;
use Illuminate\Foundation\Http\FormRequest;

/**
 * MW-0.4 step 1, validated by the step's own rules; the session's applicant is checked by the action.
 */
class CommercialRegisterRequest extends FormRequest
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
        return CommercialRegisterDetails::rules();
    }

    public function details(): CommercialRegisterDetails
    {
        return new CommercialRegisterDetails(
            $this->string('cr_number')->toString(),
            $this->string('expires_on')->toString(),
            $this->filled('tax_number') ? $this->string('tax_number')->toString() : null,
            $this->string('owner_name')->toString(),
            $this->string('legal_name')->toString(),
        );
    }
}
