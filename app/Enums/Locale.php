<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Locales the application supports; the single source of truth for language and direction.
 */
enum Locale: string
{
    case Arabic = 'ar';
    case English = 'en';

    public function direction(): string
    {
        return match ($this) {
            self::Arabic => 'rtl',
            self::English => 'ltr',
        };
    }

    /**
     * Each locale's own name, never translated.
     */
    public function label(): string
    {
        return match ($this) {
            self::Arabic => 'العربية',
            self::English => 'English',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
