<?php

declare(strict_types=1);

namespace App\Data\Organizations;

/**
 * Step 2, prefilled from the register and reviewed by the applicant: the name customers see, the
 * category, the city and an optional contact e-mail and description.
 */
final readonly class BusinessDetails
{
    use ValidatesItself;

    public function __construct(
        public string $tradeName,
        public string $category,
        public string $city,
        public ?string $email = null,
        public ?string $description = null,
    ) {}

    public static function rules(): array
    {
        return [
            'trade_name' => ['required', 'string', 'min:2', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:60'],
            'email' => ['nullable', 'email:rfc', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array{trade_name: string, category: string, city: string, email: string|null, description: string|null}
     */
    public function toArray(): array
    {
        return [
            'trade_name' => trim($this->tradeName),
            'category' => trim($this->category),
            'city' => trim($this->city),
            'email' => $this->email === null || trim($this->email) === '' ? null : trim($this->email),
            'description' => $this->description === null || trim($this->description) === '' ? null : trim($this->description),
        ];
    }
}
