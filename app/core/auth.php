<?php
declare(strict_types=1);

/**
 * Layanan autentikasi inti, proteksi rute, manajemen cookie "Ingat saya",
 * dan penanganan logout aman.
 */

// Hash dummy bcrypt valid untuk menyamakan waktu eksekusi ketika email tidak terdaftar
const PORTAL_DUMMY_BCRYPT_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

/**
 * Memproses percobaan login dengan validasi rate-limit, verifikasi bcrypt konstan,
 * upgrade hash otomatis (`password_needs_rehash`), dan regenerasi sesi.
 *
 * @return array{ok: bool, message: string, retry_after_sec?: int}
 */
function attempt_login(string $email, string $password, bool $remember = false, ?string $ip = null): array
{
    $normalizedEmail = mb_strtolower(trim($email), 'UTF-8');
    $clientIp = $ip ?? client_ip();

    $window = LoginAttemptModel::evaluateWindow($normalizedEmail, $clientIp);
    if ($window['blocked']) {
        $minutes = max(1, (int) ceil($window['retry_after_sec'] / 60));
        return [
            'ok'              => false,
            'message'         => "Terlalu banyak percobaan masuk yang gagal. Silakan coba lagi dalam sekitar {$minutes} menit.",
            'retry_after_sec' => $window['retry_after_sec'],
        ];
    }

    $user = UserModel::findByEmail($normalizedEmail);
    $hashToVerify = is_array($user) ? (string) $user['password_hash'] : PORTAL_DUMMY_BCRYPT_HASH;
    $passwordMatches = password_verify($password, $hashToVerify);

    if (!is_array($user) || !$passwordMatches || ((int) $user['is_active']) !== 1) {
        LoginAttemptModel::recordFailure($normalizedEmail, $clientIp);
        return [
            'ok'      => false,
            'message' => 'Alamat email atau kata sandi yang Anda masukkan tidak sesuai.',
        ];
    }

    if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
        $upgradedHash = password_hash($password, PASSWORD_DEFAULT);
        UserModel::updatePasswordHash((int) $user['id'], $upgradedHash);
    }

    $userId = (int) $user['id'];
    regenerate_authenticated_session($userId);
    UserModel::updateLastLogin($userId);
    LoginAttemptModel::clearFor($normalizedEmail, $clientIp);
    LoginAttemptModel::purgeOlderThan();

    if ($remember) {
        issue_remember_cookie($userId);
    }

    return [
        'ok'      => true,
        'message' => 'Login berhasil.',
    ];
}

function issue_remember_cookie(int $userId): void
{
    $appCfg = app_config('app');
    $cookieName = (string) ($appCfg['remember_cookie'] ?? 'PORTALK6REMEMBER');
    $days = max(1, (int) ($appCfg['remember_days'] ?? 7));
    $expiresAt = time() + ($days * 86400);

    $selector = bin2hex(random_bytes(12)); // 24 hex chars
    $validator = bin2hex(random_bytes(32));
    $validatorHash = hash('sha256', $validator);

    UserModel::purgeExpiredRememberTokens();
    UserModel::createRememberToken($userId, $selector, $validatorHash, $expiresAt);

    if (!headers_sent()) {
        setcookie(
            $cookieName,
            $selector . ':' . $validator,
            [
                'expires'  => $expiresAt,
                'path'     => '/',
                'domain'   => '',
                'secure'   => is_https_request(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]
        );
    }
}

function clear_remember_cookie(): void
{
    $cookieName = (string) (app_config('app')['remember_cookie'] ?? 'PORTALK6REMEMBER');
    $raw = (string) ($_COOKIE[$cookieName] ?? '');

    if ($raw !== '' && str_contains($raw, ':')) {
        [$selector] = explode(':', $raw, 2);
        if (preg_match('/^[a-f0-9]{24}$/', $selector) === 1) {
            try {
                UserModel::deleteRememberTokenBySelector($selector);
            } catch (Throwable $e) {
                log_app_error($e, 'ClearRememberToken');
            }
        }
    }

    unset($_COOKIE[$cookieName]);
    if (!headers_sent()) {
        setcookie(
            $cookieName,
            '',
            [
                'expires'  => time() - 42000,
                'path'     => '/',
                'domain'   => '',
                'secure'   => is_https_request(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]
        );
    }
}

function try_restore_from_remember_cookie(): ?array
{
    $appCfg = app_config('app');
    $cookieName = (string) ($appCfg['remember_cookie'] ?? 'PORTALK6REMEMBER');
    $raw = (string) ($_COOKIE[$cookieName] ?? '');

    if ($raw === '' || !str_contains($raw, ':')) {
        return null;
    }

    [$selector, $validator] = explode(':', $raw, 2);
    if (preg_match('/^[a-f0-9]{24}$/', $selector) !== 1 || preg_match('/^[a-f0-9]{64}$/', $validator) !== 1) {
        clear_remember_cookie();
        return null;
    }

    $tokenRow = UserModel::findValidRememberToken($selector);
    if ($tokenRow === null) {
        clear_remember_cookie();
        return null;
    }

    $calculatedHash = hash('sha256', $validator);
    if (!hash_equals((string) $tokenRow['validator_hash'], $calculatedHash)) {
        UserModel::deleteRememberTokenBySelector($selector);
        clear_remember_cookie();
        return null;
    }

    $user = UserModel::findById((int) $tokenRow['user_id']);
    if ($user === null || ((int) $user['is_active']) !== 1) {
        UserModel::deleteRememberTokenBySelector($selector);
        clear_remember_cookie();
        return null;
    }

    // Rotasi validator setiap kali token digunakan untuk mencegah replay
    $days = max(1, (int) ($appCfg['remember_days'] ?? 7));
    $newExpires = time() + ($days * 86400);
    $newValidator = bin2hex(random_bytes(32));
    UserModel::rotateRememberToken((int) $tokenRow['id'], hash('sha256', $newValidator), $newExpires);

    if (!headers_sent()) {
        setcookie(
            $cookieName,
            $selector . ':' . $newValidator,
            [
                'expires'  => $newExpires,
                'path'     => '/',
                'domain'   => '',
                'secure'   => is_https_request(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]
        );
    }

    regenerate_authenticated_session((int) $user['id']);
    return $user;
}

/**
 * Mengembalikan data pengguna yang sedang terautentikasi, atau `null` bila tamu.
 */
function current_user(bool $refresh = false): ?array
{
    static $cachedUser = null;
    static $resolved = false;

    if ($refresh) {
        $cachedUser = null;
        $resolved = false;
    }

    if ($resolved) {
        return $cachedUser;
    }

    $resolved = true;
    $userId = (int) ($_SESSION['user_id'] ?? 0);

    try {
        if ($userId > 0) {
            $user = UserModel::findById($userId);
            if ($user !== null && ((int) $user['is_active']) === 1) {
                $cachedUser = $user;
                return $cachedUser;
            }
            destroy_authenticated_session();
            start_secure_session();
        }

        $restored = try_restore_from_remember_cookie();
        if ($restored !== null) {
            $cachedUser = $restored;
            return $cachedUser;
        }
    } catch (Throwable $e) {
        log_app_error($e, 'CurrentUser');
    }

    return null;
}

function send_no_cache_headers(): void
{
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }
}

/**
 * Wajib dipanggil di awal setiap halaman terproteksi (`dashboard.php`, `mahasiswa.php`).
 */
function require_login(): array
{
    send_no_cache_headers();
    $user = current_user();
    if ($user === null) {
        if (!has_flash('warning')) {
            set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman portal.');
        }
        redirect('login.php');
    }

    return $user;
}

/**
 * Wajib dipanggil pada `login.php` agar pengguna yang sudah masuk diarahkan ke halaman utama.
 */
function require_guest(): void
{
    send_no_cache_headers();
    if (current_user() !== null) {
        redirect('mahasiswa.php');
    }
}

function logout_current_user(): void
{
    clear_remember_cookie();
    destroy_authenticated_session();
    start_secure_session();
    current_user(true);
    set_flash('success', 'Anda telah berhasil keluar dari sesi portal.');
}
