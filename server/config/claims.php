<?php

return [
    /*
     * How long a volunteer has, after claiming, to pick the food up.
     * After that the claim is released and the donation offered again.
     */
    'pickup_window_minutes' => (int) env('CLAIM_PICKUP_WINDOW_MINUTES', 45),
];
