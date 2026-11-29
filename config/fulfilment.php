<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Pickup code length
    |--------------------------------------------------------------------------
    |
    | Digits of the customer's handover code (R7.4). docs/domain.md says 4 and MW-1.4's Figma shows
    | 6; the owner has not decided yet, so it is one value here. Codes already issued keep their
    | length until they are refreshed.
    |
    */

    'pickup_code_length' => (int) env('PICKUP_CODE_LENGTH', 4),

];
