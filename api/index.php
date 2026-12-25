<?php

// Ensure writable directories exist on Vercel's read-only serverless filesystem.
if (getenv('VERCEL') || isset($_ENV['VERCEL'])) {
    $dirs = [
        '/tmp/storage/app/public',
        '/tmp/storage/app/private',
        '/tmp/storage/framework/cache/data',
        '/tmp/storage/framework/sessions',
        '/tmp/storage/framework/views',
        '/tmp/storage/logs',
        '/tmp/bootstrap/cache',
    ];

    foreach ($dirs as $dir) {
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
    }
}

// Forward Vercel requests to Laravel's front controller.
require __DIR__ . '/../public/index.php';
