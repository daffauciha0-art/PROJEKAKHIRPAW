<?php
// Pengujian bersama seluruh anggota (A1-A6); terutama verifikasi halaman publik milik Anggota 1.
// Tes ini memeriksa status HTTP, teks halaman, aset statis, dan perlindungan POST tanpa CSRF.
declare(strict_types=1);

$baseUrl = $argv[1] ?? 'http://127.0.0.1:8000';
$checks = [
    '/' => ['200', 'Urus kebutuhan desa'],
    '/login' => ['200', 'Masuk ke akun'],
    '/bantuan' => ['200', 'Ada yang bisa kami bantu'],
    '/verifikasi' => ['200', 'Verifikasi surat digital'],
    '/css/style.css' => ['200', '--forest-deep'],
    '/js/app.js' => ['200', 'DOMContentLoaded'],
    '/img/hero.svg' => ['200', '<svg'],
    '/admin' => ['302', ''],
    '/tidak-ada' => ['404', 'Halaman tidak ditemukan'],
];
$failed = 0;
foreach ($checks as $path => [$expectedStatus, $expectedText]) {
    $context = stream_context_create(['http' => ['ignore_errors' => true, 'follow_location' => 0]]);
    $body = file_get_contents(rtrim($baseUrl, '/') . $path, false, $context);
    $status = '0';
    foreach ($http_response_header ?? [] as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $matches) === 1) {
            $status = $matches[1];
            break;
        }
    }
    $passed = $status === $expectedStatus && ($expectedText === '' || str_contains((string) $body, $expectedText));
    printf("%s %s: expected %s, received %s\n", $passed ? 'PASS' : 'FAIL', $path, $expectedStatus, $status);
    if (!$passed) {
        $failed++;
    }
}
$csrfContext = stream_context_create(['http' => [
    'method' => 'POST',
    'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
    'content' => http_build_query(['identifier' => 'warga@example.test', 'password' => 'salah']),
    'ignore_errors' => true,
    'follow_location' => 0,
]]);
file_get_contents(rtrim($baseUrl, '/') . '/login', false, $csrfContext);
$csrfStatus = '0';
foreach ($http_response_header ?? [] as $header) {
    if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $matches) === 1) {
        $csrfStatus = $matches[1];
        break;
    }
}
$csrfPassed = $csrfStatus === '419';
printf("%s POST without CSRF: expected 419, received %s\n", $csrfPassed ? 'PASS' : 'FAIL', $csrfStatus);
if (!$csrfPassed) {
    $failed++;
}
exit($failed === 0 ? 0 : 1);