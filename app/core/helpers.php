<?php
declare(strict_types=1);

/**
 * Fungsi utilitas inti: pembacaan konfigurasi, escaping HTML (anti-XSS),
 * pembentukan URL aset/halaman, redirect aman, dan pembentuk inisial nama.
 */

function app_config(?string $section = null): array
{
    static $config = null;
    if ($config === null) {
        $config = require dirname(__DIR__) . '/config/config.php';
    }

    if ($section === null) {
        return $config;
    }

    return $config[$section] ?? [];
}

/**
 * Escaping HTML wajib untuk seluruh output dinamis (mencegah XSS).
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Mendeteksi base URL direktori `public/` secara otomatis agar bekerja baik
 * pada `php -S`, alias Apache, maupun subfolder `htdocs/Weblogcampus/public`.
 */
function base_url(): string
{
    $configured = rtrim((string) (app_config('app')['base_url'] ?? ''), '/');
    if ($configured !== '') {
        return $configured;
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = str_replace('\\', '/', dirname($scriptName));
    $dir = rtrim($dir, '/.');
    return $dir === '' ? '' : $dir;
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    $base = base_url();
    if ($clean === '') {
        return $base !== '' ? $base . '/' : '/';
    }

    return ($base !== '' ? $base : '') . '/' . $clean;
}

function asset(string $relativePath): string
{
    return url('assets/' . ltrim($relativePath, '/'));
}

function redirect(string $targetPath, int $statusCode = 302): never
{
    $location = str_starts_with($targetPath, 'http://') || str_starts_with($targetPath, 'https://') || str_starts_with($targetPath, '/')
        ? $targetPath
        : url($targetPath);

    if (!headers_sent()) {
        header('Location: ' . $location, true, $statusCode);
    }
    exit;
}

function is_post(): bool
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
}

function client_ip(): string
{
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
    return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '127.0.0.1';
}

/**
 * Menghasilkan inisial 2 huruf dari nama lengkap (contoh: "Muhammad Fahriz Musyaffa" -> "MF",
 * "Kelompok 6" -> "K6").
 */
function initials(string $name, ?string $preferredInitials = null): string
{
    if ($preferredInitials !== null && trim($preferredInitials) !== '') {
        return mb_strtoupper(mb_substr(trim($preferredInitials), 0, 3, 'UTF-8'), 'UTF-8');
    }

    $trimmed = trim($name);
    if ($trimmed === '') {
        return '--';
    }

    $parts = preg_split('/\s+/u', $trimmed, -1, PREG_SPLIT_NO_EMPTY);
    if (!$parts) {
        return '--';
    }

    if (count($parts) === 1) {
        return mb_strtoupper(mb_substr($parts[0], 0, 2, 'UTF-8'), 'UTF-8');
    }

    $first = mb_substr($parts[0], 0, 1, 'UTF-8');
    $last = mb_substr($parts[count($parts) - 1], 0, 1, 'UTF-8');

    return mb_strtoupper($first . $last, 'UTF-8');
}

function format_row_number(int $number): string
{
    return str_pad((string) $number, 2, '0', STR_PAD_LEFT);
}

/**
 * Mengubah angka kecil Bahasa Indonesia untuk deskripsi panel beranda.
 */
function number_word_id(int $count): string
{
    $words = [
        0 => 'Nol',
        1 => 'Satu',
        2 => 'Dua',
        3 => 'Tiga',
        4 => 'Empat',
        5 => 'Lima',
        6 => 'Enam',
        7 => 'Tujuh',
        8 => 'Delapan',
        9 => 'Sembilan',
        10 => 'Sepuluh',
    ];

    return $words[$count] ?? (string) $count;
}

function log_app_error(Throwable $exception, string $context = 'Runtime'): void
{
    $logDir = dirname(__DIR__, 2) . '/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0750, true);
    }

    $entry = sprintf(
        "[%s] [%s] %s: %s in %s:%d\n",
        date('Y-m-d H:i:s'),
        $context,
        get_class($exception),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    );

    @file_put_contents($logDir . '/app.log', $entry, FILE_APPEND | LOCK_EX);
}
