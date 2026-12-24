<?php
// Liefert ein hochgeladenes Bild aus, aber nur an das Konto, dem es gehört.
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
session_write_close();

$name = is_string($_GET['f'] ?? null) ? $_GET['f'] : '';
$path = UPLOAD_DIR . '/' . $name;
if (!in_array($name, user_images((int) $user['id']), true) || !is_file($path)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . array_flip(IMAGE_TYPES)[pathinfo($name, PATHINFO_EXTENSION)]);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=86400');
header_remove('Pragma');
header_remove('Expires');
readfile($path);
