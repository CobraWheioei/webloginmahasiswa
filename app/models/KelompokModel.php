<?php
declare(strict_types=1);

/**
 * Model data kelompok perkuliahan.
 */
final class KelompokModel
{
    public static function findById(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, kode, nama, mata_kuliah, kelas, kampus
             FROM kelompok
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function getDefault(): array
    {
        $stmt = db()->query(
            'SELECT id, kode, nama, mata_kuliah, kelas, kampus
             FROM kelompok
             ORDER BY id ASC
             LIMIT 1'
        );
        $row = $stmt ? $stmt->fetch() : false;

        if (is_array($row)) {
            return $row;
        }

        return [
            'id'          => 1,
            'kode'        => 'K6',
            'nama'        => 'Kelompok 6',
            'mata_kuliah' => 'Struktur Data',
            'kelas'       => 'I253C',
            'kampus'      => 'Kampus Kelompok 6 (Konfigurasi Lokal)',
        ];
    }

    public static function countMembers(int $kelompokId): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM mahasiswa WHERE kelompok_id = :kid');
        $stmt->execute([':kid' => $kelompokId]);
        return (int) $stmt->fetchColumn();
    }
}
