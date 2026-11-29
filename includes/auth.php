<?php
// Session, CSRF and escaping helpers shared by login.php, manage.php and logout.php.

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,                  // JavaScript cannot read the session cookie
        'samesite' => 'Lax',                 // cookie not sent on cross-site POSTs
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// Call at the top of any page that must be protected.
function require_login(): void
{
    start_secure_session();
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
    // Log out after 30 minutes of inactivity.
    if (isset($_SESSION['last_active']) && time() - $_SESSION['last_active'] > 1800) {
        session_unset();
        session_destroy();
        header('Location: login.php?expired=1');
        exit;
    }
    $_SESSION['last_active'] = time();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}

// Escape text for safe output into HTML.
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
