<?php
declare(strict_types=1);

/**
 * Utilitas CLI aman untuk membuat/memperbarui akun login portal (`users`)
 * menggunakan `password_hash(..., PASSWORD_DEFAULT)` tanpa menyimpan kata sandi
 * plaintext di kode sumber maupun file SQL.
 *
 * Contoh penggunaan interaktif (direkomendasikan):
 *   C:\xampp\php\php.exe database/create_user.php
 *
 * Contoh opsi tambahan:
 *   C:\xampp\php\php.exe database/create_user.php --email=kelompok6@kampus.ac.id --name="Kelompok 6"
 *   C:\xampp\php\php.exe database/create_user.php --reset-attempts --email=kelompok6@kampus.ac.id
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip ini hanya dapat dijalankan melalui terminal (CLI).\n");
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

$options = getopt('', ['email::', 'name::', 'password-stdin', 'reset-attempts']);

$email = isset($options['email']) ? trim((string) $options['email']) : '';
$displayName = isset($options['name']) ? trim((string) $options['name']) : 'Kelompok 6';

if (isset($options['reset-attempts'])) {
    if ($email === '') {
        fwrite(STDOUT, 'Masukkan email akun yang ingin di-reset batas percobaannya: ');
        $email = trim((string) fgets(STDIN));
    }
    $stmt = db()->prepare('DELETE FROM login_attempts WHERE email = :email');
    $stmt->execute([':email' => mb_strtolower($email, 'UTF-8')]);
    echo "[OK] Riwayat percobaan gagal untuk '{$email}' telah dibersihkan.\n";
    exit(0);
}

echo "=== Pembuatan / Pembaruan Akun Login Portal Mahasiswa Kelompok 6 ===\n";

if ($email === '') {
    fwrite(STDOUT, 'Alamat email akun (mis. kelompok6@mahasiswa.local): ');
    $email = trim((string) fgets(STDIN));
}

$email = mb_strtolower($email, 'UTF-8');
if ($email === '' || strlen($email) > 120 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "[GAGAL] Format alamat email tidak valid.\n");
    exit(1);
}

if (isset($options['password-stdin'])) {
    $password = rtrim((string) fgets(STDIN), "\r\n");
} else {
    fwrite(STDOUT, 'Kata sandi baru (min. 8 karakter, maks. 72 karakter): ');
    $password = rtrim((string) fgets(STDIN), "\r\n");
}

if (strlen($password) < 8 || strlen($password) > 72) {
    fwrite(STDERR, "[GAGAL] Kata sandi harus terdiri dari 8 hingga 72 karakter.\n");
    exit(1);
}

try {
    $kelompok = KelompokModel::getDefault();
    $kelompokId = (int) $kelompok['id'];
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $existing = UserModel::findByEmail($email);
    if ($existing !== null) {
        UserModel::updateUserCredentials((int) $existing['id'], $displayName, $passwordHash);
        echo "[OK] Akun '{$email}' berhasil diperbarui dengan bcrypt hash baru.\n";
    } else {
        UserModel::createUser($kelompokId, $email, $displayName, $passwordHash, 'Mahasiswa');
        echo "[OK] Akun '{$email}' ({$displayName}) berhasil dibuat.\n";
    }

    $clearStmt = db()->prepare('DELETE FROM login_attempts WHERE email = :email');
    $clearStmt->execute([':email' => $email]);
} catch (Throwable $e) {
    fwrite(STDERR, "[GAGAL] Kesalahan database: " . $e->getMessage() . "\n");
    exit(1);
}
