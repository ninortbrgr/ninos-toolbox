<?php
declare(strict_types=1);

const LOGIN_WINDOW = 15 * 60;
const LOGIN_MAX_PER_USER = 5;
const LOGIN_MAX_PER_IP = 30;

function start_session(): void
{
    $https = ($_SERVER['HTTPS'] ?? 'off') !== 'off' && ($_SERVER['HTTPS'] ?? '') !== ''
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('toolbox');
    session_start([
        'save_path' => SESSION_DIR,
        'use_strict_mode' => 1,
        'gc_maxlifetime' => SESSION_LIFETIME,
        'gc_probability' => 1,
        'gc_divisor' => 100,
        'cookie_lifetime' => SESSION_LIFETIME,
        'cookie_path' => base_path(),
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => $https,
    ]);
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function check_csrf(): void
{
    if (hash_equals($_SESSION['csrf'] ?? '', post('csrf')) && post('csrf') !== '') {
        return;
    }
    // Überschreitet ein Upload post_max_size, verwirft PHP das ganze Formular.
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        error_page(413, 'Die Datei ist zu groß', 'Geh zurück und wähle ein kleineres Bild.');
    }
    error_page(403, 'Das Formular ist abgelaufen', 'Lade die Seite neu und versuch es noch einmal.');
}

function has_users(): bool
{
    return (bool) run('SELECT EXISTS (SELECT 1 FROM users)')->fetchColumn();
}

function log_in(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['password_mark'] = password_mark($user);
}

/** Ändert sich mit dem Passwort und beendet damit alle älteren Sitzungen. */
function password_mark(array $user): string
{
    return hash('sha256', $user['password_hash']);
}

function log_out(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $row = run('SELECT * FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch();
            if ($row && hash_equals(password_mark($row), $_SESSION['password_mark'] ?? '')) {
                $user = $row;
            }
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect(has_users() ? 'login.php' : 'setup.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if (!$user['is_admin']) {
        error_page(403, 'Kein Zugriff', 'Diese Seite ist nur für Administratoren.');
    }
    return $user;
}

/** Gibt das Konto zurück, sonst eine Fehlermeldung. */
function attempt_login(string $username, string $password): array|string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    run('DELETE FROM login_failures WHERE at < ?', [time() - LOGIN_WINDOW]);
    $failures = run(
        'SELECT COUNT(*) AS by_ip, COALESCE(SUM(username = ?), 0) AS by_user FROM login_failures WHERE ip = ?',
        [$username, $ip]
    )->fetch();
    if ($failures['by_user'] >= LOGIN_MAX_PER_USER || $failures['by_ip'] >= LOGIN_MAX_PER_IP) {
        return 'Zu viele Fehlversuche. Bitte warte 15 Minuten.';
    }

    $user = run('SELECT * FROM users WHERE username = ?', [$username])->fetch();
    // Auch ohne Treffer rechnen, damit die Antwortzeit keine Benutzernamen verrät.
    $hash = $user['password_hash'] ?? password_hash('platzhalter', PASSWORD_DEFAULT);
    if (!password_verify($password, $hash) || !$user) {
        run('INSERT INTO login_failures (ip, username, at) VALUES (?, ?, ?)', [$ip, mb_substr($username, 0, 100), time()]);
        return 'Benutzername oder Passwort stimmt nicht.';
    }
    run('DELETE FROM login_failures WHERE ip = ? AND username = ?', [$ip, $username]);
    return $user;
}

/** Passwörter werden nicht getrimmt, deshalb nicht über post(). */
function post_password(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function password_error(string $password): ?string
{
    return match (true) {
        mb_strlen($password) < 10 => 'Das Passwort braucht mindestens 10 Zeichen.',
        strlen($password) > 72 => 'Das Passwort ist zu lang (höchstens 72 Zeichen).',
        default => null,
    };
}

function username_error(string $username): ?string
{
    return preg_match('/^[\p{L}\p{N}._@-]{2,60}$/u', $username)
        ? null
        : 'Erlaubt sind 2 bis 60 Buchstaben, Ziffern und . _ - @ ohne Leerzeichen.';
}

function username_taken(string $username): bool
{
    return (bool) run('SELECT 1 FROM users WHERE username = ?', [$username])->fetchColumn();
}

function set_password(int $userId, string $password): void
{
    run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $userId]);
}
