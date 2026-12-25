<?php
declare(strict_types=1);

// Accounts, and the likes and playlists that belong to them.
// They are kept in Firebase, or in MySQL when config.local.php names a database.

/** Something the person can fix. The field is the one to show the message under. */
final class FormProblem extends RuntimeException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}

interface Users
{
    /** @return array{id: string, name: string, key: string} */
    public function add(string $email, string $name, string $password): array;

    /** @return array{id: string, name: string, key: string}|null null when the email or the password is wrong */
    public function find(string $email, string $password): ?array;

    /** Likes and playlists as JSON, or null when nothing is saved yet. */
    public function library(array $user): ?string;

    public function saveLibrary(array $user, string $json): void;

    /** Sends a link to choose a new password. */
    public function reset(string $email): void;
}

final class FirebaseUsers implements Users
{
    // Public by design. The rules in the Firebase project protect the data.
    private const API_KEY = 'AIzaSyCjsXRdp0PQ-CbwcXna9OaHeKJXfI6kKsQ';

    private function call(string $method, string $url, ?string $body = null, string $type = 'application/json'): array
    {
        $request = curl_init($url);
        curl_setopt_array($request, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_HTTPHEADER => ["Content-Type: $type"],
        ] + ($body === null ? [] : [CURLOPT_POSTFIELDS => $body]));
        $answer = curl_exec($request);
        if ($answer === false) {
            throw new AccountsOffline(curl_error($request));
        }

        return [curl_getinfo($request, CURLINFO_RESPONSE_CODE), json_decode($answer, true)];
    }

    private function account(string $action, array $data): array
    {
        $place = setting('FIREBASE_AUTH_URL') ?: 'https://identitytoolkit.googleapis.com';
        [$status, $answer] = $this->call('POST', "$place/v1/accounts:$action?key=" . self::API_KEY, json_encode($data, JSON_THROW_ON_ERROR));
        if ($status === 200) {
            return $answer;
        }
        $code = strtok($answer['error']['message'] ?? '', ' ') ?: "status $status";
        throw match ($code) {
            'EMAIL_EXISTS' => new FormProblem('email', 'There is already an account with this email. Log in instead.'),
            'INVALID_EMAIL', 'MISSING_EMAIL' => new FormProblem('email', 'Enter an email like name@example.com.'),
            'WEAK_PASSWORD' => new FormProblem('password', 'Use at least 8 characters.'),
            'TOO_MANY_ATTEMPTS_TRY_LATER' => new FormProblem('form', 'Too many tries. Wait a few minutes, then try again.'),
            'INVALID_LOGIN_CREDENTIALS', 'INVALID_PASSWORD', 'EMAIL_NOT_FOUND', 'USER_DISABLED' => new FormProblem('form', 'The email or the password is wrong.'),
            default => new AccountsOffline($code),
        };
    }

    public function add(string $email, string $name, string $password): array
    {
        $made = $this->account('signUp', ['email' => $email, 'password' => $password, 'returnSecureToken' => true]);
        $this->account('update', ['idToken' => $made['idToken'], 'displayName' => $name]);

        return ['id' => $made['localId'], 'name' => $name, 'key' => $made['refreshToken']];
    }

    public function find(string $email, string $password): ?array
    {
        try {
            $found = $this->account('signInWithPassword', ['email' => $email, 'password' => $password, 'returnSecureToken' => true]);
        } catch (FormProblem $problem) {
            if ($problem->field === 'form' && str_contains($problem->getMessage(), 'wrong')) {
                return null;
            }
            throw $problem;
        }

        $name = $found['displayName'] ?? $this->account('lookup', ['idToken' => $found['idToken']])['users'][0]['displayName'] ?? '';

        return ['id' => $found['localId'], 'name' => $name ?: strtok($email, '@'), 'key' => $found['refreshToken']];
    }

    /** The address of this person's data, with a pass that Firebase gives for an hour. */
    private function place(array $user): string
    {
        $keys = setting('FIREBASE_KEY_URL') ?: 'https://securetoken.googleapis.com';
        [$status, $answer] = $this->call('POST', "$keys/v1/token?key=" . self::API_KEY,
            http_build_query(['grant_type' => 'refresh_token', 'refresh_token' => $user['key']]), 'application/x-www-form-urlencoded');
        if ($status !== 200) {
            throw new LoggedOut("token status $status");
        }
        $database = setting('FIREBASE_DATABASE_URL') ?: 'https://codealpha-taskmanager-default-rtdb.firebaseio.com';

        return "$database/saaz/{$answer['user_id']}/library.json?" . http_build_query(array_filter(['auth' => $answer['id_token'], 'ns' => setting('FIREBASE_DATABASE_NAME')]));
    }

    public function library(array $user): ?string
    {
        [$status, $answer] = $this->call('GET', $this->place($user));

        return $status === 200 ? $answer : throw new AccountsOffline("library status $status");
    }

    public function saveLibrary(array $user, string $json): void
    {
        [$status] = $this->call('PUT', $this->place($user), json_encode($json, JSON_THROW_ON_ERROR));
        if ($status !== 200) {
            throw new AccountsOffline("save status $status");
        }
    }

    public function reset(string $email): void
    {
        $this->account('sendOobCode', ['requestType' => 'PASSWORD_RESET', 'email' => $email]);
    }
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

    public function add(string $email, string $name, string $password): array
    {
        try {
            $this->db->prepare('INSERT INTO users (email, name, password_hash) VALUES (?, ?, ?)')
                ->execute([$email, $name, password_hash($password, PASSWORD_BCRYPT)]);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') { // the email exists
                throw new FormProblem('email', 'There is already an account with this email. Log in instead.');
            }
            throw $error;
        }

        return ['id' => $this->db->lastInsertId(), 'name' => $name, 'key' => ''];
    }

    public function find(string $email, string $password): ?array
    {
        $query = $this->db->prepare('SELECT id, name, password_hash FROM users WHERE email = ?');
        $query->execute([$email]);
        $found = $query->fetch();
        if (!$found) {
            password_hash($password, PASSWORD_BCRYPT); // so the answer takes as long as for an email that exists

            return null;
        }

        return password_verify($password, $found['password_hash']) ? ['id' => (string) $found['id'], 'name' => $found['name'], 'key' => ''] : null;
    }

    public function library(array $user): ?string
    {
        $query = $this->db->prepare('SELECT library FROM users WHERE id = ?');
        $query->execute([$user['id']]);

        return $query->fetchColumn() ?: null;
    }

    public function saveLibrary(array $user, string $json): void
    {
        $this->db->prepare('UPDATE users SET library = ? WHERE id = ?')->execute([$json, $user['id']]);
    }

    public function reset(string $email): void
    {
        throw new FormProblem('email', 'This copy of Saaz cannot send email. Ask the person who runs it.');
    }
}

/** The service with the accounts did not answer as it should. */
final class AccountsOffline extends RuntimeException
{
}

/** The key in the cookie does not work any more, for example after a new password. */
final class LoggedOut extends RuntimeException
{
}

function users(): Users
{
    return has_mysql() ? new DatabaseUsers() : new FirebaseUsers();
}

/** Returns what is wrong for each field. */
function check_account(string $email, string $name, string $password): array
{
    $errors = [];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter an email like name@example.com.';
    }
    if ($name === '' || mb_strlen($name) > 40) {
        $errors['name'] = 'Enter a name of up to 40 characters.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Use at least 8 characters.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'Use at most 72 characters.';
    }

    return $errors;
}

/** Only likes and playlists in the shape the player uses, or null. */
function clean_library(string $json): ?string
{
    $data = json_decode($json, true);
    if (!is_array($data) || !is_array($data['likes'] ?? null) || !is_array($data['playlists'] ?? null)) {
        return null;
    }
    $known = array_column(SONGS, 'id');
    $songs = fn ($list) => array_values(array_intersect($known, is_array($list) ? array_filter($list, 'is_string') : []));
    $playlists = [];
    foreach (array_slice($data['playlists'], 0, 100) as $playlist) {
        if (is_string($playlist['id'] ?? null) && preg_match('/^[a-z0-9]{1,40}$/D', $playlist['id']) && is_string($playlist['name'] ?? null)) {
            $playlists[] = ['id' => $playlist['id'], 'name' => mb_substr($playlist['name'], 0, 60), 'songs' => $songs($playlist['songs'] ?? [])];
        }
    }

    return json_encode(['likes' => $songs($data['likes']), 'playlists' => $playlists], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}
