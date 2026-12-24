<?php
require __DIR__ . '/../src/bootstrap.php';

if (current_user()) {
    redirect();
}
if (!has_users()) {
    redirect('setup.php');
}

$error = null;
if (is_post()) {
    $result = attempt_login(post('username'), post_password('password'));
    if (is_array($result)) {
        log_in($result);
        redirect();
    }
    $error = $result;
    http_response_code(422);
}

layout_start('Anmelden'); ?>
<form method="post" class="card">
    <h1>Toolbox</h1>
    <?= csrf_field() ?>
    <?php if ($error): ?><p class="flash bad" role="alert"><?= e($error) ?></p><?php endif ?>
    <?= field('username', 'Benutzername', post('username'), [], ['autocomplete' => 'username', 'autofocus' => true, 'autocapitalize' => 'none']) ?>
    <?= field('password', 'Passwort', '', [], ['type' => 'password', 'autocomplete' => 'current-password']) ?>
    <button class="button">Anmelden</button>
</form>
<?php layout_end();
