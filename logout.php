<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

unset(
    $_SESSION['user_id'],
    $_SESSION['user_name'],
    $_SESSION['user_email'],
    $_SESSION['user_phone']
);

set_flash('info', 'You have been logged out.');
redirect('index.php');
