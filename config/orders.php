<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Preparing before the customer confirms a partial acceptance (MW-3.2)
    |--------------------------------------------------------------------------
    |
    | Figma 4148:58392 offers «بدء التجهيز» right after a partial acceptance, while the spec has the
    | customer confirm the remainder first (24 hours, GS5-03). Owner decision pending. Off (the
    | default): the window shows the button disabled with «بانتظار تأكيد الزبون للباقي». On: the
    | state machine allows partially_rejected → preparing, and the customer's answer then finalises
    | the sale or cancels the order in preparation.
    |
    */

    'prepare_before_customer_confirms' => (bool) env('ORDERS_PREPARE_BEFORE_CUSTOMER_CONFIRMS', false),

];
