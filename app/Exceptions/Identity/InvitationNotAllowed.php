<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use App\Exceptions\DomainRefusal;

/**
 * The invitation breaks a rule: the number is taken, the role or branch is outside the inviter's reach.
 */
final class InvitationNotAllowed extends DomainRefusal
{
    private function __construct(private readonly string $messageKey, private readonly string $invalidField)
    {
        parent::__construct($messageKey);
    }

    public static function phoneTaken(): self
    {
        return new self('identity.invitation.phone_taken', 'phone');
    }

    public static function roleOutOfReach(): self
    {
        return new self('identity.invitation.role_out_of_reach', 'role');
    }

    public static function branchRequired(): self
    {
        return new self('identity.invitation.branch_required', 'branch');
    }

    public static function branchOutOfReach(): self
    {
        return new self('identity.invitation.branch_out_of_reach', 'branch');
    }

    public function userMessage(): string
    {
        return __($this->messageKey);
    }

    public function field(): string
    {
        return $this->invalidField;
    }
}
