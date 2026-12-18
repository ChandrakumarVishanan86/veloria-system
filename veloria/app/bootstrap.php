<?php
/**
 * Veloria bootstrap: configuration, secure session, security headers and shared helpers.
 * Every public page starts with: require __DIR__ . '/../app/bootstrap.php';
 */

define('APP_ROOT', dirname(__DIR__));

$GLOBALS['APP_CONFIG'] = require APP_ROOT . '/app/config.php';

function config(string $key, mixed $default = null): mixed
{
    return $GLOBALS['APP_CONFIG'][$key] ?? $default;
}

date_default_timezone_set((string) config('timezone', 'UTC'));
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

function is_https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

if (PHP_SAPI !== 'cli') {
    if (session_status() === PHP_SESSION_NONE) {
        session_name('veloria_sid');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => is_https(),
        ]);
        session_start();
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; "
        . "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com data:; "
        . "img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'"
    );
}

/** Escape any value for HTML output. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Folder the site is served from, e.g. "/veloria/public" under WAMP or "" at vhost root. */
function base_path(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return ($dir === '.' || $dir === '') ? '' : $dir;
}

function url(string $path): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/** Safe redirect compatible with PHP 8.0+. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Stops POST requests that do not carry the session's CSRF token. */
function require_post_csrf(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        render_error_page('Form expired', 'Your session expired or the form was already used. Refresh the page and try again.', 419);
        exit;
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $items;
}

require_once APP_ROOT . '/app/db.php';
require_once APP_ROOT . '/app/auth.php';
require_once APP_ROOT . '/app/data.php';
require_once APP_ROOT . '/app/layout.php';

set_exception_handler(static function (Throwable $e): void {
    error_log('[Veloria] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
    if ($e instanceof RuntimeException && $e->getMessage() === 'DB_UNAVAILABLE') {
        render_error_page('Database unavailable', 'We could not reach MySQL. Start MySQL in WAMP/XAMPP and check app/config.php.', 503);
        return;
    }
    render_error_page(
        'Something went wrong',
        config('debug') ? $e->getMessage() : 'An unexpected error occurred. It has been logged.',
        500
    );
});
