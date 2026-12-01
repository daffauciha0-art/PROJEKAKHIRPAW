<?php
// Infrastruktur bersama — Anggota 1 (A1.1-A1.10) sampai Anggota 6 (A6.1-A6.10).
// Berkas ini membaca pengaturan aplikasi dari file .env tanpa mengubah format nilai.
declare(strict_types=1);

namespace App\Core;

// Membaca dan menyimpan pasangan konfigurasi kunci-nilai untuk seluruh aplikasi.
final class Env
{
    private static array $values = [];

    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            self::$values[trim($key)] = trim(trim($value), " \t\n\r\0\x0B\"'");
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::$values[$key] ?? $default;
    }
}