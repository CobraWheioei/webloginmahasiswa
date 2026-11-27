<?php
declare(strict_types=1);

/**
 * Konfigurasi utama aplikasi Portal Mahasiswa Kelompok 6.
 * Untuk menyesuaikan kredensial database lokal tanpa mengubah file yang di-commit,
 * salin `config.local.php.example` menjadi `config.local.php`.
 */

$defaultConfig = [
    'app' => [
        'name'              => 'Portal Mahasiswa Kelompok 6',
        'env'               => getenv('PORTAL_ENV') ?: 'production', // 'production' menyembunyikan detail error teknis
        'base_url'          => getenv('PORTAL_BASE_URL') ?: '',      // otomatis dideteksi jika kosong
        'session_name'      => 'PORTALK6SESSID',
        'idle_timeout'      => 1800,   // 30 menit (detik)
        'absolute_timeout'  => 28800,  // 8 jam (detik)
        'remember_days'     => 7,      // durasi cookie "Ingat saya"
        'remember_cookie'   => 'PORTALK6REMEMBER',
    ],
    'security' => [
        'max_login_attempts' => 5,
        'lockout_window_sec' => 900,   // 15 menit (detik)
    ],
    'db' => [
        // Jika PORTAL_DB_DSN disetel (mis. pengujian otomatis sqlite), gunakan DSN tersebut.
        'dsn'      => getenv('PORTAL_DB_DSN') ?: '',
        'driver'   => getenv('PORTAL_DB_DRIVER') ?: 'mysql',
        'host'     => getenv('PORTAL_DB_HOST') ?: '127.0.0.1',
        'port'     => (int) (getenv('PORTAL_DB_PORT') ?: 3306),
        'dbname'   => getenv('PORTAL_DB_NAME') ?: 'portal_k6',
        'charset'  => 'utf8mb4',
        'username' => getenv('PORTAL_DB_USER') !== false ? getenv('PORTAL_DB_USER') : 'root',
        'password' => getenv('PORTAL_DB_PASS') !== false ? getenv('PORTAL_DB_PASS') : '',
    ],
];

$localConfigPath = __DIR__ . '/config.local.php';
if (is_file($localConfigPath)) {
    $localOverrides = require $localConfigPath;
    if (is_array($localOverrides)) {
        $defaultConfig = array_replace_recursive($defaultConfig, $localOverrides);
    }
}

return $defaultConfig;
