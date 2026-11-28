<?php

declare(strict_types=1);

return [
    'approvals' => [
        'self_approval' => 'The person who proposed a change cannot approve or reject it.',
        'not_pending' => 'This request was already decided, withdrawn or has expired.',
        'already_pending' => 'A request for this change is already waiting for approval.',
        'no_change' => 'The proposed value is the same as the current one.',
    ],
    'reveal' => [
        'reason_too_short' => 'Give a reason of at least :minimum characters.',
    ],
];
