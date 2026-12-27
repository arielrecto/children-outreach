<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Student ID prefix
    |--------------------------------------------------------------------------
    |
    | Student IDs look like "{prefix}-{year registered}-{number}". Changing the
    | prefix only affects students registered afterwards.
    |
    */

    'student_id_prefix' => env('OUTREACH_STUDENT_ID_PREFIX', 'COS'),

    /*
    |--------------------------------------------------------------------------
    | Points
    |--------------------------------------------------------------------------
    |
    | The buttons a teacher can tap before scanning, and the most points that
    | a single scan can add or spend.
    |
    */

    'point_presets' => [1, 5, 10, 20, 50],

    'max_points_per_scan' => 1000,

];
