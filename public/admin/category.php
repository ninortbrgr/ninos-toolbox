<?php
require __DIR__ . '/../../src/bootstrap.php';

$userId = (int) require_login()['id'];
$id = is_post() ? post_id('id') : query_id('id');
$category = $id ? find_own_or_404('categories', $userId, $id) : null;
$errors = [];

if (is_post() && post('action') === 'delete' && $category) {
    if (category_usage($category)) {
        flash("„{$category['name']}“ enthält noch Einträge. Verschiebe oder lösche sie zuerst.", 'bad');
    } else {
        run('DELETE FROM categories WHERE id = ? AND user_id = ?', [$category['id'], $userId]);
        flash("Kategorie „{$category['name']}“ wurde gelöscht.");
    }
    redirect('admin/');
}

if (is_post()) {
    $error = text_error(post('name'), 'einen Namen', 60);
    $existing = $error ? null : find_category_by_name($userId, post('name'));
    if ($existing && $existing['id'] !== ($category['id'] ?? null)) {
        $error = 'Diese Kategorie gibt es schon.';
    }
    if (!$error) {
        if ($category) {
            run('UPDATE categories SET name = ? WHERE id = ? AND user_id = ?', [post('name'), $category['id'], $userId]);
        } else {
            create_category($userId, post('name'));
        }
        flash('Kategorie „' . post('name') . '“ wurde gespeichert.');
        redirect('admin/');
    }
    $errors = ['name' => $error];
    http_response_code(422);
}

$title = $category ? 'Kategorie umbenennen' : 'Kategorie anlegen';
layout_start($title, 'content'); ?>
<p class="back"><a href="<?= e(url('admin/')) ?>">Zurück</a></p>
<h1><?= e($title) ?></h1>
<form method="post" class="form" action="<?= e(url('admin/category.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($category['id'] ?? '') ?>">
    <?= field('name', 'Name', is_post() ? post('name') : $category['name'] ?? '', $errors, ['maxlength' => 60, 'autofocus' => true]) ?>
    <div class="actions">
        <button class="button">Speichern</button>
        <a class="quiet" href="<?= e(url('admin/')) ?>">Abbrechen</a>
    </div>
</form>
<?php layout_end();
