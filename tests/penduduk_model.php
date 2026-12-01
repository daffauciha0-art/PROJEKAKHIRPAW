<?php
// Anggota 6 — interface A6.2 (Data Penduduk) dan A6.3 (Kartu Keluarga).
// Tes ini memeriksa create, pencarian/paginasi, update, dan soft-delete model penduduk.
declare(strict_types=1);

require dirname(__DIR__) . '/app/core/Env.php';
require dirname(__DIR__) . '/app/core/Database.php';
require dirname(__DIR__) . '/app/models/Penduduk.php';

use App\Core\Database;
use App\Models\Penduduk;

$pdo = Database::connection();
$region = Database::fetch("SELECT id FROM wilayah WHERE tingkat = 'rt' AND deleted_at IS NULL ORDER BY id LIMIT 1");
if (!$region) throw new RuntimeException('Master RT demo tidak tersedia.');
$suffix = str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
$familyNumber = '35007777' . $suffix;
$nik = '35006666' . $suffix;
$familyId = null;
$personId = null;
try {
    $pdo->beginTransaction();
    Database::query('INSERT INTO kartu_keluarga (no_kk, wilayah_id, alamat) VALUES (:no_kk, :wilayah_id, :alamat)', ['no_kk' => $familyNumber, 'wilayah_id' => $region['id'], 'alamat' => 'Alamat tes model']);
    $familyId = (int) $pdo->lastInsertId();
    $personId = Penduduk::create(['nik' => $nik, 'kk_id' => $familyId, 'nama' => 'Penduduk Uji', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1992-02-02', 'tempat_lahir' => 'Sukamaju', 'pekerjaan' => 'Penguji']);
    $result = Penduduk::paginate('Penduduk Uji', 1, 10);
    if ($result['total'] !== 1 || ($result['data'][0]['nik'] ?? '') !== $nik) throw new RuntimeException('Pencarian/paginasi penduduk tidak menemukan record uji.');
    Penduduk::update($personId, ['nama' => 'Penduduk Uji Diubah']);
    if ((Penduduk::find($personId)['nama'] ?? '') !== 'Penduduk Uji Diubah') throw new RuntimeException('Update penduduk gagal.');
    if (Penduduk::softDelete($personId) !== 1 || Penduduk::find($personId) !== null) throw new RuntimeException('Soft delete penduduk gagal.');
    $pdo->rollBack();
    echo "PASS: create, paginasi/search, update, dan soft-delete model penduduk.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}