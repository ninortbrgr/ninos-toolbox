<?php
require __DIR__ . '/../../src/bootstrap.php';

$userId = (int) require_login()['id'];
$id = is_post() ? post_id('id') : query_id('id');
$link = $id ? find_own_or_404('links', $userId, $id) : null;
$folders = folders($userId);
$errors = [];

if (is_post() && post('action') === 'delete' && $link) {
    delete_link($link);
    flash("„{$link['title']}“ wurde gelöscht.");
    redirect('admin/');
}

if (is_post()) {
    $target = normalize_url(post('url'));
    $folder = post_id('folder') ? find_own('folders', $userId, post_id('folder')) : null;
    $errors = array_filter([
        'title' => text_error(post('title'), 'einen Titel'),
        'url' => $target ? null : 'Bitte eine gültige Web-Adresse eingeben, z. B. https://example.com.',
        'folder' => post_id('folder') && !$folder ? 'Diesen Ordner gibt es nicht mehr.' : null,
        'category' => $folder ? null : category_choice_error($userId),
        'image' => image_error('image'),
    ]);
    if (!$errors) {
        save_with_image($link['image'] ?? null, function (?string $image) use ($userId, $link, $folder, $target) {
            $values = [
                $folder ? $folder['category_id'] : category_choice($userId),
                $folder['id'] ?? null, post('title'), $target, $image, $userId,
            ];
            if ($link) {
                run('UPDATE links SET category_id = ?, folder_id = ?, title = ?, url = ?, image = ? WHERE user_id = ? AND id = ?', [...$values, $link['id']]);
            } else {
                run('INSERT INTO links (category_id, folder_id, title, url, image, user_id) VALUES (?, ?, ?, ?, ?, ?)', $values);
            }
        });
        flash('„' . post('title') . '“ wurde gespeichert.');
        redirect('admin/');
    }
    http_response_code(422);
    $form = ['title' => post('title'), 'url' => post('url'), 'category' => post('category'), 'folder' => post('folder')];
} else {
    $form = [
        'title' => $link['title'] ?? '',
        'url' => $link['url'] ?? '',
        'category' => (string) ($link['category_id'] ?? (query_id('category') ?: '')),
        'folder' => (string) ($link['folder_id'] ?? (query_id('folder') ?: '')),
    ];
}

$title = $link ? 'Link bearbeiten' : 'Link hinzufügen';
layout_start($title, 'content'); ?>
<p class="back"><a href="<?= e(url('admin/')) ?>">Zurück</a></p>
<h1><?= e($title) ?></h1>
<form method="post" enctype="multipart/form-data" class="form" action="<?= e(url('admin/link.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($link['id'] ?? '') ?>">
    <?= field('title', 'Titel', $form['title'], $errors, ['maxlength' => 100, 'autofocus' => !$link]) ?>
    <?= field('url', 'Link', $form['url'], $errors, ['inputmode' => 'url', 'autocapitalize' => 'none', 'spellcheck' => 'false', 'placeholder' => 'https://']) ?>
    <?php if ($folders): ?>
    <div class="field">
        <label for="folder">Ordner (optional)</label>
        <select id="folder" name="folder" data-folder>
            <option value="">Kein Ordner</option>
            <?php foreach (categories($userId) as $category):
                $inCategory = array_filter($folders, fn($f) => $f['category_id'] === $category['id']);
                if ($inCategory): ?>
                <optgroup label="<?= e($category['name']) ?>">
                    <?php foreach ($inCategory as $f) {
                        echo option((string) $f['id'], $f['title'], $form['folder'], ' data-category-id="' . e($category['id']) . '"');
                    } ?>
                </optgroup>
            <?php endif; endforeach ?>
        </select>
        <?= field_error($errors, 'folder') ?>
    </div>
    <?php endif ?>
    <?= category_field(categories($userId), $form['category'], post('new_category'), $errors,
        $folders ? 'Liegt der Link in einem Ordner, gilt die Kategorie des Ordners.' : '') ?>
    <?= image_field($link['image'] ?? null, $errors) ?>
    <div class="actions">
        <button class="button">Speichern</button>
        <a class="quiet" href="<?= e(url('admin/')) ?>">Abbrechen</a>
    </div>
</form>
<?php layout_end();
