<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * A step's data checks its own fields with its `rules()` before an action saves it (MW-0.4: each
 * step validates its own data), so the errors come back per field.
 */
trait ValidatesItself
{
    /**
     * @return array<string, array<int, mixed>>
     */
    abstract public static function rules(): array;

    /**
     * @return array<string, mixed>
     */
    abstract public function toArray(): array;

    /**
     * @throws ValidationException
     */
    public function validate(): void
    {
        Validator::make($this->toArray(), static::rules())->validate();
    }
}
