-- ============================================================================
-- Portal Mahasiswa Kelompok 6 — Seed Data
-- CATATAN PENTING:
-- 1. Data 4 anggota di bawah diambil langsung dari referensi desain Figma
--    (`docs/design/data-mahasiswa.jpg` dan `docs/design/dashboard.jpg`).
--    Silakan sesuaikan sebelum publikasi apabila terdapat pembaruan data resmi.
-- 2. File ini TIDAK menyimpan akun atau kata sandi plaintext.
--    Gunakan `php database/create_user.php` untuk membuat akun login dengan
--    `password_hash()` secara aman.
-- ============================================================================

USE `portal_k6`;

INSERT INTO `kelompok` (`id`, `kode`, `nama`, `mata_kuliah`, `kelas`, `kampus`)
VALUES (
    1,
    'K6',
    'Kelompok 6',
    'Struktur Data',
    'I253C',
    'Kampus Kelompok 6 (Konfigurasi Lokal)'
)
ON DUPLICATE KEY UPDATE
    `nama` = VALUES(`nama`),
    `mata_kuliah` = VALUES(`mata_kuliah`),
    `kelas` = VALUES(`kelas`),
    `kampus` = VALUES(`kampus`);

-- Urutan tabel mengikuti docs/design/data-mahasiswa.jpg (01..04: MF, SN, NN, DM)
-- Urutan beranda mengikuti docs/design/dashboard.jpg (1..4: DM, SN, NN, MF)
INSERT INTO `mahasiswa` (`kelompok_id`, `nim`, `nama`, `inisial`, `urutan_tabel`, `urutan_beranda`)
VALUES
    (1, '312510060', 'Muhammad Fahriz Musyaffa', 'MF', 1, 4),
    (1, '312510142', 'Salamun Nuzulul',          'SN', 2, 2),
    (1, '312510383', 'Nabil Nugraha',            'NN', 3, 3),
    (1, '312510184', 'Dzal Hari Mustofa',        'DM', 4, 1)
ON DUPLICATE KEY UPDATE
    `nama` = VALUES(`nama`),
    `inisial` = VALUES(`inisial`),
    `urutan_tabel` = VALUES(`urutan_tabel`),
    `urutan_beranda` = VALUES(`urutan_beranda`);
