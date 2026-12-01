<?php
// Infrastruktur bersama seluruh anggota — khususnya Anggota 1 (A1.2-A1.8) untuk sesi login dan flash message.
declare(strict_types=1);

namespace App\Core;

// Mengelola sesi pengguna, pesan sekali tampil, dan regenerasi ID sesi.
final class Session
{
    public static function start(): void
    {
        date_default_timezone_set('Asia/Jakarta');
        session_name('portal_sid');
        session_set_cookie_params([
            'httponly' => true,
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, ?string $value = null): ?string
    {
        if ($value !== null) {
            $_SESSION['flash'][$key] = $value;
            return null;
        }
        $message = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return is_string($message) ? $message : null;
    }

    public static function clear(): void
    {
        $_SESSION = [];
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }
}