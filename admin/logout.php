<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

unset(
    $_SESSION['admin_id'],
    $_SESSION['admin_name'],
    $_SESSION['admin_email']
);

set_flash('info', 'You have been signed out of the admin panel.');
redirect('admin/login.php');
