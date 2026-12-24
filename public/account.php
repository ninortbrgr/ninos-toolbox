<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$errors = [];

if (is_post()) {
    $errors = array_filter([
        'current' => password_verify(post_password('current'), $user['password_hash']) ? null : 'Das aktuelle Passwort stimmt nicht.',
        'password' => password_error(post_password('password')),
    ]);
    if (!$errors) {
        set_password((int) $user['id'], post_password('password'));
        log_in(run('SELECT * FROM users WHERE id = ?', [$user['id']])->fetch());
        flash('Passwort geändert. Andere Geräte wurden abgemeldet.');
        redirect('account.php');
    }
    http_response_code(422);
}

layout_start('Konto', 'account'); ?>
<h1>Konto</h1>
<p class="sub">Angemeldet als <?= e($user['username']) ?></p>
<form method="post" class="form">
    <h2>Passwort ändern</h2>
    <?= csrf_field() ?>
    <input type="text" name="username" value="<?= e($user['username']) ?>" autocomplete="username" hidden>
    <?= field('current', 'Aktuelles Passwort', '', $errors, ['type' => 'password', 'autocomplete' => 'current-password']) ?>
    <?= field('password', 'Neues Passwort', '', $errors, ['type' => 'password', 'autocomplete' => 'new-password'], 'Mindestens 10 Zeichen.') ?>
    <div class="actions"><button class="button">Passwort ändern</button></div>
</form>
<?php layout_end();
