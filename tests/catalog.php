<?php
// Pengujian bersama seluruh anggota: Anggota 1 (A1.*) sampai Anggota 6 (A6.*).
// Tes ini memastikan katalog memuat tepat 60 interface dengan module, role, dan path yang valid.
declare(strict_types=1);

$catalog = require dirname(__DIR__) . '/config/interfaces.php';
$expectedModules = ['publik', 'warga', 'akun', 'operator', 'pengelola', 'kades', 'admin'];
$errors = [];
if (count($catalog) !== 60) $errors[] = 'Katalog harus memuat tepat 60 interface.';
foreach (range(1, 6) as $member) {
    foreach (range(1, 10) as $screen) {
        $id = 'A' . $member . '.' . $screen;
        if (!isset($catalog[$id])) $errors[] = "Interface {$id} tidak ada.";
    }
}
$paths = [];
foreach ($catalog as $id => $interface) {
    if (!in_array($interface['module'], $expectedModules, true)) $errors[] = "Modul tidak dikenal pada {$id}.";
    if (!str_starts_with($interface['path'], '/')) $errors[] = "Path {$id} harus absolut.";
    if ($interface['role'] !== null && $interface['role'] !== 'any' && !in_array($interface['role'], ['warga', 'operator_surat', 'pengelola_bansos', 'kepala_desa', 'super_admin'], true)) $errors[] = "Role {$id} tidak valid.";
    if (isset($paths[$interface['path']]) && !in_array($interface['path'], ['/', '/verifikasi', '/dashboard', '/operator', '/pengelola', '/kades', '/admin'], true)) $errors[] = "Path duplikat {$interface['path']}.";
    $paths[$interface['path']] = true;
}
if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}
echo "PASS: 60 interface katalog lengkap; role dan path valid.\n";
