<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Slot Reserved Duration
    |--------------------------------------------------------------------------
    |
    | This value determines the duration for which a registration slot is reserved.
    | The duration is specified in minutes. After this duration, the slot will be
    | released if the registration is not completed.
    |
    */

    'slot_reserved_duration' => env('SLOT_RESERVED_DURATION', 24), // default to 24 hours

];
