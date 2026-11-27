<?php
declare(strict_types=1);

use App\DS\SlidingWindowQueue;

/**
 * Model pembatas laju percobaan login (Rate Limiter) yang menggunakan
 * struktur data FIFO `SlidingWindowQueue` berbasis Singly Linked List.
 */
final class LoginAttemptModel
{
    /**
     * Mengevaluasi status percobaan login untuk kombinasi (email, IP) pada jendela aktif.
     *
     * @return array{blocked: bool, attempts: int, remaining: int, retry_after_sec: int}
     */
    public static function evaluateWindow(string $email, string $ipAddress, ?int $now = null): array
    {
        $nowTs = $now ?? time();
        $secCfg = app_config('security');
        $maxAttempts = (int) ($secCfg['max_login_attempts'] ?? 5);
        $windowSec = (int) ($secCfg['lockout_window_sec'] ?? 900);
        $cutoffTs = $nowTs - $windowSec;

        // Ambil riwayat percobaan terbaru dalam jendela lebih lebar sedikit lalu saring presisi via Queue
        $fetchSince = date('Y-m-d H:i:s', $cutoffTs - 60);
        $stmt = db()->prepare(
            'SELECT id, attempted_at
             FROM login_attempts
             WHERE email = :email AND ip_address = :ip AND attempted_at >= :since
             ORDER BY attempted_at ASC, id ASC'
        );
        $stmt->execute([
            ':email' => mb_strtolower(trim($email), 'UTF-8'),
            ':ip'    => $ipAddress,
            ':since' => $fetchSince,
        ]);

        $queue = new SlidingWindowQueue();
        foreach ($stmt->fetchAll() as $row) {
            $ts = strtotime((string) $row['attempted_at']);
            if ($ts !== false) {
                $queue->enqueue($ts, (int) $row['id']);
            }
        }

        // Keluarkan percobaan yang sudah berada di luar jendela 15 menit (FIFO O(k))
        $queue->evictBefore($cutoffTs);

        $activeCount = $queue->count();
        $blocked = $activeCount >= $maxAttempts;

        return [
            'blocked'         => $blocked,
            'attempts'        => $activeCount,
            'remaining'       => max(0, $maxAttempts - $activeCount),
            'retry_after_sec' => $blocked ? $queue->retryAfterSeconds($nowTs, $windowSec) : 0,
        ];
    }

    public static function recordFailure(string $email, string $ipAddress, ?int $now = null): void
    {
        $stmt = db()->prepare(
            'INSERT INTO login_attempts (email, ip_address, attempted_at)
             VALUES (:email, :ip, :ts)'
        );
        $stmt->execute([
            ':email' => mb_strtolower(trim($email), 'UTF-8'),
            ':ip'    => $ipAddress,
            ':ts'    => date('Y-m-d H:i:s', $now ?? time()),
        ]);
    }

    public static function clearFor(string $email, string $ipAddress): void
    {
        $stmt = db()->prepare(
            'DELETE FROM login_attempts WHERE email = :email AND ip_address = :ip'
        );
        $stmt->execute([
            ':email' => mb_strtolower(trim($email), 'UTF-8'),
            ':ip'    => $ipAddress,
        ]);
    }

    public static function purgeOlderThan(int $olderThanSeconds = 86400, ?int $now = null): void
    {
        $cutoff = date('Y-m-d H:i:s', ($now ?? time()) - $olderThanSeconds);
        $stmt = db()->prepare('DELETE FROM login_attempts WHERE attempted_at < :cutoff');
        $stmt->execute([':cutoff' => $cutoff]);
    }
}
