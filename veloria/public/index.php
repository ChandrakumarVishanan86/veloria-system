<?php
require __DIR__ . '/../app/bootstrap.php';

$user = current_user();
if ($user === null) {
    redirect('login.php');
}
redirect(is_admin($user) ? 'admin.php' : 'dashboard.php');
