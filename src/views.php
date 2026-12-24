<?php
declare(strict_types=1);

/** $active: "toolbox" zeigt nur Suche und Admin-Knopf, alles andere das Menü des Admin Interface. */
function layout_start(string $title, string $active = ''): void
{
    $user = current_user();
    $nav = ['content' => ['Inhalte', 'admin/']];
    if ($user && $user['is_admin']) {
        $nav['users'] = ['Benutzer', 'admin/users.php'];
    }
    $nav['account'] = ['Konto', 'account.php'];
    ?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#000000">
    <title><?= e($title === 'Toolbox' ? $title : "$title – Toolbox") ?></title>
    <link rel="icon" href="<?= e(asset('icon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
    <script src="<?= e(asset('app.js')) ?>"></script>
</head>
<body>
<?php if ($user && $active === 'toolbox'): ?>
<header class="bar">
    <div class="search" data-search-box hidden>
        <label class="visually-hidden" for="search">Links durchsuchen</label>
        <input id="search" type="search" placeholder="Suchen" autocomplete="off" spellcheck="false">
    </div>
    <a class="pill" href="<?= e(url('admin/')) ?>">Admin Interface</a>
</header>
<?php elseif ($user): ?>
<header class="bar">
    <a class="to-toolbox" href="<?= e(url()) ?>">Zur Toolbox</a>
    <nav aria-label="Admin Interface">
        <?php foreach ($nav as $key => [$label, $path]): ?>
            <a href="<?= e(url($path)) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach ?>
        <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button>Abmelden</button></form>
    </nav>
</header>
<?php endif ?>
<main class="<?= !$user ? 'gate' : ($active === 'toolbox' ? 'toolbox' : 'admin') ?>">
    <?php foreach (take_flashes() as [$type, $message]): ?>
        <p class="flash <?= e($type) ?>" role="status"><?= e($message) ?></p>
    <?php endforeach;
}

function layout_end(): void
{
    echo "</main>\n</body>\n</html>\n";
}

function error_page(int $status, string $title, string $text): never
{
    http_response_code($status);
    layout_start($title);
    echo '<h1>' . e($title) . '</h1><p>' . e($text) . '</p>'
        . '<p><a class="button" href="' . e(url()) . '">Zur Toolbox</a></p>';
    layout_end();
    exit;
}

function image_url(string $name): string
{
    return url('image.php', ['f' => $name]);
}

/** Eigenes Bild oder, wenn keines da ist, der Anfangsbuchstabe auf einer Farbe. */
function icon(array $entry): string
{
    if ($entry['image']) {
        return '<img class="icon" src="' . e(image_url($entry['image'])) . '" alt="" loading="lazy">';
    }
    $tone = crc32($entry['title']) % 6;
    return '<span class="icon tone-' . $tone . '" aria-hidden="true">'
        . e(mb_strtoupper(mb_substr($entry['title'], 0, 1))) . '</span>';
}

function folder_icon(array $folder): string
{
    if ($folder['image']) {
        return icon($folder);
    }
    return '<span class="icon stack" aria-hidden="true">'
        . implode('', array_map('icon', array_slice($folder['links'], 0, 4))) . '</span>';
}

function link_host(string $url): string
{
    return preg_replace('/^www\./i', '', parse_url($url, PHP_URL_HOST) ?: $url);
}

/** Link als App-Symbol. Links aus Ordnern ($folder) sind versteckt; Suche und Ordnerfenster nutzen sie. */
function link_app(array $link, ?array $folder = null): string
{
    $host = link_host($link['url']);
    return '<li data-search="' . e("{$link['title']} $host") . '"'
        . ($folder ? ' data-in-folder="' . e($folder['id']) . '" hidden' : ' data-reveal') . '>'
        . '<a class="app" href="' . e($link['url']) . '" target="_blank" rel="noopener noreferrer" title="' . e("{$link['title']} – $host") . '">'
        . icon($link) . '<span class="app-name">' . e($link['title']) . '</span>'
        . ($folder ? '<small>in ' . e($folder['title']) . '</small>' : '') . '</a></li>';
}

function folder_app(array $folder): string
{
    return '<li data-search="' . e($folder['title']) . '" data-reveal>'
        . '<a class="app" href="' . e(url('', ['folder' => $folder['id']])) . '" data-folder-id="' . e($folder['id']) . '">'
        . folder_icon($folder) . '<span class="app-name">' . e($folder['title']) . '</span></a></li>';
}

function field_error(array $errors, string $name): string
{
    return isset($errors[$name])
        ? '<p class="error" id="' . e($name) . '-error">' . e($errors[$name]) . '</p>'
        : '';
}

/** Beschriftetes Eingabefeld samt Fehlermeldung. */
function field(string $name, string $label, string $value, array $errors, array $attributes = [], string $hint = ''): string
{
    $attributes += ['type' => 'text', 'required' => true];
    if (isset($errors[$name])) {
        $attributes += ['aria-invalid' => 'true', 'aria-describedby' => "$name-error"];
    } elseif ($hint !== '') {
        $attributes += ['aria-describedby' => "$name-hint"];
    }
    $html = '';
    foreach ($attributes as $key => $attribute) {
        $html .= $attribute === true ? " $key" : ($attribute === false ? '' : " $key=\"" . e($attribute) . '"');
    }
    return '<div class="field"><label for="' . e($name) . '">' . e($label) . '</label>'
        . '<input id="' . e($name) . '" name="' . e($name) . '" value="' . e($value) . '"' . $html . '>'
        . ($hint !== '' ? '<p class="hint" id="' . e($name) . '-hint">' . e($hint) . '</p>' : '')
        . field_error($errors, $name) . '</div>';
}

function category_field(array $categories, string $selected, string $newName, array $errors, string $hint = ''): string
{
    if (!$categories) {
        $selected = 'new';
    }
    $html = '<div class="field"><label for="category">Kategorie</label>'
        . '<select id="category" name="category" required data-category>';
    if ($selected === '') {
        $html .= '<option value="">Bitte wählen</option>';
    }
    foreach ($categories as $category) {
        $html .= option((string) $category['id'], $category['name'], $selected);
    }
    $html .= option('new', 'Neue Kategorie …', $selected) . '</select>';
    $html .= $hint !== '' ? '<p class="hint">' . e($hint) . '</p>' : '';
    $html .= '<div class="new-category" data-new-category><label for="new_category">Name der neuen Kategorie</label>'
        . '<input id="new_category" name="new_category" maxlength="60" value="' . e($newName) . '"></div>';
    return $html . field_error($errors, 'category') . '</div>';
}

function option(string $value, string $label, string $selected, string $extra = ''): string
{
    return '<option value="' . e($value) . '"' . ($value === $selected ? ' selected' : '') . $extra . '>' . e($label) . '</option>';
}

function image_field(?string $current, array $errors): string
{
    $html = '<div class="field"><label for="image">Bild (optional)</label>';
    if ($current) {
        $html .= '<div class="current-image"><img class="icon" src="' . e(image_url($current)) . '" alt="Aktuelles Bild">'
            . '<label class="check"><input type="checkbox" name="remove_image" value="1"> Bild entfernen</label></div>';
    }
    return $html . '<input id="image" name="image" type="file" accept="image/png,image/jpeg,image/webp,image/gif">'
        . '<p class="hint">PNG, JPG, WebP oder GIF, höchstens 2 MB. Ohne Bild erscheint der Anfangsbuchstabe.</p>'
        . field_error($errors, 'image') . '</div>';
}

/** Löschen-Knopf als eigenes Formular, mit Rückfrage im Browser. */
function delete_button(string $path, array $fields, string $question, string $label = 'Löschen'): string
{
    $html = '<form method="post" action="' . e(url($path)) . '" data-confirm="' . e($question) . '">' . csrf_field()
        . '<input type="hidden" name="action" value="delete">';
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
    }
    return $html . '<button class="quiet danger">' . e($label) . '</button></form>';
}
