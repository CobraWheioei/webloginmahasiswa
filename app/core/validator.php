<?php
declare(strict_types=1);

/**
 * Validasi input sisi server untuk formulir autentikasi.
 */

/**
 * Memvalidasi masukan login dan mengembalikan hasil terstruktur.
 *
 * @param array<string, mixed> $input
 * @return array{valid: bool, email: string, password: string, remember: bool, errors: array<string, string>}
 */
function validate_login_input(array $input): array
{
    $rawEmail = trim((string) ($input['email'] ?? ''));
    $email = mb_strtolower($rawEmail, 'UTF-8');
    $password = (string) ($input['password'] ?? '');
    $remember = !empty($input['remember']) && (string) $input['remember'] === '1';

    $errors = [];

    if ($email === '') {
        $errors['email'] = 'Alamat email wajib diisi.';
    } elseif (strlen($email) > 120 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Format alamat email tidak valid.';
    }

    if ($password === '') {
        $errors['password'] = 'Kata sandi wajib diisi.';
    } elseif (strlen($password) > 72) {
        // Bcrypt memotong pada 72 byte; tolak eksplisit agar perilaku konsisten dan aman.
        $errors['password'] = 'Kata sandi maksimal 72 karakter.';
    }

    return [
        'valid'    => $errors === [],
        'email'    => $email,
        'password' => $password,
        'remember' => $remember,
        'errors'   => $errors,
    ];
}
