<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../includes/app.php';
try {
    $username = $argv[1] ?? '';
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/',$username)) {
        throw new InvalidArgumentException('Gunakan nama pengguna 3–60 karakter (huruf, angka, titik, garis bawah atau minus).');
    }
    $password = getenv('SEHATDEKAT_ADMIN_PASSWORD');
    if (!$password || strlen($password)<12 || strlen($password)>72) {
        throw new InvalidArgumentException('Isi SEHATDEKAT_ADMIN_PASSWORD dengan kata sandi 12–72 byte.');
    }
    run('INSERT INTO users (username,password_hash) VALUES (?,?)',[$username,password_hash($password,PASSWORD_DEFAULT)]);
    fwrite(STDOUT,"Akun administrator dibuat.\n");
} catch (Throwable $error) {
    fwrite(STDERR,$error instanceof InvalidArgumentException ? $error->getMessage().PHP_EOL : "Akun gagal dibuat. Periksa koneksi atau nama pengguna yang sudah terdaftar.\n");
    exit(1);
}
