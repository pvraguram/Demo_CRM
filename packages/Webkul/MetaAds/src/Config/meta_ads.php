<?php

return [
    'graph_version' => env('META_ADS_GRAPH_VERSION', 'v21.0'),

    'graph_base_url' => env('META_ADS_GRAPH_BASE_URL', 'https://graph.facebook.com'),

    'default_start_time' => env('META_ADS_ASSIGNMENT_START', '09:30'),

    'default_end_time' => env('META_ADS_ASSIGNMENT_END', '19:00'),

    'queue' => env('META_ADS_QUEUE', 'default'),
];
