<?php

declare(strict_types=1);

namespace App\Data\Organizations;

use App\Enums\Organizations\ApplicationDocumentType;

/**
 * One item Tayser asks the applicant for, by name (A-3.1 «شن ناقص», GS1-04), with an optional note
 * on what exactly is wrong.
 */
final readonly class MissingItem
{
    public function __construct(public ApplicationDocumentType $document, public ?string $note = null) {}

    /**
     * @return array{document: string, note: string|null}
     */
    public function toArray(): array
    {
        return ['document' => $this->document->value, 'note' => $this->note === null || trim($this->note) === '' ? null : trim($this->note)];
    }
}
