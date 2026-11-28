<?php

declare(strict_types=1);

return [
    'sign_in' => [
        'invalid' => '{0} The phone number or password is wrong. The account is now locked for :minutes minutes.|{1} The phone number or password is wrong. 1 attempt left before the account is locked for :minutes minutes.|[2,*] The phone number or password is wrong. :attempts attempts left before the account is locked for :minutes minutes.',
        'locked' => '{1} Too many failed attempts. Try again in 1 minute or reset your password.|[2,*] Too many failed attempts. Try again in :minutes minutes or reset your password.',
        'unavailable' => 'This account is suspended or not activated yet. Ask your manager.',
        'wrong_portal' => 'This account does not belong to this portal. Use your organization’s portal.',
    ],
    'otp' => [
        'invalid' => '{0} Wrong code. Request a new code.|{1} Wrong code. 1 attempt left.|[2,*] Wrong code. :attempts attempts left.',
        'expired' => 'This code is no longer valid. Request a new code.',
        'resend_too_soon' => '{1} You can request a new code in 1 second.|[2,*] You can request a new code in :seconds seconds.',
        'daily_limit' => 'Too many codes were sent to this number today. Try again tomorrow or contact your manager.',
    ],
    'invitation' => [
        'unavailable' => 'This invitation was already used or has expired. Ask your manager for a new one.',
        'phone_taken' => 'This phone number already belongs to an account.',
        'role_out_of_reach' => 'You cannot invite someone with this role.',
        'branch_required' => 'Choose the branch this person works at.',
        'branch_out_of_reach' => 'You cannot invite someone to this branch.',
    ],
    'users' => [
        'last_administrator' => 'This is the last active administrator of the organization and cannot be suspended.',
        'cannot_suspend_self' => 'You cannot suspend your own account.',
    ],
    'sms' => [
        'code' => 'Tayser code: :code. Valid for :minutes minutes. Never share it.',
        'locked' => 'Tayser: your account was locked for :minutes minutes after repeated failed sign-in attempts. If this was not you, reset your password.',
        'invitation' => ':organization invited you to Tayser. Accept within :days days: :url',
    ],
];
