<?php

declare(strict_types=1);

namespace App\Enums\Organizations;

/**
 * The URL slug and Inertia page of each application step (MW-0.4 1–8).
 */
enum ApplicationStepPage: string
{
    case CommercialRegister = 'commercial-register';
    case Business = 'business';
    case OwnerPassport = 'owner-passport';
    case Branches = 'branches';
    case Documents = 'documents';
    case TransferAccount = 'transfer-account';
    case SalesSettings = 'sales-settings';
    case Review = 'review';

    public static function of(ApplicationStep $step): self
    {
        return self::cases()[$step->value - 1];
    }

    public function step(): ApplicationStep
    {
        return ApplicationStep::from(array_search($this, self::cases(), true) + 1);
    }

    public function component(): string
    {
        return 'merchant/onboarding/steps/'.$this->value;
    }

    public function next(): self
    {
        return self::of($this->step()->next());
    }
}
