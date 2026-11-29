<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use App\Enums\Organizations\ApplicationConsent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * MW-0.4 step 8.2: the independent consents and the SMS code that submits the application.
 */
class SubmitApplicationRequest extends FormRequest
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
        return [
            'consents' => ['required', 'array'],
            'consents.*' => ['distinct', Rule::enum(ApplicationConsent::class)],
            'code' => ['required', 'string', 'digits:6'],
        ];
    }

    /**
     * @return list<ApplicationConsent>
     */
    public function consents(): array
    {
        return array_values(array_map(fn (mixed $consent): ApplicationConsent => ApplicationConsent::from((string) $consent), (array) $this->validated('consents')));
    }

    public function code(): string
    {
        return $this->string('code')->toString();
    }
}
