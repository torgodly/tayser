<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use App\Data\Organizations\BusinessDetails;
use Illuminate\Foundation\Http\FormRequest;

/**
 * MW-0.4 step 2, validated by the step's own rules.
 */
class BusinessDetailsRequest extends FormRequest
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
        return BusinessDetails::rules();
    }

    public function details(): BusinessDetails
    {
        return new BusinessDetails(
            $this->string('trade_name')->toString(),
            $this->string('trade_name_en')->toString(),
            $this->string('category')->toString(),
            $this->string('city')->toString(),
            $this->string('store_phone')->toString(),
            $this->filled('description') ? $this->string('description')->toString() : null,
        );
    }
}
