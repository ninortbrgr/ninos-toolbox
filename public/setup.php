<?php
// Legt das erste Konto an. Sobald ein Konto existiert, ist diese Seite gesperrt.
require __DIR__ . '/../src/bootstrap.php';

if (has_users()) {
    redirect('login.php');
}

$errors = [];
if (is_post()) {
    $errors = array_filter([
        'username' => username_error(post('username')),
        'password' => password_error(post_password('password')),
    ]);
    if (!$errors) {
        $created = run(
            'INSERT INTO users (username, password_hash, is_admin) SELECT ?, ?, 1 WHERE NOT EXISTS (SELECT 1 FROM users)',
            [post('username'), password_hash(post_password('password'), PASSWORD_DEFAULT)]
        )->rowCount();
        if ($created) {
            log_in(run('SELECT * FROM users WHERE username = ?', [post('username')])->fetch());
        }
        redirect();
    }
    http_response_code(422);
}

layout_start('Einrichten'); ?>
<form method="post" class="card">
    <h1>Toolbox einrichten</h1>
    <p>Lege das erste Konto an. Es kann später weitere Benutzer hinzufügen.</p>
    <?= csrf_field() ?>
    <?= field('username', 'Benutzername', post('username'), $errors, ['autocomplete' => 'username', 'autofocus' => true, 'autocapitalize' => 'none']) ?>
    <?= field('password', 'Passwort', '', $errors, ['type' => 'password', 'autocomplete' => 'new-password'], 'Mindestens 10 Zeichen.') ?>
    <button class="button">Konto anlegen</button>
</form>
<?php layout_end();
