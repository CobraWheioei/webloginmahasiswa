<?php
declare(strict_types=1);

/**
 * Utilitas instalasi database (CLI): membuat database `portal_k6`, menjalankan
 * `database/schema.sql` serta `database/seed.sql`.
 *
 * Penggunaan:
 *   C:\xampp\php\php.exe database/setup.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip ini hanya dapat dijalankan melalui terminal (CLI).\n");
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

$dbCfg = app_config('db');
$dsnOverride = trim((string) ($dbCfg['dsn'] ?? ''));

echo "=== Setup Database Portal Mahasiswa Kelompok 6 ===\n";

try {
    if ($dsnOverride !== '' && str_starts_with($dsnOverride, 'sqlite:')) {
        echo "Mode SQLite terdeteksi ({$dsnOverride}).\n";
        $pdo = db();
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS kelompok (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                kode TEXT NOT NULL UNIQUE,
                nama TEXT NOT NULL UNIQUE,
                mata_kuliah TEXT NOT NULL,
                kelas TEXT NOT NULL,
                kampus TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS mahasiswa (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                kelompok_id INTEGER NOT NULL REFERENCES kelompok(id) ON DELETE RESTRICT,
                nim TEXT NOT NULL UNIQUE,
                nama TEXT NOT NULL,
                inisial TEXT NULL,
                urutan_tabel INTEGER NOT NULL DEFAULT 1,
                urutan_beranda INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                kelompok_id INTEGER NOT NULL REFERENCES kelompok(id) ON DELETE RESTRICT,
                email TEXT NOT NULL UNIQUE,
                display_name TEXT NOT NULL,
                role_label TEXT NOT NULL DEFAULT \'Mahasiswa\',
                password_hash TEXT NOT NULL,
                is_active INTEGER NOT NULL DEFAULT 1,
                last_login_at TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS remember_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                selector TEXT NOT NULL UNIQUE,
                validator_hash TEXT NOT NULL,
                expires_at TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS login_attempts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL,
                ip_address TEXT NOT NULL,
                attempted_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE INDEX IF NOT EXISTS idx_attempts_email_ip_time ON login_attempts(email, ip_address, attempted_at);
        ');

        $stmtKel = $pdo->prepare('INSERT OR REPLACE INTO kelompok (id, kode, nama, mata_kuliah, kelas, kampus) VALUES (1, :kode, :nama, :mk, :kelas, :kampus)');
        $stmtKel->execute([
            ':kode'   => 'K6',
            ':nama'   => 'Kelompok 6',
            ':mk'     => 'Struktur Data',
            ':kelas'  => 'I253C',
            ':kampus' => 'Kampus Kelompok 6 (Konfigurasi Lokal)',
        ]);

        $seedMembers = [
            [1, '312510060', 'Muhammad Fahriz Musyaffa', 'MF', 1, 4],
            [1, '312510142', 'Salamun Nuzulul',          'SN', 2, 2],
            [1, '312510383', 'Nabil Nugraha',            'NN', 3, 3],
            [1, '312510184', 'Dzal Hari Mustofa',        'DM', 4, 1],
        ];
        $stmtMhs = $pdo->prepare('
            INSERT INTO mahasiswa (kelompok_id, nim, nama, inisial, urutan_tabel, urutan_beranda)
            VALUES (:kid, :nim, :nama, :ini, :ut, :ub)
            ON CONFLICT(nim) DO UPDATE SET
                nama = excluded.nama,
                inisial = excluded.inisial,
                urutan_tabel = excluded.urutan_tabel,
                urutan_beranda = excluded.urutan_beranda
        ');
        foreach ($seedMembers as [$kid, $nim, $nama, $ini, $ut, $ub]) {
            $stmtMhs->execute([':kid' => $kid, ':nim' => $nim, ':nama' => $nama, ':ini' => $ini, ':ut' => $ut, ':ub' => $ub]);
        }
    } else {
        $host = (string) ($dbCfg['host'] ?? '127.0.0.1');
        $port = (int) ($dbCfg['port'] ?? 3306);
        $dbName = (string) ($dbCfg['dbname'] ?? 'portal_k6');
        $charset = (string) ($dbCfg['charset'] ?? 'utf8mb4');
        $user = (string) ($dbCfg['username'] ?? 'root');
        $pass = (string) ($dbCfg['password'] ?? '');

        echo "Menghubungkan ke MySQL/MariaDB {$host}:{$port} ...\n";
        $serverPdo = new PDO(
            "mysql:host={$host};port={$port};charset={$charset}",
            $user,
            $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $safeDb = preg_replace('/[^a-zA-Z0-9_]/', '', $dbName) ?: 'portal_k6';
        $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        $serverPdo->exec("USE `{$safeDb}`;");

        foreach (['schema.sql', 'seed.sql'] as $sqlFile) {
            $fullPath = __DIR__ . '/' . $sqlFile;
            $sql = file_get_contents($fullPath);
            if ($sql === false) {
                throw new RuntimeException("Gagal membaca {$fullPath}");
            }
            // Jalankan pernyataan SQL satu per satu setelah membersihkan komentar baris
            $lines = preg_split('/\R/', $sql) ?: [];
            $cleanLines = [];
            foreach ($lines as $line) {
                if (preg_match('/^\s*--/', $line)) {
                    continue;
                }
                $cleanLines[] = $line;
            }
            $statements = array_filter(array_map('trim', explode(';', implode("\n", $cleanLines))));
            foreach ($statements as $statement) {
                if (stripos($statement, 'CREATE DATABASE') === 0 || stripos($statement, 'USE ') === 0) {
                    continue;
                }
                $serverPdo->exec($statement);
            }
            echo "[OK] Berhasil mengeksekusi {$sqlFile}\n";
        }
    }

    $count = KelompokModel::countMembers(1);
    echo "[OK] Database siap digunakan. Jumlah data mahasiswa Kelompok 6: {$count}\n";
    echo "Langkah selanjutnya: jalankan `php database/create_user.php` untuk membuat akun login.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "[GAGAL] Tidak dapat menyiapkan database: " . $e->getMessage() . "\n");
    fwrite(STDERR, "Pastikan layanan MySQL/MariaDB pada XAMPP Control Panel sudah berstatus Running.\n");
    exit(1);
}
