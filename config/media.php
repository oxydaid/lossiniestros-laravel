<?php

return [
    'disk' => 'public',
    'directory' => 'uploads',
    'url_prefix' => '/storage/uploads',

    'presets' => [
        'default' => [
            'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'avif'],
            'max_kb' => 4096,
        ],
        'opengraph' => [
            'mimes' => ['jpg', 'jpeg', 'png'],
            'max_kb' => 200,
        ],
    ],
];
