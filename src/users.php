<?php
declare(strict_types=1);

interface Users
{
    /** @return array{name: string, password: string}|null */
    public function find(string $name): ?array;

    /** False when the name is already taken. */
    public function add(string $name, string $passwordHash): bool;
}

final class DatabaseUsers implements Users
{
    private PDO $db;

    public function __construct()
    {
        $this->db = new PDO(
            sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', setting('DB_HOST'), setting('DB_NAME')),
            setting('DB_USER'),
            setting('DB_PASSWORD'),
            [PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC],
        );
    }

    public function find(string $name): ?array
    {
        $query = $this->db->prepare('SELECT username AS name, password_hash AS password FROM users WHERE username = ?');
        $query->execute([$name]);

        return $query->fetch() ?: null;
    }

    public function add(string $name, string $passwordHash): bool
    {
        try {
            return $this->db->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')->execute([$name, $passwordHash]);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') { // the name exists
                return false;
            }
            throw $error;
        }
    }
}

/** For the online demo, which has no database: accounts stay in the visitor's own browser. */
final class BrowserUsers implements Users
{
    private const COOKIE = 'saaz_accounts';

    private function all(): array
    {
        return read_cookie(self::COOKIE)['accounts'] ?? [];
    }

    public function find(string $name): ?array
    {
        return $this->all()[strtolower($name)] ?? null;
    }

    public function add(string $name, string $passwordHash): bool
    {
        if ($this->find($name)) {
            return false;
        }
        $accounts = $this->all() + [strtolower($name) => ['name' => $name, 'password' => $passwordHash]];
        write_cookie(self::COOKIE, ['accounts' => array_slice($accounts, -5, null, true)], 365);

        return true;
    }
}

function users(): Users
{
    return has_database() ? new DatabaseUsers() : new BrowserUsers();
}

/** Returns what is wrong for each field, or an empty list when the account was made. */
function sign_up(string $name, string $password): array
{
    $errors = [];
    if (!preg_match('/^\w{3,20}$/', $name)) {
        $errors['name'] = 'Use 3 to 20 letters, numbers or underscores.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Use at least 8 characters.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'Use at most 72 characters.';
    }
    if (!$errors && !users()->add($name, password_hash($password, PASSWORD_BCRYPT))) {
        $errors['name'] = 'Somebody already uses this name.';
    }

    return $errors;
}

/** The name as it was first written, or null when the name or the password is wrong. */
function check_login(string $name, string $password): ?string
{
    $user = users()->find($name);
    if (!$user) {
        password_hash($password, PASSWORD_BCRYPT); // so the answer takes as long as for a name that exists

        return null;
    }

    return password_verify($password, $user['password']) ? $user['name'] : null;
}
