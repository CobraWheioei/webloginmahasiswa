<?php
declare(strict_types=1);

/**
 * Koneksi database tunggal berbasis PDO dengan prepared statements murni.
 */

function db(?PDO $override = null): PDO
{
    static $pdo = null;

    if ($override !== null) {
        $pdo = $override;
        return $pdo;
    }

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = app_config('db');
    $dsn = trim((string) ($cfg['dsn'] ?? ''));

    if ($dsn === '') {
        $driver = (string) ($cfg['driver'] ?? 'mysql');
        if ($driver === 'sqlite') {
            $dsn = 'sqlite:' . ($cfg['dbname'] ?? ':memory:');
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $cfg['host'] ?? '127.0.0.1',
                (int) ($cfg['port'] ?? 3306),
                $cfg['dbname'] ?? 'portal_k6',
                $cfg['charset'] ?? 'utf8mb4'
            );
        }
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO(
        $dsn,
        str_starts_with($dsn, 'sqlite:') ? null : (string) ($cfg['username'] ?? 'root'),
        str_starts_with($dsn, 'sqlite:') ? null : (string) ($cfg['password'] ?? ''),
        $options
    );

    if (str_starts_with($dsn, 'sqlite:')) {
        $pdo->exec('PRAGMA foreign_keys = ON;');
    }

    return $pdo;
}
