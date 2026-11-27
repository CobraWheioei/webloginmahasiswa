<?php
declare(strict_types=1);

use App\DS\HashMap;
use App\DS\MergeSort;

/**
 * Model anggota mahasiswa yang mengintegrasikan modul Struktur Data:
 * - `MergeSort` untuk pengurutan deterministik sesuai konteks halaman
 *   (urutan tabel Data Mahasiswa vs urutan panel Beranda).
 * - `HashMap` (Separate Chaining) untuk indeks pencarian cepat berdasarkan NIM.
 */
final class MahasiswaModel
{
    /**
     * Mengambil baris mentah mahasiswa dari database berdasarkan kelompok.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function fetchRawByKelompok(int $kelompokId): array
    {
        $stmt = db()->prepare(
            'SELECT m.id, m.kelompok_id, m.nim, m.nama, m.inisial, m.urutan_tabel, m.urutan_beranda,
                    k.nama AS kelompok_nama
             FROM mahasiswa m
             INNER JOIN kelompok k ON k.id = m.kelompok_id
             WHERE m.kelompok_id = :kid'
        );
        $stmt->execute([':kid' => $kelompokId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengembalikan daftar mahasiswa terurut untuk tabel pada `mahasiswa.php`
     * menggunakan algoritma MergeSort O(n log n).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getForTable(int $kelompokId): array
    {
        $rows = self::fetchRawByKelompok($kelompokId);

        return MergeSort::sort(
            $rows,
            static function (array $a, array $b): int {
                $cmp = ((int) $a['urutan_tabel']) <=> ((int) $b['urutan_tabel']);
                return $cmp !== 0 ? $cmp : (((int) $a['id']) <=> ((int) $b['id']));
            }
        );
    }

    /**
     * Mengembalikan daftar mahasiswa terurut untuk panel "Kenali Kelompok 6"
     * pada `dashboard.php` menggunakan algoritma MergeSort O(n log n).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getForDashboard(int $kelompokId): array
    {
        $rows = self::fetchRawByKelompok($kelompokId);

        return MergeSort::sort(
            $rows,
            static function (array $a, array $b): int {
                $cmp = ((int) $a['urutan_beranda']) <=> ((int) $b['urutan_beranda']);
                return $cmp !== 0 ? $cmp : (((int) $a['id']) <=> ((int) $b['id']));
            }
        );
    }

    /**
     * Mengurutkan daftar mahasiswa berdasarkan NIM menaik menggunakan MergeSort.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getSortedByNim(int $kelompokId): array
    {
        $rows = self::fetchRawByKelompok($kelompokId);

        return MergeSort::sort(
            $rows,
            static fn(array $a, array $b): int => strcmp((string) $a['nim'], (string) $b['nim'])
        );
    }

    /**
     * Membangun indeks pencarian mahasiswa berbasis HashMap (kunci = NIM).
     */
    public static function indexByNim(int $kelompokId): HashMap
    {
        $rows = self::fetchRawByKelompok($kelompokId);
        $map = new HashMap(16);

        foreach ($rows as $row) {
            $map->put((string) $row['nim'], $row);
        }

        return $map;
    }
}
