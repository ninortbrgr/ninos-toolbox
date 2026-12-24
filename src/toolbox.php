<?php
declare(strict_types=1);

// Jede Funktion hier verlangt die Konto-ID und fragt nur Zeilen dieses Kontos ab.

function categories(int $userId): array
{
    return sort_by_name(run('SELECT * FROM categories WHERE user_id = ?', [$userId])->fetchAll(), 'name');
}

function folders(int $userId): array
{
    return sort_by_name(run('SELECT * FROM folders WHERE user_id = ?', [$userId])->fetchAll(), 'title');
}

function links(int $userId): array
{
    return sort_by_name(run('SELECT * FROM links WHERE user_id = ?', [$userId])->fetchAll(), 'title');
}

/** @param 'categories'|'folders'|'links' $table */
function find_own(string $table, int $userId, int $id): ?array
{
    return run("SELECT * FROM $table WHERE id = ? AND user_id = ?", [$id, $userId])->fetch() ?: null;
}

function find_own_or_404(string $table, int $userId, int $id): array
{
    return find_own($table, $userId, $id)
        ?? error_page(404, 'Nicht gefunden', 'Diesen Eintrag gibt es nicht (mehr).');
}

/** Kategorien mit ihren Ordnern (inkl. Links) und den Links ohne Ordner. */
function toolbox_tree(int $userId): array
{
    $inFolder = $loose = $foldersBy = [];
    foreach (links($userId) as $link) {
        if ($link['folder_id']) {
            $inFolder[$link['folder_id']][] = $link;
        } else {
            $loose[$link['category_id']][] = $link;
        }
    }
    foreach (folders($userId) as $folder) {
        $foldersBy[$folder['category_id']][] = $folder + ['links' => $inFolder[$folder['id']] ?? []];
    }
    return array_map(fn($category) => $category + [
        'folders' => $foldersBy[$category['id']] ?? [],
        'links' => $loose[$category['id']] ?? [],
    ], categories($userId));
}

function find_category_by_name(int $userId, string $name): ?array
{
    return run('SELECT * FROM categories WHERE user_id = ? AND name = ?', [$userId, $name])->fetch() ?: null;
}

/** Prüft die Kategorie-Auswahl (vorhandene oder neue). Rückgabe: Fehlermeldung oder null. */
function category_choice_error(int $userId): ?string
{
    if (post('category') === 'new') {
        return text_error(post('new_category'), 'einen Namen für die neue Kategorie', 60);
    }
    return find_own('categories', $userId, post_id('category')) ? null : 'Bitte eine Kategorie wählen.';
}

/** Liefert die gewählte Kategorie und legt eine neue bei Bedarf an. */
function category_choice(int $userId): int
{
    if (post('category') !== 'new') {
        return post_id('category');
    }
    $existing = find_category_by_name($userId, post('new_category'));
    return $existing ? (int) $existing['id'] : create_category($userId, post('new_category'));
}

function create_category(int $userId, string $name): int
{
    run('INSERT INTO categories (user_id, name) VALUES (?, ?)', [$userId, $name]);
    return (int) db()->lastInsertId();
}

function delete_link(array $link): void
{
    run('DELETE FROM links WHERE id = ? AND user_id = ?', [$link['id'], $link['user_id']]);
    delete_image($link['image']);
}

/** Löscht nur den Ordner; seine Links bleiben direkt in der Kategorie. */
function delete_folder(array $folder): void
{
    transaction(function () use ($folder) {
        run('UPDATE links SET folder_id = NULL WHERE folder_id = ? AND user_id = ?', [$folder['id'], $folder['user_id']]);
        run('DELETE FROM folders WHERE id = ? AND user_id = ?', [$folder['id'], $folder['user_id']]);
    });
    delete_image($folder['image']);
}

function category_usage(array $category): int
{
    return (int) run(
        'SELECT (SELECT COUNT(*) FROM links WHERE user_id = :u AND category_id = :c)
              + (SELECT COUNT(*) FROM folders WHERE user_id = :u AND category_id = :c)',
        ['u' => $category['user_id'], 'c' => $category['id']]
    )->fetchColumn();
}

function user_images(int $userId): array
{
    return run(
        'SELECT image FROM links WHERE user_id = :u AND image IS NOT NULL
         UNION ALL SELECT image FROM folders WHERE user_id = :u AND image IS NOT NULL',
        ['u' => $userId]
    )->fetchAll(PDO::FETCH_COLUMN);
}
