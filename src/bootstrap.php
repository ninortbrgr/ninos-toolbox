<?php
declare(strict_types=1);

define('DATA_DIR', getenv('TOOLBOX_DATA') ?: dirname(__DIR__) . '/data');
const UPLOAD_DIR = DATA_DIR . '/uploads';
const SESSION_DIR = DATA_DIR . '/sessions';
const SESSION_LIFETIME = 30 * 24 * 3600;

foreach ([DATA_DIR, UPLOAD_DIR, SESSION_DIR] as $dir) {
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        http_response_code(500);
        exit('Der Ordner "data" kann nicht angelegt werden. Bitte Schreibrechte prüfen.');
    }
}

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/toolbox.php';
require __DIR__ . '/images.php';
require __DIR__ . '/views.php';

header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

start_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
}
