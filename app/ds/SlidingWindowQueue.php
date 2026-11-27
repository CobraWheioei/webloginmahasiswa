<?php
declare(strict_types=1);

namespace App\DS;

/**
 * Node internal untuk Singly Linked List pada struktur data Queue.
 */
final class QueueNode
{
    public int $timestamp;
    public mixed $payload;
    public ?QueueNode $next = null;

    public function __construct(int $timestamp, mixed $payload = null)
    {
        $this->timestamp = $timestamp;
        $this->payload = $payload;
    }
}

/**
 * Implementasi FIFO Queue berbasis Singly Linked List untuk evaluasi jendela waktu
 * bergeser (Sliding-Window Rate Limiter) pada `LoginAttemptModel`.
 *
 * Setiap percobaan login gagal dimasukkan ke ekor antrean (`enqueue` O(1)) dalam
 * urutan kronologis. Saat mengevaluasi batas percobaan, elemen-elemen di kepala
 * antrean yang berada di luar jendela waktu aktif dikeluarkan (`evictBefore` O(k)),
 * lalu ukuran antrean diperiksa terhadap ambang batas maksimum.
 *
 * Kompleksitas Operasi:
 * - enqueue()     : O(1) waktu, O(1) ruang per elemen
 * - dequeue()     : O(1) waktu
 * - peek()        : O(1) waktu
 * - evictBefore() : O(k) dengan k = jumlah elemen kedaluwarsa yang dihapus
 * - count()       : O(1) waktu
 */
final class SlidingWindowQueue
{
    private ?QueueNode $head = null;
    private ?QueueNode $tail = null;
    private int $size = 0;

    /**
     * Menambahkan kejadian berstempel waktu ke ekor antrean (FIFO).
     */
    public function enqueue(int $timestamp, mixed $payload = null): void
    {
        $node = new QueueNode($timestamp, $payload);

        if ($this->tail === null) {
            $this->head = $node;
            $this->tail = $node;
        } else {
            $this->tail->next = $node;
            $this->tail = $node;
        }

        $this->size++;
    }

    /**
     * Mengeluarkan dan mengembalikan node tertua di kepala antrean.
     *
     * @return array{timestamp: int, payload: mixed}|null
     */
    public function dequeue(): ?array
    {
        if ($this->head === null) {
            return null;
        }

        $removed = $this->head;
        $this->head = $removed->next;
        if ($this->head === null) {
            $this->tail = null;
        }
        $removed->next = null;
        $this->size--;

        return [
            'timestamp' => $removed->timestamp,
            'payload'   => $removed->payload,
        ];
    }

    /**
     * Melihat elemen tertua di kepala antrean tanpa menghapusnya.
     *
     * @return array{timestamp: int, payload: mixed}|null
     */
    public function peek(): ?array
    {
        if ($this->head === null) {
            return null;
        }

        return [
            'timestamp' => $this->head->timestamp,
            'payload'   => $this->head->payload,
        ];
    }

    /**
     * Menghapus seluruh kejadian di kepala antrean yang lebih lama dari batas `$cutoffTimestamp`.
     *
     * @return int Jumlah elemen kedaluwarsa yang dikeluarkan.
     */
    public function evictBefore(int $cutoffTimestamp): int
    {
        $evicted = 0;
        while ($this->head !== null && $this->head->timestamp < $cutoffTimestamp) {
            $this->dequeue();
            $evicted++;
        }

        return $evicted;
    }

    public function isEmpty(): bool
    {
        return $this->size === 0;
    }

    public function count(): int
    {
        return $this->size;
    }

    /**
     * Menghitung sisa detik penguncian berdasarkan elemen tertua dalam jendela aktif.
     */
    public function retryAfterSeconds(int $nowTimestamp, int $windowSeconds): int
    {
        if ($this->head === null) {
            return 0;
        }

        $unlockAt = $this->head->timestamp + $windowSeconds;
        return max(1, $unlockAt - $nowTimestamp);
    }

    /**
     * Mengembalikan snapshot isi antrean dari kepala ke ekor (untuk inspeksi/pengujian).
     *
     * @return array<int, array{timestamp: int, payload: mixed}>
     */
    public function toArray(): array
    {
        $items = [];
        $current = $this->head;
        while ($current !== null) {
            $items[] = [
                'timestamp' => $current->timestamp,
                'payload'   => $current->payload,
            ];
            $current = $current->next;
        }

        return $items;
    }
}
