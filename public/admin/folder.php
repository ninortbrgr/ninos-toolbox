<?php
require __DIR__ . '/../../src/bootstrap.php';

$userId = (int) require_login()['id'];
$id = is_post() ? post_id('id') : query_id('id');
$folder = $id ? find_own_or_404('folders', $userId, $id) : null;
$errors = [];

if (is_post() && post('action') === 'delete' && $folder) {
    delete_folder($folder);
    flash("Ordner „{$folder['title']}“ wurde gelöscht.");
    redirect('admin/');
}

if (is_post()) {
    $errors = array_filter([
        'title' => text_error(post('title'), 'einen Titel'),
        'category' => category_choice_error($userId),
        'image' => image_error('image'),
    ]);
    if (!$errors) {
        save_with_image($folder['image'] ?? null, function (?string $image) use ($userId, $folder) {
            $values = [category_choice($userId), post('title'), $image, $userId];
            if ($folder) {
                run('UPDATE folders SET category_id = ?, title = ?, image = ? WHERE user_id = ? AND id = ?', [...$values, $folder['id']]);
            } else {
                run('INSERT INTO folders (category_id, title, image, user_id) VALUES (?, ?, ?, ?)', $values);
            }
        });
        flash('Ordner „' . post('title') . '“ wurde gespeichert.');
        redirect('admin/');
    }
    http_response_code(422);
}

$title = $folder ? 'Ordner bearbeiten' : 'Ordner anlegen';
layout_start($title, 'content'); ?>
<p class="back"><a href="<?= e(url('admin/')) ?>">Zurück</a></p>
<h1><?= e($title) ?></h1>
<form method="post" enctype="multipart/form-data" class="form" action="<?= e(url('admin/folder.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($folder['id'] ?? '') ?>">
    <?= field('title', 'Titel', is_post() ? post('title') : $folder['title'] ?? '', $errors, ['maxlength' => 100, 'autofocus' => !$folder]) ?>
    <?= category_field(categories($userId), is_post() ? post('category') : (string) ($folder['category_id'] ?? ''), post('new_category'), $errors,
        $folder ? 'Die Links im Ordner wechseln mit.' : '') ?>
    <?= image_field($folder['image'] ?? null, $errors) ?>
    <div class="actions">
        <button class="button">Speichern</button>
        <a class="quiet" href="<?= e(url('admin/')) ?>">Abbrechen</a>
    </div>
</form>
<?php layout_end();
