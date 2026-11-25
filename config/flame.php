<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Initial Officer Account
    |--------------------------------------------------------------------------
    |
    | When these values are present, the ProductionSeeder creates a single
    | Officer account during deployment. The password is only applied when
    | the account is first created, so later deploys never reset it.
    |
    */

    'initial_officer' => [
        'username' => env('FLAME_INITIAL_OFFICER_USERNAME'),
        'password' => env('FLAME_INITIAL_OFFICER_PASSWORD'),
        'name' => env('FLAME_INITIAL_OFFICER_NAME', 'Brigade Officer'),
        'badge_number' => env('FLAME_INITIAL_OFFICER_BADGE_NUMBER', 'GFR-001'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo / QA Data
    |--------------------------------------------------------------------------
    |
    | Enable this on a demo deployment so testers have realistic records and
    | a second (Personnel) login. Leave it disabled for real production use.
    |
    */

    'seed_demo_data' => (bool) env('FLAME_SEED_DEMO_DATA', false),

    'demo_personnel' => [
        'username' => env('FLAME_DEMO_PERSONNEL_USERNAME', 'personnel'),
        'password' => env('FLAME_DEMO_PERSONNEL_PASSWORD', 'Personnel@1234'),
        'name' => env('FLAME_DEMO_PERSONNEL_NAME', 'Demo Volunteer Personnel'),
        'badge_number' => env('FLAME_DEMO_PERSONNEL_BADGE_NUMBER', 'GFR-002'),
    ],

];
