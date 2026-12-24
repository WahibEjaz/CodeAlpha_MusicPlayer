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
    if (has_database()) {
        throw new RuntimeException('Set APP_SECRET before you connect a database.');
    }

    // Without a database there is nothing to protect:
    // an account exists only in the cookie of the person who made it.
    return 'demo';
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

/** @return array{name: string, guest: bool}|null */
function current_user(): ?array
{
    return read_cookie('saaz_user');
}

function log_in(string $name, bool $guest = false): void
{
    write_cookie('saaz_user', ['name' => $name, 'guest' => $guest]);
}

function log_out(): void
{
    write_cookie('saaz_user', null);
}
