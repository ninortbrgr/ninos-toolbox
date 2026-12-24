<?php
require __DIR__ . '/../../src/bootstrap.php';

$admin = require_admin();
$errors = [];
$resetErrors = [];

if (is_post() && post('action') === 'create') {
    $errors = array_filter([
        'username' => username_error(post('username')) ?? (username_taken(post('username')) ? 'Diesen Benutzernamen gibt es schon.' : null),
        'password' => password_error(post_password('password')),
    ]);
    if (!$errors) {
        run('INSERT INTO users (username, password_hash, is_admin) VALUES (?, ?, ?)', [
            post('username'), password_hash(post_password('password'), PASSWORD_DEFAULT), post('is_admin') === '1' ? 1 : 0,
        ]);
        flash('Konto „' . post('username') . '“ wurde angelegt.');
        redirect('admin/users.php');
    }
    http_response_code(422);
} elseif (is_post()) {
    $target = run('SELECT * FROM users WHERE id = ?', [post_id('id')])->fetch()
        ?: error_page(404, 'Nicht gefunden', 'Dieses Konto gibt es nicht (mehr).');
    // Das eigene Konto ist hier tabu. So bleibt immer mindestens ein Admin übrig.
    if ($target['id'] === $admin['id']) {
        flash('Dein eigenes Konto änderst du unter „Konto“.', 'bad');
        redirect('admin/users.php');
    }
    if (post('action') === 'delete') {
        $images = user_images((int) $target['id']);
        run('DELETE FROM users WHERE id = ?', [$target['id']]);
        array_map('delete_image', $images);
        flash("Konto „{$target['username']}“ wurde gelöscht.");
        redirect('admin/users.php');
    }
    if (post('action') === 'reset') {
        $error = password_error(post_password('new_password'));
        if (!$error) {
            set_password((int) $target['id'], post_password('new_password'));
            flash("Neues Passwort für „{$target['username']}“ gesetzt.");
            redirect('admin/users.php');
        }
        $resetErrors[$target['id']] = $error;
        http_response_code(422);
    }
}

$users = sort_by_name(run('SELECT * FROM users')->fetchAll(), 'username');

layout_start('Benutzer', 'users'); ?>
<h1>Benutzer</h1>
<p class="sub">Jedes Konto hat seine eigene Toolbox. Die Links anderer Konten siehst du auch als Admin nicht.</p>
<ul class="rows boxed">
    <?php foreach ($users as $row): ?>
        <li class="user">
            <div class="row">
                <span class="row-text"><strong><?= e($row['username']) ?></strong><small><?= $row['is_admin'] ? 'Admin' : 'Benutzer' ?><?= $row['id'] === $admin['id'] ? ', das bist du' : '' ?></small></span>
                <?php if ($row['id'] !== $admin['id']): ?>
                    <span class="row-actions"><?= delete_button('admin/users.php', ['id' => $row['id']], "Konto „{$row['username']}“ mit allen Links und Bildern löschen? Das lässt sich nicht rückgängig machen.") ?></span>
                <?php endif ?>
            </div>
            <?php if ($row['id'] !== $admin['id']): ?>
                <details<?= isset($resetErrors[$row['id']]) ? ' open' : '' ?>>
                    <summary>Neues Passwort setzen</summary>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="reset">
                        <input type="hidden" name="id" value="<?= e($row['id']) ?>">
                        <input type="password" name="new_password" autocomplete="new-password" required aria-label="Neues Passwort für <?= e($row['username']) ?>">
                        <button class="button secondary">Setzen</button>
                    </form>
                    <?php if (isset($resetErrors[$row['id']])): ?><p class="error"><?= e($resetErrors[$row['id']]) ?></p><?php endif ?>
                </details>
            <?php endif ?>
        </li>
    <?php endforeach ?>
</ul>
<form method="post" class="form">
    <h2>Konto anlegen</h2>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <?= field('username', 'Benutzername', post('username'), $errors, ['autocomplete' => 'off', 'autocapitalize' => 'none']) ?>
    <?= field('password', 'Passwort', '', $errors, ['type' => 'password', 'autocomplete' => 'new-password'], 'Mindestens 10 Zeichen. Der Benutzer kann es später selbst ändern.') ?>
    <label class="check"><input type="checkbox" name="is_admin" value="1"<?= post('is_admin') === '1' ? ' checked' : '' ?>> Darf Benutzer verwalten (Admin)</label>
    <div class="actions"><button class="button">Konto anlegen</button></div>
</form>
<?php layout_end();
