<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

if (current_user() !== null) {
    redirect('mahasiswa.php');
}

redirect('login.php');
