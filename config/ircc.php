<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Student participant unit pricing (IRCC registration)
    |--------------------------------------------------------------------------
    |
    | FALLBACK ONLY. Live values are admin settings (student_price_early,
    | student_price_regular, student_regular_pricing_starts_at); see
    | App\Support\StudentPricing. These apply only if a setting row is missing/blank.
    | Before the start date (app timezone), the early price applies.
    |
    */

    'student_price_early' => 150.00,

    'student_price_regular' => 200.00,

    'student_regular_pricing_starts_at' => '2026-04-01 00:00:00',

];
