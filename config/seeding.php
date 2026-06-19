<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Seeded events row count
    |--------------------------------------------------------------------------
    |
    | EventSeeder reads this instead of calling env() directly, since Larastan
    | flags env() calls outside the config/ directory (they return null once
    | config is cached in production).
    |
    */
    'rows' => (int) env('SEED_ROWS', 1_250_000),
];
