<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

if ($argc !== 5) {
    fwrite(STDERR, "Pemakaian: php database/create_staff.php \"Nama Petugas\" email password pegawai|pengurus\n");
    exit(1);
}

$name = trim($argv[1]);
$email = strtolower(trim($argv[2]));
$password = $argv[3];
$role = strtolower(trim($argv[4]));
if (
    strlen($name) < 3
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($password) < 12
    || !in_array($role, ['pegawai', 'pengurus'], true)
) {
    fwrite(STDERR, "Nama/email tidak valid, password minimal 12 karakter, dan peran harus pegawai atau pengurus.\n");
    exit(1);
}

$stmt = db()->prepare('INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)');
try {
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        fwrite(STDERR, "Email tersebut sudah terdaftar.\n");
        exit(1);
    }
    throw $exception;
}

fwrite(STDOUT, "Akun {$role} berhasil dibuat untuk {$email}.\n");
