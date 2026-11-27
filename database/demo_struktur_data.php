<?php
declare(strict_types=1);

/**
 * Skrip Demonstrasi Akademik Struktur Data — Portal Mahasiswa Kelompok 6
 * Mata Kuliah : Struktur Data (Kelas I253C)
 *
 * Menjalankan dan menampilkan cara kerja ketiga struktur data / algoritma
 * yang diintegrasikan pada alur pemrosesan portal:
 *   1. MergeSort (Divide & Conquer, O(n log n)) untuk pengurutan daftar mahasiswa.
 *   2. SlidingWindowQueue (Singly Linked List FIFO Queue, O(1) enqueue/dequeue)
 *      untuk evaluasi pembatasan percobaan login (rate limiting).
 *   3. HashMap (Separate Chaining Hash Table, O(1) rata-rata) untuk indeks NIM.
 *
 * Penggunaan:
 *   C:\xampp\php\php.exe database/demo_struktur_data.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip ini hanya dapat dijalankan melalui terminal (CLI).\n");
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\DS\HashMap;
use App\DS\MergeSort;
use App\DS\SlidingWindowQueue;

$sampleMembers = [
    ['nim' => '312510060', 'nama' => 'Muhammad Fahriz Musyaffa', 'inisial' => 'MF', 'urutan_tabel' => 1, 'urutan_beranda' => 4],
    ['nim' => '312510142', 'nama' => 'Salamun Nuzulul',          'inisial' => 'SN', 'urutan_tabel' => 2, 'urutan_beranda' => 2],
    ['nim' => '312510383', 'nama' => 'Nabil Nugraha',            'inisial' => 'NN', 'urutan_tabel' => 3, 'urutan_beranda' => 3],
    ['nim' => '312510184', 'nama' => 'Dzal Hari Mustofa',        'inisial' => 'DM', 'urutan_tabel' => 4, 'urutan_beranda' => 1],
];

echo "======================================================================\n";
echo " DEMONSTRASI STRUKTUR DATA — PORTAL MAHASISWA KELOMPOK 6 (I253C)\n";
echo "======================================================================\n\n";

// 1. Demonstrasi MergeSort
echo "[1] MERGE SORT (Divide and Conquer — O(n log n), Stabil)\n";
echo "----------------------------------------------------------------------\n";

$forDashboard = MergeSort::sort(
    $sampleMembers,
    static fn(array $a, array $b): int => $a['urutan_beranda'] <=> $b['urutan_beranda']
);
$cmpDashboard = MergeSort::getLastComparisonCount();

echo "Urutan Panel Beranda (`urutan_beranda`, {$cmpDashboard} operasi perbandingan):\n";
foreach ($forDashboard as $idx => $m) {
    printf("  %d. [%s] %-26s (NIM %s)\n", $idx + 1, initials($m['nama'], $m['inisial']), $m['nama'], $m['nim']);
}

$byNim = MergeSort::sort(
    $sampleMembers,
    static fn(array $a, array $b): int => strcmp($a['nim'], $b['nim'])
);
$cmpNim = MergeSort::getLastComparisonCount();

echo "\nUrutan Menaik berdasarkan NIM ({$cmpNim} operasi perbandingan):\n";
foreach ($byNim as $idx => $m) {
    printf("  %02d. NIM %s — %s\n", $idx + 1, $m['nim'], $m['nama']);
}

// 2. Demonstrasi SlidingWindowQueue
echo "\n[2] SLIDING WINDOW QUEUE (Singly Linked List FIFO — O(1) Enqueue/Dequeue)\n";
echo "----------------------------------------------------------------------\n";
$queue = new SlidingWindowQueue();
$baseTime = 1700000000;
$windowSec = 900; // 15 menit

$simulatedAttempts = [
    $baseTime - 1200, // 20 menit lalu (kedaluwarsa)
    $baseTime - 950,  // ~15.8 menit lalu (kedaluwarsa)
    $baseTime - 600,  // 10 menit lalu (aktif)
    $baseTime - 300,  // 5 menit lalu (aktif)
    $baseTime - 120,  // 2 menit lalu (aktif)
    $baseTime - 45,   // 45 detik lalu (aktif)
    $baseTime - 10,   // 10 detik lalu (aktif -> mencapai batas 5!)
];

foreach ($simulatedAttempts as $idx => $ts) {
    $queue->enqueue($ts, 'attempt#' . ($idx + 1));
}
echo "Total percobaan dimuat ke Linked-List Queue : " . $queue->count() . " node\n";

$evicted = $queue->evictBefore($baseTime - $windowSec);
echo "Node kedaluwarsa dikeluarkan dari Head      : {$evicted} node\n";
echo "Percobaan aktif dalam jendela 15 menit      : " . $queue->count() . " node\n";
echo "Status blokir (ambang >= 5)                 : " . ($queue->count() >= 5 ? 'DIBLOKIR SEMENTARA' : 'DIIZINKAN') . "\n";
echo "Sisa waktu tunggu hingga node Head keluar   : " . $queue->retryAfterSeconds($baseTime, $windowSec) . " detik\n";

// 3. Demonstrasi HashMap
echo "\n[3] HASH MAP SEPARATE CHAINING (O(1) Rata-rata Pencarian NIM)\n";
echo "----------------------------------------------------------------------\n";
$nimMap = new HashMap(8);
foreach ($sampleMembers as $m) {
    $nimMap->put($m['nim'], $m);
}
echo "Jumlah entri tersimpan di HashMap           : " . $nimMap->count() . "\n";

$targetNim = '312510383';
$found = $nimMap->get($targetNim);
echo "Hasil lookup NIM {$targetNim}                 : " . ($found ? $found['nama'] : 'Tidak ditemukan') . "\n";

echo "Distribusi bucket internal (kapasitas 8)    :\n";
foreach ($nimMap->debugBucketKeys() as $bucketIdx => $keys) {
    $chain = $keys === [] ? '(kosong)' : implode(' -> ', $keys);
    printf("  Bucket [%d]: %s\n", $bucketIdx, $chain);
}

echo "\nDemonstrasi selesai dengan sukses.\n";
