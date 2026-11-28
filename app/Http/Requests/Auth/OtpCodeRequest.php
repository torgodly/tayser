<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A 6-digit one-time code typed by the user.
 */
class OtpCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'digits:6']];
    }

    public function code(): string
    {
        return $this->string('code')->toString();
    }
}
