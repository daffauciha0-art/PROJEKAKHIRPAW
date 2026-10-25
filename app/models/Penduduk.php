<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Penduduk
{
    public static function paginate(string $query, int $page = 1, int $perPage = 10): array
    {
        $allowed = [10, 25, 50, 100];
        if (!in_array($perPage, $allowed, true)) $perPage = 10;
        $page = max(1, $page);
        $search = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $query) . '%';
        $where = 'p.deleted_at IS NULL AND (:q1 = :empty1 OR p.nik LIKE :q2 OR p.nama LIKE :q3 OR kk.no_kk LIKE :q4)';
        $params = ['q1' => $query, 'empty1' => '', 'q2' => $search, 'q3' => $search, 'q4' => $search];
        $total = (int) Database::fetch('SELECT COUNT(*) AS total FROM penduduk p JOIN kartu_keluarga kk ON kk.id = p.kk_id WHERE ' . $where, $params)['total'];
        $offset = ($page - 1) * $perPage;
        $rows = Database::fetchAll('SELECT p.id, p.nik, p.nama, p.jenis_kelamin, p.tanggal_lahir, p.pekerjaan, p.status_hidup, kk.no_kk, w.nama AS rt FROM penduduk p JOIN kartu_keluarga kk ON kk.id = p.kk_id JOIN wilayah w ON w.id = kk.wilayah_id WHERE ' . $where . ' ORDER BY p.nama LIMIT ' . $perPage . ' OFFSET ' . $offset, $params);
        return ['data' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'last_page' => max(1, (int) ceil($total / $perPage))];
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT p.* FROM penduduk p WHERE p.id = :id AND p.deleted_at IS NULL LIMIT 1', ['id' => $id]);
    }

    public static function create(array $data): int
    {
        $fillable = ['nik', 'kk_id', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'tempat_lahir', 'pekerjaan', 'status_hidup', 'hubungan_keluarga'];
        $values = array_intersect_key($data, array_flip($fillable));
        $columns = array_keys($values);
        $placeholders = array_map(static fn(string $column): string => ':' . $column, $columns);
        Database::query('INSERT INTO penduduk (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')', $values);
        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): int
    {
        $fillable = ['nik', 'kk_id', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'tempat_lahir', 'pekerjaan', 'status_hidup', 'hubungan_keluarga'];
        $values = array_intersect_key($data, array_flip($fillable));
        $sets = [];
        foreach (array_keys($values) as $column) $sets[] = $column . ' = :' . $column;
        $values['id'] = $id;
        return Database::query('UPDATE penduduk SET ' . implode(', ', $sets) . ' WHERE id = :id AND deleted_at IS NULL', $values)->rowCount();
    }

    public static function softDelete(int $id): int
    {
        return Database::query('UPDATE penduduk SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL', ['id' => $id])->rowCount();
    }
}