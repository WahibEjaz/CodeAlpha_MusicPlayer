<?php
declare(strict_types=1);

// Every page starts here.

ini_set('display_errors', '0');
date_default_timezone_set('UTC');

require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/session.php';
require __DIR__ . '/../src/users.php';
require __DIR__ . '/../src/songs.php';

header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: private, no-store');
header_remove('X-Powered-By');

function text(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES);
}

function icon(string $name): string
{
    return "<svg class=\"icon\" aria-hidden=\"true\"><use href=\"/icons.svg#$name\"/></svg>";
}

function show(string $view, array $data = [], int $status = 200): never
{
    http_response_code($status);
    extract($data);
    ob_start();
    require __DIR__ . "/../src/views/$view.php";
    $content = ob_get_clean();
    require __DIR__ . '/../src/views/layout.php';
    exit;
}

function go(string $path): never
{
    header("Location: $path", true, 303);
    exit;
}

function field(string $name): string
{
    $value = $_POST[$name] ?? '';

    return is_string($value) ? $value : '';
}

$path = rtrim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';
$sending = $_SERVER['REQUEST_METHOD'] === 'POST';

// Another website must not send our forms
if ($sending && !in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin', 'none'], true)) {
    show('message', ['title' => 'That did not come from Saaz', 'line' => 'Open the page here and send the form again.'], 403);
}

try {
    $user = current_user();

    if ($sending && $path === '/guest') {
        log_in('Guest', true);
        go('/home');
    }

    if ($sending && $path === '/logout') {
        log_out();
        go('/');
    }

    if ($path === '/signup' || $path === '/login') {
        if ($user && !$user['guest']) {
            go('/home');
        }
        $new = $path === '/signup';
        $name = trim(field('name'));
        $errors = [];
        if ($sending) {
            if ($new) {
                $errors = sign_up($name, field('password'));
            } else {
                $found = check_login($name, field('password'));
                $name = $found ?? $name;
                $errors = $found === null ? ['form' => 'The name or the password is wrong.'] : [];
            }
            if (!$errors) {
                log_in($name);
                go('/home');
            }
        }
        show('account', ['title' => $new ? 'Create an account' : 'Log in', 'new' => $new, 'name' => $name, 'errors' => $errors], $errors ? 422 : 200);
    }

    if ($path === '/home') {
        $user ? show('player', ['title' => 'Home', 'user' => $user]) : go('/login');
    }

    if ($path === '/') {
        $user ? go('/home') : show('welcome', ['title' => 'Saaz']);
    }
} catch (PDOException $error) {
    error_log($error->getMessage());
    show('message', ['title' => 'Accounts are not working right now', 'line' => 'You can still listen as a guest from the first page.'], 503);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    show('message', ['title' => 'Saaz is not set up yet', 'line' => 'A setting is missing. The server log says which one.'], 503);
}

show('message', ['title' => 'This page does not exist', 'line' => 'The address may have a typing mistake.'], 404);
