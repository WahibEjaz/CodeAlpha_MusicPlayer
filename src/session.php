<?php
declare(strict_types=1);

// Who is logged in is kept in a signed cookie. Online, every request can reach
// a different server, so PHP's own sessions would be lost.

function secret_key(): string
{
    $key = setting('APP_SECRET');
    if ($key !== '') {
        return $key;
    }
    if (has_mysql()) {
        throw new RuntimeException('Set APP_SECRET before you connect MySQL.');
    }

    // With Firebase the signature is not what protects an account. The cookie holds a key
    // that Firebase gave to this person, and Firebase checks it before it shows any data.
    return 'saaz';
}

function sign(string $name, string $body): string
{
    return hash_hmac('sha256', "$name.$body", secret_key());
}

function write_cookie(string $name, ?array $data, int $days = 30): void
{
    $value = '';
    if ($data !== null) {
        $data['until'] = time() + $days * 86400;
        $body = rtrim(strtr(base64_encode(json_encode($data, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
        $value = $body . '.' . sign($name, $body);
    }
    $_COOKIE[$name] = $value;

    setcookie($name, $value, [
        'expires' => $data === null ? 1 : $data['until'],
        'path' => '/',
        'secure' => ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || ($_SERVER['HTTPS'] ?? '') === 'on',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** The data in a cookie, or null when it is missing, changed or too old. */
function read_cookie(string $name): ?array
{
    [$body, $signature] = explode('.', (string) ($_COOKIE[$name] ?? ''), 2) + ['', ''];
    if ($body === '' || !hash_equals(sign($name, $body), $signature)) {
        return null;
    }
    $data = json_decode((string) base64_decode(strtr($body, '-_', '+/')), true);

    return is_array($data) && ($data['until'] ?? 0) > time() ? $data : null;
}

/** @return array{id: string, name: string, key: string, guest: bool}|null */
function current_user(): ?array
{
    $user = read_cookie('saaz_user');

    return isset($user['id']) ? $user : null;
}

/** @param array{id: string, name: string, key: string} $user */
function log_in(array $user, bool $guest = false): void
{
    write_cookie('saaz_user', $user + ['guest' => $guest]);
}

function log_out(): void
{
    write_cookie('saaz_user', null);
}
