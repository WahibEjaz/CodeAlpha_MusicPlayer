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
        log_in(['id' => 'guest', 'name' => 'Guest', 'key' => ''], true);
        go('/home');
    }

    if ($sending && $path === '/logout') {
        log_out();
        go('/');
    }

    if (in_array($path, ['/signup', '/login', '/forgot'], true)) {
        if ($user && !$user['guest']) {
            go('/home');
        }
        $kind = substr($path, 1);
        $email = trim(field('email'));
        $name = trim(field('name'));
        $errors = [];
        $sent = false;
        if ($sending) {
            try {
                if ($kind === 'forgot') {
                    users()->reset($email);
                    $sent = true;
                } elseif ($kind === 'login') {
                    $found = users()->find($email, field('password'));
                    $errors = $found ? [] : ['form' => 'The email or the password is wrong.'];
                } else {
                    $errors = check_account($email, $name, field('password'));
                    $found = $errors ? null : users()->add($email, $name, field('password'));
                }
            } catch (FormProblem $problem) {
                // The page does not tell a stranger which emails have an account
                $hide = $kind === 'forgot' && $problem->field === 'form' && str_contains($problem->getMessage(), 'wrong');
                $sent = $hide;
                $errors = $hide ? [] : [$problem->field => $problem->getMessage()];
            }
            if (!$errors && $kind !== 'forgot') {
                log_in($found);
                go('/home');
            }
        }
        $title = ['signup' => 'Create an account', 'login' => 'Log in', 'forgot' => 'Forgot your password?'][$kind];
        show('account', compact('title', 'kind', 'email', 'name', 'errors', 'sent'), $errors ? 422 : 200);
    }

    if ($path === '/library' && $sending) {
        $library = strlen($body = (string) file_get_contents('php://input')) < 60000 ? clean_library($body) : null;
        if (!$user || $user['guest'] || $library === null) {
            http_response_code($user ? 400 : 401);
            exit;
        }
        users()->saveLibrary($user, $library);
        http_response_code(204);
        exit;
    }

    if ($path === '/home') {
        $user || go('/login');
        $library = $user['guest'] ? null : json_decode(users()->library($user) ?? '{"likes":[],"playlists":[]}', true);
        show('player', ['title' => 'Home', 'user' => $user, 'library' => $library]);
    }

    if ($path === '/') {
        $user ? go('/home') : show('welcome', ['title' => 'Saaz']);
    }
} catch (LoggedOut) {
    log_out();
    $path === '/library' ? http_response_code(401) : go('/login');
    exit;
} catch (PDOException | AccountsOffline $error) {
    error_log($error->getMessage());
    show('message', ['title' => 'Accounts are not working right now', 'line' => 'Try again in a few minutes.'], 503);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    show('message', ['title' => 'Saaz is not set up yet', 'line' => 'A setting is missing. The server log says which one.'], 503);
}

show('message', ['title' => 'This page does not exist', 'line' => 'The address may have a typing mistake.'], 404);
