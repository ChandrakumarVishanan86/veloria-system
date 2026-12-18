<?php
/**
 * Creates a user or admin account from the command line.
 *
 * Usage (from the veloria folder):
 *   php scripts/create_admin.php "Your Name" you@example.com "a-strong-password" [admin|member]
 */

require __DIR__ . '/../app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit("Run this script from the command line.\n");
}

[, $name, $email, $password, $role] = array_pad($argv, 5, null);
$role = $role === 'member' ? 'member' : 'admin';

if (!$name || !$email || !$password) {
    fwrite(STDERR, "Usage: php scripts/create_admin.php \"Your Name\" you@example.com \"password\" [admin|member]\n");
    exit(1);
}

$email = mb_strtolower(trim($email));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Invalid email address.\n");
    exit(1);
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.\n");
    exit(1);
}
if (fetch_one('SELECT id FROM users WHERE email = ?', [$email])) {
    fwrite(STDERR, "A user with that email already exists.\n");
    exit(1);
}

q('INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)', [
    trim($name),
    $email,
    password_hash($password, PASSWORD_DEFAULT),
    $role,
    'active',
]);
$userId = (int) db()->lastInsertId();

add_notification($userId, 'Welcome to Veloria', 'Your ' . $role . ' account is ready. Explore projects and analytics.', 'success');
log_activity($userId, 'Account created', 'CLI script (' . $role . ')');

$portal = $role === 'admin' ? 'public/admin-login.php' : 'public/login.php';
echo ucfirst($role) . " account created for {$email}. You can now sign in at {$portal}\n";
