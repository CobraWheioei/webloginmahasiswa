<?php
declare(strict_types=1);

namespace App\DS;

/**
 * Implementasi algoritma Merge Sort (Divide and Conquer) yang stabil.
 *
 * Digunakan pada alur kerja `MahasiswaModel` untuk mengurutkan koleksi anggota
 * kelompok secara deterministik berdasarkan kunci tampilan (`urutan_tabel` pada
 * halaman Data Mahasiswa dan `urutan_beranda` pada halaman Beranda/Dashboard)
 * maupun atribut lain (`nim`, `nama`).
 *
 * Kompleksitas Waktu : O(n log n) pada kasus terbaik, rata-rata, dan terburuk.
 * Kompleksitas Ruang : O(n) untuk array bantu saat penggabungan (merge).
 * Sifat              : Stabil (elemen bernilai setara mempertahankan urutan awal).
 */
final class MergeSort
{
    private static int $lastComparisonCount = 0;

    /**
     * Mengurutkan daftar elemen menggunakan algoritma Merge Sort.
     *
     * @template T
     * @param array<int, T>        $items      Daftar masukan (indeks dinormalisasi).
     * @param callable(T, T): int  $comparator Fungsi pembanding (<0 jika kiri < kanan, 0 jika sama, >0 jika kiri > kanan).
     * @return array<int, T>                   Daftar baru yang telah terurut.
     */
    public static function sort(array $items, callable $comparator): array
    {
        self::$lastComparisonCount = 0;
        $normalized = array_values($items);
        $count = count($normalized);

        if ($count <= 1) {
            return $normalized;
        }

        return self::divide($normalized, $comparator);
    }

    /**
     * Mengembalikan jumlah operasi perbandingan pada pemanggilan `sort()` terakhir.
     */
    public static function getLastComparisonCount(): int
    {
        return self::$lastComparisonCount;
    }

    /**
     * Memecah array secara rekursif menjadi dua bagian hingga berukuran <= 1.
     *
     * @template T
     * @param array<int, T>       $slice
     * @param callable(T, T): int $comparator
     * @return array<int, T>
     */
    private static function divide(array $slice, callable $comparator): array
    {
        $length = count($slice);
        if ($length <= 1) {
            return $slice;
        }

        $mid = intdiv($length, 2);
        $left = array_slice($slice, 0, $mid);
        $right = array_slice($slice, $mid);

        $sortedLeft = self::divide($left, $comparator);
        $sortedRight = self::divide($right, $comparator);

        return self::merge($sortedLeft, $sortedRight, $comparator);
    }

    /**
     * Menggabungkan dua sub-array terurut menjadi satu array terurut secara stabil.
     *
     * @template T
     * @param array<int, T>       $left
     * @param array<int, T>       $right
     * @param callable(T, T): int $comparator
     * @return array<int, T>
     */
    private static function merge(array $left, array $right, callable $comparator): array
    {
        $result = [];
        $i = 0;
        $j = 0;
        $leftLen = count($left);
        $rightLen = count($right);

        while ($i < $leftLen && $j < $rightLen) {
            self::$lastComparisonCount++;
            // Menggunakan <= 0 agar sifat stabilitas tetap terjaga (elemen kiri didahulukan saat setara)
            if ($comparator($left[$i], $right[$j]) <= 0) {
                $result[] = $left[$i];
                $i++;
            } else {
                $result[] = $right[$j];
                $j++;
            }
        }

        while ($i < $leftLen) {
            $result[] = $left[$i];
            $i++;
        }

        while ($j < $rightLen) {
            $result[] = $right[$j];
            $j++;
        }

        return $result;
    }
}
