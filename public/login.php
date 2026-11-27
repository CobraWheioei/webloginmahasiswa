<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

require_guest();

$kelompok = [
    'id'          => 1,
    'kode'        => 'K6',
    'nama'        => 'Kelompok 6',
    'mata_kuliah' => 'Struktur Data',
    'kelas'       => 'I253C',
    'kampus'      => 'Kampus Kelompok 6 (Konfigurasi Lokal)',
];

try {
    $kelompok = KelompokModel::getDefault();
} catch (Throwable $e) {
    log_app_error($e, 'LoginLoadKelompok');
}

$oldEmail = '';
$rememberChecked = false;
$fieldErrors = [];
$alertType = null;
$alertMessage = null;

if ($warningFlash = get_flash('warning')) {
    $alertType = 'warning';
    $alertMessage = (string) $warningFlash;
} elseif ($successFlash = get_flash('success')) {
    $alertType = 'success';
    $alertMessage = (string) $successFlash;
}

if (is_post()) {
    $oldEmail = trim((string) ($_POST['email'] ?? ''));
    $rememberChecked = !empty($_POST['remember']) && (string) $_POST['remember'] === '1';

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $alertType = 'error';
        $alertMessage = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang dan coba kembali.';
    } else {
        $validation = validate_login_input($_POST);
        $oldEmail = $validation['email'] !== '' ? $validation['email'] : $oldEmail;

        if (!$validation['valid']) {
            http_response_code(422);
            $fieldErrors = $validation['errors'];
            $alertType = 'error';
            $alertMessage = 'Mohon periksa kembali masukan alamat email dan kata sandi Anda.';
        } else {
            try {
                $result = attempt_login(
                    $validation['email'],
                    $validation['password'],
                    $validation['remember']
                );

                if ($result['ok']) {
                    set_flash('login_success', true);
                    redirect('mahasiswa.php');
                }

                http_response_code(isset($result['retry_after_sec']) ? 429 : 401);
                $alertType = 'error';
                $alertMessage = $result['message'];
            } catch (Throwable $e) {
                log_app_error($e, 'LoginAttempt');
                http_response_code(500);
                $alertType = 'error';
                $alertMessage = 'Terjadi gangguan koneksi ke layanan data. Pastikan basis data aktif dan telah dikonfigurasi.';
            }
        }
    }
}

$pageTitle = 'Masuk — Portal Mahasiswa ' . $kelompok['nama'];
$contentView = dirname(__DIR__) . '/app/views/pages/login.php';

require dirname(__DIR__) . '/app/views/layouts/auth.php';
