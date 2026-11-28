<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Support\Phone\LibyanPhone;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A Libyan mobile number typed by the user.
 */
class PhoneRequest extends FormRequest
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
        return ['phone' => ['required', 'string', 'max:20', LibyanPhone::rule()]];
    }

    public function phone(): string
    {
        return $this->string('phone')->toString();
    }
}
