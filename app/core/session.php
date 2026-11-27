<?php
declare(strict_types=1);

/**
 * Manajemen sesi aman: cookie HttpOnly + SameSite=Lax, strict mode,
 * regenerasi ID sesi setelah login, batas idle (30 menit), dan batas absolut (8 jam).
 */

function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    return ((int) ($_SERVER['SERVER_PORT'] ?? 80)) === 443;
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        enforce_session_timeouts();
        return;
    }

    $appCfg = app_config('app');
    $sessionName = (string) ($appCfg['session_name'] ?? 'PORTALK6SESSID');

    if (headers_sent()) {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        enforce_session_timeouts();
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_name($sessionName);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
    enforce_session_timeouts();
}

function enforce_session_timeouts(?int $now = null): void
{
    if (empty($_SESSION['user_id'])) {
        return;
    }

    $nowTs = $now ?? time();
    $appCfg = app_config('app');
    $idleLimit = (int) ($appCfg['idle_timeout'] ?? 1800);
    $absLimit = (int) ($appCfg['absolute_timeout'] ?? 28800);

    $lastActivity = (int) ($_SESSION['last_activity'] ?? $nowTs);
    $loginAt = (int) ($_SESSION['login_at'] ?? $nowTs);

    if (($nowTs - $lastActivity) > $idleLimit || ($nowTs - $loginAt) > $absLimit) {
        destroy_authenticated_session();
        start_secure_session();
        set_flash('warning', 'Sesi Anda telah berakhir demi keamanan. Silakan masuk kembali.');
        return;
    }

    $_SESSION['last_activity'] = $nowTs;
}

function regenerate_authenticated_session(int $userId): void
{
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);
    }

    $now = time();
    $_SESSION['user_id'] = $userId;
    $_SESSION['login_at'] = $now;
    $_SESSION['last_activity'] = $now;
    // Perbarui token CSRF setelah eskalasi hak sesi
    unset($_SESSION['csrf_token']);
}

function destroy_authenticated_session(): void
{
    $_SESSION = [];

    if (!headers_sent() && ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?: '',
                'secure'   => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function set_flash(string $key, mixed $value): void
{
    $_SESSION['_flash'][$key] = $value;
}

function get_flash(string $key, mixed $default = null): mixed
{
    if (!isset($_SESSION['_flash']) || !array_key_exists($key, $_SESSION['_flash'])) {
        return $default;
    }

    $val = $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);
    return $val;
}

function has_flash(string $key): bool
{
    return isset($_SESSION['_flash']) && array_key_exists($key, $_SESSION['_flash']);
}
