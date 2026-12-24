<?php
require __DIR__ . '/../src/bootstrap.php';

if (is_post()) {
    log_out();
}
redirect('login.php');
