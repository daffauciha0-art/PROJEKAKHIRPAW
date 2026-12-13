<?php
// Anggota 6 (A6.1-A6.10): infrastruktur data bersama untuk akses database seluruh modul.
// Bagian ini menyediakan koneksi PDO, query aman, dan transaksi bersarang.
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;

// Anggota 6: mengelola koneksi dan transaksi database pusat portal.
final class Database
{
    private static ?PDO $connection = null;
    private static int $transactionDepth = 0;

    // Anggota 6: membuat atau mengembalikan satu koneksi PDO bersama berdasarkan konfigurasi .env.
    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }
        Env::load(dirname(__DIR__, 2) . '/.env');
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            Env::get('DB_HOST', '127.0.0.1'),
            Env::get('DB_PORT', '3306'),
            Env::get('DB_NAME', 'portal_desa')
        );
        self::$connection = new PDO($dsn, Env::get('DB_USER', 'root'), Env::get('DB_PASS', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
        self::$connection->exec("SET time_zone = '+07:00'");
        return self::$connection;
    }

    // Anggota 6: menyiapkan dan menjalankan kueri SQL dengan parameter terikat.
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $bindings = [];

        // PDO native MySQL tidak mendukung penggunaan nama placeholder yang sama
        // lebih dari sekali (misalnya :q pada beberapa klausa LIKE).
        // Beri nama unik pada kemunculan berikutnya agar kueri tetap aman.
        $occurrences = [];
        $sql = preg_replace_callback('/:([A-Za-z_][A-Za-z0-9_]*)/', static function (array $match) use (&$occurrences, &$bindings, $params): string {
            $name = $match[1];
            $occurrences[$name] = ($occurrences[$name] ?? 0) + 1;
            $occurrence = $occurrences[$name];

            $uniqueName = $occurrence === 1 ? $name : $name . '__' . $occurrence;
            if (array_key_exists($name, $params)) {
                $bindings[$uniqueName] = $params[$name];
            } elseif (array_key_exists(':' . $name, $params)) {
                $bindings[$uniqueName] = $params[':' . $name];
            }

            return ':' . $uniqueName;
        }, $sql) ?? $sql;

        $statement = self::connection()->prepare($sql);
        $statement->execute($bindings);
        return $statement;
    }

    // Anggota 6: mengambil satu baris hasil kueri SQL sebagai array asosiatif.
    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return is_array($row) ? $row : null;
    }

    // Anggota 6: mengambil semua baris hasil kueri SQL sebagai array dari array asosiatif.
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    // Anggota 6: menjalankan blok kode dalam transaksi, mendukung penyimpanan dan pengembalian.
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $savepoint = 'portal_' . self::$transactionDepth;
        if (self::$transactionDepth === 0) {
            $pdo->beginTransaction();
        } else {
            $pdo->exec('SAVEPOINT ' . $savepoint);
        }
        self::$transactionDepth++;
        try {
            $result = $callback($pdo);
            self::$transactionDepth--;
            if (self::$transactionDepth === 0) {
                $pdo->commit();
            } else {
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            }
            return $result;
        } catch (\Throwable $exception) {
            self::$transactionDepth--;
            if (self::$transactionDepth === 0 && $pdo->inTransaction()) {
                $pdo->rollBack();
            } elseif (self::$transactionDepth > 0) {
                $pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
            }
            throw $exception;
        }
    }
}