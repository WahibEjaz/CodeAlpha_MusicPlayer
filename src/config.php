<?php
declare(strict_types=1);

/** A setting from config.local.php, or from the environment when the app is online. */
function setting(string $name): string
{
    static $local = null;
    $file = dirname(__DIR__) . '/config.local.php';
    $local ??= is_file($file) ? require $file : [];

    return (string) ($local[$name] ?? getenv($name) ?: '');
}

function has_database(): bool
{
    return setting('DB_HOST') !== '';
}
