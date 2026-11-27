<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

$user = require_login();

$kelompok = [
    'id'          => (int) ($user['kelompok_id'] ?? 1),
    'kode'        => (string) ($user['kelompok_kode'] ?? 'K6'),
    'nama'        => (string) ($user['kelompok_nama'] ?? 'Kelompok 6'),
    'mata_kuliah' => (string) ($user['mata_kuliah'] ?? 'Struktur Data'),
    'kelas'       => (string) ($user['kelas'] ?? 'I253C'),
    'kampus'      => (string) ($user['kampus'] ?? 'Kampus Kelompok 6 (Konfigurasi Lokal)'),
];

$tableMembers = [];
$memberCount = 0;
$justLoggedIn = (bool) get_flash('login_success', false);

try {
    $tableMembers = MahasiswaModel::getForTable((int) $kelompok['id']);
    $nimIndex = MahasiswaModel::indexByNim((int) $kelompok['id']);
    $memberCount = $nimIndex->count();
} catch (Throwable $e) {
    log_app_error($e, 'MahasiswaLoadMembers');
}

$pageTitle = 'Data mahasiswa — Portal Mahasiswa ' . $kelompok['nama'];
$pageCss = 'mahasiswa.css';
$activeNav = 'mahasiswa';
$breadcrumbCurrent = 'Data mahasiswa';
$footerRightText = 'Data identitas mahasiswa';
$contentView = dirname(__DIR__) . '/app/views/pages/mahasiswa.php';

require dirname(__DIR__) . '/app/views/layouts/app.php';
