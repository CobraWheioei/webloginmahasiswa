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

$dashboardMembers = [];
$memberCount = 0;

try {
    $dashboardMembers = MahasiswaModel::getForDashboard((int) $kelompok['id']);
    $memberCount = count($dashboardMembers);
} catch (Throwable $e) {
    log_app_error($e, 'DashboardLoadMembers');
}

$pageTitle = 'Beranda — Portal Mahasiswa ' . $kelompok['nama'];
$pageCss = 'dashboard.css';
$activeNav = 'beranda';
$breadcrumbCurrent = 'Beranda';
$footerRightText = $kelompok['kampus'];
$contentView = dirname(__DIR__) . '/app/views/pages/dashboard.php';

require dirname(__DIR__) . '/app/views/layouts/app.php';
