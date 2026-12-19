<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Developer Support Space Configuration
    |--------------------------------------------------------------------------
    */
    'allowed_ips' => env('DEV_ALLOWED_IPS', ''),

    'session_timeout_minutes' => 30,

    'git_commit' => env('RENDER_GIT_COMMIT', null),
];
