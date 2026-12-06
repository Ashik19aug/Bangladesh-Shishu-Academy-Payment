<?php

return [
    'username' => env('LOG_VIEWER_USERNAME'),
    'password' => env('LOG_VIEWER_PASSWORD'),

    'include_files' => ['*.log', '**/*.log'],
    'cache_driver' => 'file',
];
