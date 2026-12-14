<?php

// Separate destination folders keep cleanup and freshness independent of DB dumps.
$config = require __DIR__.'/backup.php';
$database = $config['backup']['name'];
$uploads = $database.'-uploads';
$config['backup']['name'] = $uploads;
$config['backup']['temporary_directory'] = storage_path('app/backup-uploads-temp');
$config['backup']['source']['files'] = [
    'include' => [storage_path('app/private'), storage_path('app/public')],
    'exclude' => array_map(fn (string $dir) => storage_path('app/'.$dir), [
        'private/'.$database, 'private/'.$uploads, 'private/livewire-tmp',
        'private/cache', 'private/logs', 'private/build', 'public/build', 'public/logs', 'public/cache',
    ]),
    'follow_links' => false,
    'ignore_unreadable_directories' => false,
    'relative_path' => storage_path('app'),
];

return $config;
