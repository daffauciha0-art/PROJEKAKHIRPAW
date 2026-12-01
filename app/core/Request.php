<?php
// Infrastruktur bersama seluruh anggota — pembacaan data POST, GET, unggahan, server, dan alamat klien.
declare(strict_types=1);

namespace App\Core;

// Melindungi controller agar tidak mengakses superglobal PHP secara langsung.
final class Request
{
    public static function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    public static function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public static function server(string $key, mixed $default = null): mixed
    {
        return $_SERVER[$key] ?? $default;
    }

    public static function file(string $key): ?array
    {
        $file = $_FILES[$key] ?? null;
        return is_array($file) ? $file : null;
    }

    public static function ip(): string
    {
        return (string) self::server('REMOTE_ADDR', '');
    }

    public static function userAgent(): string
    {
        return substr((string) self::server('HTTP_USER_AGENT', ''), 0, 255);
    }
}