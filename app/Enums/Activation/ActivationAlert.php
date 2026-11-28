<?php

declare(strict_types=1);

namespace App\Enums\Activation;

/**
 * What bank staff are told about an activation request (B-1.3 notifications).
 */
enum ActivationAlert: string
{
    case Assigned = 'assigned';
    case DocumentUploaded = 'document_uploaded';
    case DocumentExpired = 'document_expired';
    case Overdue = 'overdue';
    case CustomerResponded = 'customer_responded';

    public function label(): string
    {
        return __('activation.enums.activation_alert.'.$this->value);
    }
}
