<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI coupon calibration
    |--------------------------------------------------------------------------
    | An AI coupon leg is only picked from a market/outcome whose settled,
    | settled history (live and backtest) is large enough, hits often enough, and whose
    | predicted probability matches the observed hit rate. Percentages use the
    | same 0-100 scale as predictions.probability.
    */
    'ai' => [
        'min_sample' => (int) env('COUPON_AI_MIN_SAMPLE', 30),
        'min_hit_rate' => (float) env('COUPON_AI_MIN_HIT_RATE', 55),
        'max_calibration_gap' => (float) env('COUPON_AI_MAX_CALIBRATION_GAP', 10),
        'min_probability' => (float) env('COUPON_AI_MIN_PROBABILITY', 50),
        'min_legs' => 2,
        'max_legs' => 5,
    ],

    'manual' => [
        'max_legs' => 10,
        'min_odds' => 1.01,
        'max_odds' => 10000,
    ],

];
