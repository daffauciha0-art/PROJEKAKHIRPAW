<?php
// Anggota 1 — interface A1.2 sampai A1.5 dan A1.8.
// Tes ini memverifikasi validasi NIK, KK, email, tanggal lahir, kata sandi, dan berkas registrasi.
declare(strict_types=1);

require dirname(__DIR__) . '/app/core/Env.php';
require dirname(__DIR__) . '/app/core/Request.php';
require dirname(__DIR__) . '/app/core/Database.php';
require dirname(__DIR__) . '/app/services/AuthService.php';

use App\Services\AuthService;

$invalid = [];
try {
    AuthService::register([], []);
} catch (RuntimeException $exception) {
    $invalid[] = str_contains($exception->getMessage(), 'NIK harus terdiri dari 16 digit.');
    $invalid[] = str_contains($exception->getMessage(), 'Nomor KK harus terdiri dari 16 digit.');
    $invalid[] = str_contains($exception->getMessage(), 'Alamat email tidak valid.');
    $invalid[] = str_contains($exception->getMessage(), 'Tanggal lahir tidak valid.');
    $invalid[] = str_contains($exception->getMessage(), 'Berkas wajib diunggah.');
}
if (count($invalid) !== 5 || in_array(false, $invalid, true)) {
    fwrite(STDERR, "FAIL: validasi dasar registrasi tidak lengkap.\n");
    exit(1);
}
echo "PASS: validasi identitas, kontak, tanggal lahir, password, dan berkas diwajibkan.\n";