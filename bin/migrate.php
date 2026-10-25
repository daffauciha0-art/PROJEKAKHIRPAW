<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/core/Env.php';
require dirname(__DIR__) . '/app/core/Database.php';

use App\Core\Database;
use App\Core\Env;

Env::load(dirname(__DIR__) . '/.env');
if (!is_file(dirname(__DIR__) . '/.env')) {
    fwrite(STDERR, "File .env belum ada. Salin dari .env.example lalu sesuaikan DB_* terlebih dahulu.\n");
    exit(1);
}

try {
    $pdo = Database::connection();
    $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (nama_file VARCHAR(255) NOT NULL PRIMARY KEY, dijalankan_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
    if (!is_string($schema)) {
        throw new RuntimeException('File database/schema.sql tidak dapat dibaca.');
    }
    foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
        $pdo->exec($statement);
    }
    $headForeignKey = $pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'kartu_keluarga' AND CONSTRAINT_NAME = 'fk_kartu_keluarga_kepala'")->fetchColumn();
    if (!$headForeignKey) {
        $pdo->exec('ALTER TABLE kartu_keluarga ADD CONSTRAINT fk_kartu_keluarga_kepala FOREIGN KEY (kepala_penduduk_id) REFERENCES penduduk(id) ON DELETE RESTRICT');
    }
    echo "Baseline schema berhasil diterapkan.\n";
    foreach (glob(dirname(__DIR__) . '/database/migrations/*.sql') ?: [] as $migration) {
        $name = basename($migration);
        $check = $pdo->prepare('SELECT nama_file FROM schema_migrations WHERE nama_file = :name');
        $check->execute(['name' => $name]);
        if ($check->fetchColumn()) {
            continue;
        }
        $pdo->beginTransaction();
        try {
            foreach (array_filter(array_map('trim', explode(';', (string) file_get_contents($migration)))) as $statement) {
                $pdo->exec($statement);
            }
            $insert = $pdo->prepare('INSERT INTO schema_migrations (nama_file, dijalankan_at) VALUES (:name, NOW())');
            $insert->execute(['name' => $name]);
            $pdo->commit();
            echo "Migrasi diterapkan: {$name}\n";
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Migrasi gagal: ' . $exception->getMessage() . "\n");
    exit(1);
}