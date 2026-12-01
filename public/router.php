<?php
// Infrastruktur bersama seluruh anggota (A1-A6).
// Router ini melayani berkas statis dan mengarahkan URL aplikasi ke public/index.php.
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}
require __DIR__ . '/index.php';