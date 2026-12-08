<?php

// Redirect or forward requests from the project root to the Laravel public folder.
// This allows the application to work when the web server document root is not set
// directly to the `public/` directory.

$publicPath = __DIR__ . '/public';
$publicIndex = $publicPath . '/index.php';

if (file_exists($publicIndex)) {
    require $publicIndex;
    return;
}

http_response_code(500);
echo 'Unable to locate public/index.php. Please ensure the Laravel public folder exists.';
