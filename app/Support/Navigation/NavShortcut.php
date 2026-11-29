<?php

declare(strict_types=1);

namespace App\Support\Navigation;

/**
 * A sidebar shortcut («اختصارات»): a filtered view of a nav page, marked with a tone dot (warning, danger or info).
 */
final readonly class NavShortcut
{
    /**
     * @param  array<string, string>  $query
     */
    public function __construct(
        public string $key,
        public string $item,
        public string $tone,
        public array $query = [],
    ) {}
}
