<?php

declare(strict_types=1);

namespace App\Enums\Activation;

/**
 * A requested document is uploaded by the customer within 5 days, or expires.
 */
enum DocumentRequestStatus: string
{
    case Requested = 'requested';
    case Uploaded = 'uploaded';
    case Expired = 'expired';

    public function label(): string
    {
        return __('activation.enums.document_request_status.'.$this->value);
    }
}
