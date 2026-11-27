<?php
declare(strict_types=1);

/**
 * Model akun autentikasi pengguna dan token "Ingat saya" (remember_tokens).
 */
final class UserModel
{
    public static function findByEmail(string $email): ?array
    {
        $stmt = db()->prepare(
            'SELECT u.id, u.kelompok_id, u.email, u.display_name, u.role_label,
                    u.password_hash, u.is_active, u.last_login_at,
                    k.kode AS kelompok_kode, k.nama AS kelompok_nama,
                    k.mata_kuliah, k.kelas, k.kampus
             FROM users u
             INNER JOIN kelompok k ON k.id = u.kelompok_id
             WHERE u.email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => mb_strtolower(trim($email), 'UTF-8')]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function findById(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT u.id, u.kelompok_id, u.email, u.display_name, u.role_label,
                    u.is_active, u.last_login_at,
                    k.kode AS kelompok_kode, k.nama AS kelompok_nama,
                    k.mata_kuliah, k.kelas, k.kampus
             FROM users u
             INNER JOIN kelompok k ON k.id = u.kelompok_id
             WHERE u.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function createUser(
        int $kelompokId,
        string $email,
        string $displayName,
        string $passwordHash,
        string $roleLabel = 'Mahasiswa'
    ): int {
        $now = date('Y-m-d H:i:s');
        $stmt = db()->prepare(
            'INSERT INTO users (kelompok_id, email, display_name, role_label, password_hash, is_active, created_at, updated_at)
             VALUES (:kid, :email, :name, :role, :hash, 1, :created_at, :updated_at)'
        );
        $stmt->execute([
            ':kid'        => $kelompokId,
            ':email'      => mb_strtolower(trim($email), 'UTF-8'),
            ':name'       => $displayName,
            ':role'       => $roleLabel,
            ':hash'       => $passwordHash,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return (int) db()->lastInsertId();
    }

    public static function updateUserCredentials(int $userId, string $displayName, string $passwordHash): void
    {
        $stmt = db()->prepare(
            'UPDATE users
             SET display_name = :name, password_hash = :hash, is_active = 1, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            ':name'       => $displayName,
            ':hash'       => $passwordHash,
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id'         => $userId,
        ]);
    }

    public static function updateLastLogin(int $userId, ?int $timestamp = null): void
    {
        $stmt = db()->prepare('UPDATE users SET last_login_at = :ts WHERE id = :id');
        $stmt->execute([
            ':ts' => date('Y-m-d H:i:s', $timestamp ?? time()),
            ':id' => $userId,
        ]);
    }

    public static function updatePasswordHash(int $userId, string $newHash): void
    {
        $stmt = db()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute([
            ':hash' => $newHash,
            ':id'   => $userId,
        ]);
    }

    public static function createRememberToken(int $userId, string $selector, string $validatorHash, int $expiresAtTs): void
    {
        $stmt = db()->prepare(
            'INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at, created_at)
             VALUES (:uid, :sel, :vhash, :exp, :now)'
        );
        $stmt->execute([
            ':uid'   => $userId,
            ':sel'   => $selector,
            ':vhash' => $validatorHash,
            ':exp'   => date('Y-m-d H:i:s', $expiresAtTs),
            ':now'   => date('Y-m-d H:i:s'),
        ]);
    }

    public static function findValidRememberToken(string $selector, ?int $now = null): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, user_id, selector, validator_hash, expires_at
             FROM remember_tokens
             WHERE selector = :sel AND expires_at > :now
             LIMIT 1'
        );
        $stmt->execute([
            ':sel' => $selector,
            ':now' => date('Y-m-d H:i:s', $now ?? time()),
        ]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function rotateRememberToken(int $tokenId, string $newValidatorHash, int $newExpiresAtTs): void
    {
        $stmt = db()->prepare(
            'UPDATE remember_tokens
             SET validator_hash = :vhash, expires_at = :exp
             WHERE id = :id'
        );
        $stmt->execute([
            ':vhash' => $newValidatorHash,
            ':exp'   => date('Y-m-d H:i:s', $newExpiresAtTs),
            ':id'    => $tokenId,
        ]);
    }

    public static function deleteRememberTokenBySelector(string $selector): void
    {
        $stmt = db()->prepare('DELETE FROM remember_tokens WHERE selector = :sel');
        $stmt->execute([':sel' => $selector]);
    }

    public static function purgeExpiredRememberTokens(?int $now = null): void
    {
        $stmt = db()->prepare('DELETE FROM remember_tokens WHERE expires_at <= :now');
        $stmt->execute([':now' => date('Y-m-d H:i:s', $now ?? time())]);
    }
}
