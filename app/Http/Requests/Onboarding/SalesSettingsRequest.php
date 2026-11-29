<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use App\Data\Organizations\SalesSettings;
use App\Enums\Organizations\BranchAcceptanceMode;
use App\Enums\Plans\PlanDuration;
use Illuminate\Foundation\Http\FormRequest;

/**
 * MW-0.4 step 7, validated by the step's own rules.
 */
class SalesSettingsRequest extends FormRequest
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
        return SalesSettings::rules();
    }

    public function settings(): SalesSettings
    {
        return new SalesSettings(
            $this->enum('acceptance_mode', BranchAcceptanceMode::class) ?? BranchAcceptanceMode::Manual,
            $this->integer('response_hours'),
            array_values(array_map(fn (mixed $months): PlanDuration => PlanDuration::from((int) $months), (array) $this->validated('plan_months'))),
            $this->boolean('offers_pickup'),
            $this->boolean('offers_delivery'),
        );
    }
}
