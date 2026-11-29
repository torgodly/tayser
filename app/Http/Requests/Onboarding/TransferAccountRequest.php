<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use App\Enums\Organizations\BankStatus;
use App\Models\Bank;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * MW-0.4 step 6: a partner bank, the IBAN and the holder name; the IBAN check and the holder match are the action's.
 */
class TransferAccountRequest extends FormRequest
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
            'bank' => ['required', 'string', Rule::exists('banks', 'public_id')->where('status', BankStatus::Active->value)],
            'iban' => ['required', 'string', 'max:40'],
            'holder_name' => ['required', 'string', 'max:160'],
        ];
    }

    public function bank(): Bank
    {
        return Bank::query()->where('public_id', $this->string('bank')->toString())->firstOrFail();
    }

    public function iban(): string
    {
        return $this->string('iban')->toString();
    }

    public function holderName(): string
    {
        return $this->string('holder_name')->toString();
    }
}
