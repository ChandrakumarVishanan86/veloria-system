<?php
/**
 * Authentication: password_verify sign-in, self-registration, role-scoped portals,
 * PHP session rotation, remember-me tokens, suspension checks and throttling.
 */

const REMEMBER_COOKIE = 'veloria_remember';

function find_user(int $id): ?array
{
    return fetch_one(
        'SELECT id, name, email, role, status, job_title, phone, created_at, last_login_at
         FROM users WHERE id = ?',
        [$id]
    );
}

function is_admin(?array $user): bool
{
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

/** Returns the signed-in active user (without password hash) or null. Cached per request. */
function current_user(): ?array
{
    static $resolved = false;
    static $user = null;

    if ($resolved) {
        return $user;
    }
    $resolved = true;

    if (!empty($_SESSION['uid'])) {
        $candidate = find_user((int) $_SESSION['uid']);
        if ($candidate === null || ($candidate['status'] ?? 'active') !== 'active') {
            unset($_SESSION['uid']);
            clear_remember_cookie();
        } else {
            $user = $candidate;
        }
    } elseif (!empty($_COOKIE[REMEMBER_COOKIE])) {
        $candidate = restore_from_remember_cookie();
        if ($candidate !== null && ($candidate['status'] ?? 'active') === 'active') {
            $user = $candidate;
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        redirect('login.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = current_user();
    if ($user === null) {
        redirect('admin-login.php');
    }
    if (!is_admin($user)) {
        render_error_page(
            'Admin access required',
            'Your account does not have permission to view this page. Sign in with an administrator account.',
            403
        );
        exit;
    }
    return $user;
}

/** Rotates the session ID and stores the user id. Call after a successful sign-in or signup. */
function establish_session(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $userId;
    unset($_SESSION['_csrf']);
}

/**
 * Signs a user in with password_verify.
 * When $requiredRole is provided ('admin' or 'member'), restricts sign-in to that role portal.
 * Returns an error message string, or null on success.
 */
function attempt_login(string $email, string $password, bool $remember, ?string $requiredRole = null): ?string
{
    $throttleKey = $requiredRole === 'admin' ? 'throttle_admin' : 'throttle_user';
    $throttle = $_SESSION[$throttleKey] ?? ['count' => 0, 'until' => 0];
    if (time() < (int) $throttle['until']) {
        $minutes = (int) ceil(($throttle['until'] - time()) / 60);
        return "Too many attempts. Try again in {$minutes} minute(s).";
    }

    $normalizedEmail = mb_strtolower(trim($email));
    $user = fetch_one(
        'SELECT id, name, email, role, status, password_hash FROM users WHERE email = ? LIMIT 1',
        [$normalizedEmail]
    );

    // Verify against a dummy hash when the account does not exist, avoiding timing leaks.
    static $dummyHash = null;
    $dummyHash ??= password_hash('veloria-timing-guard', PASSWORD_DEFAULT);

    $valid = password_verify($password, $user['password_hash'] ?? $dummyHash);

    if ($user === null || !$valid) {
        $throttle['count'] = (int) $throttle['count'] + 1;
        if ($throttle['count'] >= (int) config('max_attempts', 5)) {
            $throttle = ['count' => 0, 'until' => time() + (int) config('lockout_minutes', 15) * 60];
        }
        $_SESSION[$throttleKey] = $throttle;
        return 'Email or password is incorrect.';
    }

    if (($user['status'] ?? 'active') !== 'active') {
        return 'This account has been suspended. Contact an administrator for help.';
    }

    if ($requiredRole === 'admin' && $user['role'] !== 'admin') {
        $throttle['count'] = (int) $throttle['count'] + 1;
        if ($throttle['count'] >= (int) config('max_attempts', 5)) {
            $throttle = ['count' => 0, 'until' => time() + (int) config('lockout_minutes', 15) * 60];
        }
        $_SESSION[$throttleKey] = $throttle;
        log_activity((int) $user['id'], 'Blocked admin login attempt', 'Non-admin account');
        return 'This account does not have administrator access. Please use User Sign In.';
    }

    if ($requiredRole === 'member' && $user['role'] === 'admin') {
        return 'Administrator accounts must sign in through the Admin Portal.';
    }

    unset($_SESSION[$throttleKey]);

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
    establish_session((int) $user['id']);

    if ($remember) {
        issue_remember_token((int) $user['id']);
    }

    log_activity(
        (int) $user['id'],
        $user['role'] === 'admin' ? 'Admin signed in' : 'Signed in',
        $requiredRole === 'admin' ? 'Admin portal session' : 'Web session'
    );
    return null;
}

/**
 * Registers a new standard member account (never grants admin role publicly).
 * Returns [userId, errors].
 */
function register_user(string $name, string $email, string $password, string $confirm, string $jobTitle = ''): array
{
    $name = trim($name);
    $email = mb_strtolower(trim($email));
    $jobTitle = trim($jobTitle);
    $errors = [];

    if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors['name'] = 'Enter your full name (2 to 120 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif (fetch_one('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]) !== null) {
        $errors['email'] = 'An account with this email already exists.';
    }
    if (mb_strlen($jobTitle) > 120) {
        $errors['job_title'] = 'Role or title must be 120 characters or fewer.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Include at least one letter and one number.';
    }
    if (!hash_equals($password, $confirm)) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if ($errors !== []) {
        return [null, $errors];
    }

    q(
        'INSERT INTO users (name, email, password_hash, role, status, job_title, last_login_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())',
        [$name, $email, password_hash($password, PASSWORD_DEFAULT), 'member', 'active', $jobTitle]
    );
    $userId = (int) db()->lastInsertId();

    establish_session($userId);
    add_notification(
        $userId,
        'Welcome to Veloria!',
        'Your account is ready. Create your first project or explore the dashboard.',
        'success'
    );
    log_activity($userId, 'Account created', 'Self-service registration');
    notify_admins('New user registered', $name . ' (' . $email . ') created a member account.', 'info');

    return [$userId, []];
}

/**
 * Remember-me uses a selector:validator pair. Only a SHA-256 hash of the validator is stored in the database.
 */
function issue_remember_token(int $userId): void
{
    $days = (int) config('remember_days', 30);
    $selector = bin2hex(random_bytes(12));   // 24 hex chars
    $validator = bin2hex(random_bytes(32));  // 64 hex chars

    q('INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)', [
        $userId,
        $selector,
        hash('sha256', $validator),
        date('Y-m-d H:i:s', time() + $days * 86400),
    ]);

    setcookie(REMEMBER_COOKIE, $selector . ':' . $validator, [
        'expires'  => time() + $days * 86400,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => is_https(),
    ]);
}

function restore_from_remember_cookie(): ?array
{
    $parts = explode(':', (string) $_COOKIE[REMEMBER_COOKIE], 2);
    if (count($parts) !== 2 || !preg_match('/^[a-f0-9]{24}$/', $parts[0]) || !preg_match('/^[a-f0-9]{64}$/', $parts[1])) {
        clear_remember_cookie();
        return null;
    }

    [$selector, $validator] = $parts;
    $row = fetch_one(
        'SELECT id, user_id, token_hash FROM remember_tokens WHERE selector = ? AND expires_at > NOW()',
        [$selector]
    );

    if ($row === null || !hash_equals($row['token_hash'], hash('sha256', $validator))) {
        clear_remember_cookie();
        return null;
    }

    $user = find_user((int) $row['user_id']);
    q('DELETE FROM remember_tokens WHERE id = ?', [$row['id']]); // one-time use: rotate on every visit
    if ($user === null || ($user['status'] ?? 'active') !== 'active') {
        clear_remember_cookie();
        return null;
    }

    q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
    establish_session((int) $user['id']);
    issue_remember_token((int) $user['id']);
    log_activity((int) $user['id'], 'Signed in', 'Remember-me session restored');
    return $user;
}

function count_active_sessions(int $userId): int
{
    return (int) scalar(
        'SELECT COUNT(*) FROM remember_tokens WHERE user_id = ? AND expires_at > NOW()',
        [$userId]
    );
}

function revoke_user_tokens(int $userId): void
{
    q('DELETE FROM remember_tokens WHERE user_id = ?', [$userId]);
}

function clear_remember_cookie(): void
{
    unset($_COOKIE[REMEMBER_COOKIE]);
    setcookie(REMEMBER_COOKIE, '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => is_https(),
    ]);
}

function logout_user(): void
{
    if (!empty($_COOKIE[REMEMBER_COOKIE])) {
        $parts = explode(':', (string) $_COOKIE[REMEMBER_COOKIE], 2);
        if (!empty($parts[0])) {
            q('DELETE FROM remember_tokens WHERE selector = ?', [$parts[0]]);
        }
        clear_remember_cookie();
    }

    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => $params['secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_destroy();
}
