<?php
// Infrastruktur bersama seluruh anggota (A1-A6), terutama keamanan sistem milik Anggota 6.
// Script ini membuat APP_KEY acak dan memperbaruinya pada file konfigurasi .env.
declare(strict_types=1);

$envPath = dirname(__DIR__) . '/.env';
$examplePath = dirname(__DIR__) . '/.env.example';
if (!is_file($envPath)) {
    if (!copy($examplePath, $envPath)) {
        fwrite(STDERR, "Tidak dapat membuat .env dari .env.example.\n");
        exit(1);
    }
}
$contents = file_get_contents($envPath);
if (!is_string($contents)) {
    fwrite(STDERR, "Tidak dapat membaca .env.\n");
    exit(1);
}
$key = base64_encode(random_bytes(32));
$updated = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=' . $key, $contents, 1, $count);
if (!is_string($updated) || $count !== 1 || file_put_contents($envPath, $updated, LOCK_EX) === false) {
    fwrite(STDERR, "Tidak dapat memperbarui APP_KEY di .env.\n");
    exit(1);
}
echo "APP_KEY dibuat di .env. Simpan rahasia ini dan jangan bagikan.\n";