<?php
declare(strict_types=1);

/**
 * Bootstrap aplikasi Portal Mahasiswa Kelompok 6.
 * Memuat konfigurasi, penanganan error aman, header keamanan HTTP, sesi, dan seluruh modul inti.
 */

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/core/helpers.php';

$appEnv = (string) (app_config('app')['env'] ?? 'production');
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__) . '/logs/php-error.log');
ini_set('display_errors', $appEnv === 'development' ? '1' : '0');

if (!headers_sent() && PHP_SAPI !== 'cli') {
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
}

require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/core/session.php';
require_once __DIR__ . '/core/csrf.php';
require_once __DIR__ . '/core/validator.php';

require_once __DIR__ . '/ds/MergeSort.php';
require_once __DIR__ . '/ds/SlidingWindowQueue.php';
require_once __DIR__ . '/ds/HashMap.php';

require_once __DIR__ . '/models/KelompokModel.php';
require_once __DIR__ . '/models/MahasiswaModel.php';
require_once __DIR__ . '/models/UserModel.php';
require_once __DIR__ . '/models/LoginAttemptModel.php';

require_once __DIR__ . '/core/auth.php';

if (PHP_SAPI !== 'cli') {
    start_secure_session();
}
