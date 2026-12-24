<?php
declare(strict_types=1);

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Pfad zur Installation, damit die App auch in einem Unterordner läuft. */
function base_path(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    return rtrim(preg_replace('~/admin$~', '', $dir), '/') . '/';
}

function url(string $path = '', array $query = []): string
{
    return base_path() . $path . ($query ? '?' . http_build_query($query) : '');
}

function asset(string $path): string
{
    return url('assets/' . $path, ['v' => filemtime(dirname(__DIR__) . '/public/assets/' . $path)]);
}

function redirect(string $path = '', array $query = []): never
{
    header('Location: ' . url($path, $query), true, 303);
    exit;
}

/** Textfeld aus dem Formular; alles, was kein Text ist, zählt als leer. */
function post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
}

function post_id(string $key): int
{
    return (int) post($key);
}

function query_id(string $key): int
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? (int) $value : 0;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/** Prüft ein Pflichtfeld und gibt die Fehlermeldung oder null zurück. */
function text_error(string $value, string $label, int $max = 100): ?string
{
    return match (true) {
        $value === '' => "Bitte $label eingeben.",
        mb_strlen($value) > $max => "Bitte höchstens $max Zeichen eingeben.",
        default => null,
    };
}

/** Ergänzt fehlendes https:// und lässt nur Web-Adressen zu (kein javascript: o. Ä.). */
function normalize_url(string $input): ?string
{
    if ($input === '' || strlen($input) > 2000 || preg_match('/[\s\x00-\x1f\x7f]/', $input)) {
        return null;
    }
    if (!preg_match('~^[a-z][a-z0-9+.-]*://~i', $input)) {
        // "javascript:..." und "mailto:..." ablehnen, "localhost:8080" erlauben.
        if (preg_match('~^[^/?#]*:(?!\d+(?:[/?#]|$))~', $input)) {
            return null;
        }
        $input = 'https://' . $input;
    }
    $parts = parse_url($input);
    $valid = $parts !== false
        && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
        && ($parts['host'] ?? '') !== '';
    return $valid ? $input : null;
}

function sort_by_name(array $rows, string $key): array
{
    $collator = class_exists('Collator') ? new Collator('de_DE') : null;
    usort($rows, fn($a, $b) => $collator
        ? $collator->compare($a[$key], $b[$key])
        : strnatcasecmp($a[$key], $b[$key]));
    return $rows;
}

function plural(int $n, string $one, string $many): string
{
    return $n . ' ' . ($n === 1 ? $one : $many);
}
