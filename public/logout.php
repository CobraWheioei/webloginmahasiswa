<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan. Gunakan tombol Keluar pada aplikasi.');
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Token keamanan CSRF tidak valid.');
}

logout_current_user();
redirect('login.php');
