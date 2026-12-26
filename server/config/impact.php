<?php

return [

    /*
    | Points are earned only when food reaches the people who need it, per
    | kilogram delivered, rounded up. Nothing is given for a claim alone,
    | so claiming and cancelling earns nothing.
    */

    'donor_points_per_kg' => (int) env('IMPACT_DONOR_POINTS_PER_KG', 1),

    'volunteer_points_per_kg' => (int) env('IMPACT_VOLUNTEER_POINTS_PER_KG', 2),

];
