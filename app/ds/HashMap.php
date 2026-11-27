<?php
declare(strict_types=1);

namespace App\DS;

/**
 * Node rantai bucket (Separate Chaining) untuk HashMap.
 */
final class HashBucketNode
{
    public string $key;
    public mixed $value;
    public ?HashBucketNode $next;

    public function __construct(string $key, mixed $value, ?HashBucketNode $next = null)
    {
        $this->key = $key;
        $this->value = $value;
        $this->next = $next;
    }
}

/**
 * Implementasi Hash Table dengan teknik Separate Chaining (Linked List per bucket).
 *
 * Digunakan oleh `MahasiswaModel::indexByNim()` untuk membangun indeks pencarian
 * cepat anggota kelompok berdasarkan NIM di memori aplikasi.
 *
 * Kompleksitas Waktu :
 * - put(), get(), has(), remove() : O(1) rata-rata, O(n) terburuk jika seluruh kunci bertabrakan.
 * Kompleksitas Ruang : O(n + m) dengan n = jumlah entri dan m = kapasitas bucket.
 */
final class HashMap
{
    /** @var array<int, ?HashBucketNode> */
    private array $buckets;
    private int $capacity;
    private int $size = 0;

    public function __construct(int $capacity = 16)
    {
        $this->capacity = max(4, $capacity);
        $this->buckets = array_fill(0, $this->capacity, null);
    }

    /**
     * Fungsi hash polinomial (basis 31) yang dipetakan ke indeks bucket [0 .. capacity-1].
     */
    public function bucketIndex(string $key): int
    {
        $hash = 0;
        $length = strlen($key);
        for ($i = 0; $i < $length; $i++) {
            $hash = (($hash * 31) + ord($key[$i])) & 0x7FFFFFFF;
        }

        return $hash % $this->capacity;
    }

    /**
     * Menyimpan atau memperbarui pasangan kunci-nilai.
     */
    public function put(string $key, mixed $value): void
    {
        $index = $this->bucketIndex($key);
        $current = $this->buckets[$index];

        while ($current !== null) {
            if ($current->key === $key) {
                $current->value = $value;
                return;
            }
            $current = $current->next;
        }

        $this->buckets[$index] = new HashBucketNode($key, $value, $this->buckets[$index]);
        $this->size++;
    }

    /**
     * Mengambil nilai berdasarkan kunci, atau `$default` bila tidak ditemukan.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $index = $this->bucketIndex($key);
        $current = $this->buckets[$index];

        while ($current !== null) {
            if ($current->key === $key) {
                return $current->value;
            }
            $current = $current->next;
        }

        return $default;
    }

    public function has(string $key): bool
    {
        $index = $this->bucketIndex($key);
        $current = $this->buckets[$index];

        while ($current !== null) {
            if ($current->key === $key) {
                return true;
            }
            $current = $current->next;
        }

        return false;
    }

    /**
     * Menghapus entri berdasarkan kunci.
     */
    public function remove(string $key): bool
    {
        $index = $this->bucketIndex($key);
        $current = $this->buckets[$index];
        $prev = null;

        while ($current !== null) {
            if ($current->key === $key) {
                if ($prev === null) {
                    $this->buckets[$index] = $current->next;
                } else {
                    $prev->next = $current->next;
                }
                $this->size--;
                return true;
            }
            $prev = $current;
            $current = $current->next;
        }

        return false;
    }

    public function count(): int
    {
        return $this->size;
    }

    /**
     * Statistik distribusi bucket (untuk inspeksi/demonstrasi akademik).
     *
     * @return array<int, array<int, string>>
     */
    public function debugBucketKeys(): array
    {
        $distribution = [];
        foreach ($this->buckets as $idx => $head) {
            $keys = [];
            $node = $head;
            while ($node !== null) {
                $keys[] = $node->key;
                $node = $node->next;
            }
            $distribution[$idx] = $keys;
        }

        return $distribution;
    }
}
