<?php
// Only for running the app on your own computer:
//   php -S localhost:8000 -t public router.php

$file = __DIR__ . '/public' . urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// PHP's own server cannot send a part of a file, and players need that to jump inside a song
if (is_file($file) && str_ends_with($file, '.mp3') && !str_contains($file, '..')) {
    $size = filesize($file);
    preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'] ?? '', $range);
    $from = (int) ($range[1] ?? 0);
    $to = ($range[2] ?? '') === '' ? $size - 1 : min((int) $range[2], $size - 1);
    if ($range) {
        http_response_code(206);
        header("Content-Range: bytes $from-$to/$size");
    }
    header('Accept-Ranges: bytes');
    header('Content-Type: audio/mpeg');
    header('Content-Length: ' . ($to - $from + 1));
    echo file_get_contents($file, false, null, $from, $to - $from + 1);
    return true;
}

if (is_file($file)) {
    return false; // PHP sends the other files itself
}

require __DIR__ . '/api/index.php';
