<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/core/Env.php';
require dirname(__DIR__) . '/app/core/Database.php';
require dirname(__DIR__) . '/app/helpers/interface_renderer.php';

use App\Core\Database;
use App\Core\Env;

if (!extension_loaded('curl')) {
    fwrite(STDERR, "Ekstensi cURL diperlukan.\n");
    exit(2);
}
Env::load(dirname(__DIR__) . '/.env');
$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$cookie = tempnam(sys_get_temp_dir(), 'portal-a2-cookie-');
$managerCookie = tempnam(sys_get_temp_dir(), 'portal-a4-cookie-');
$pdf = tempnam(sys_get_temp_dir(), 'portal-a2-pdf-');
file_put_contents($pdf, "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\n%%EOF");
$letterIds = [];
$benefitIds = [];
$storedFiles = [];
$testProgramId = null;
$request = static function (string $path, ?array $fields = null) use ($baseUrl, $cookie): array {
    $handle = curl_init($baseUrl . $path);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 15,
    ]);
    if ($fields !== null) {
        curl_setopt($handle, CURLOPT_POST, true);
        curl_setopt($handle, CURLOPT_POSTFIELDS, $fields);
    }
    $response = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    $headers = is_string($response) ? substr($response, 0, $headerSize) : '';
    $body = is_string($response) ? substr($response, $headerSize) : '';
    curl_close($handle);
    return [$status, $body, $headers];
};
$managerRequest = static function (string $path, ?array $fields = null) use ($baseUrl, $managerCookie): array {
    $handle = curl_init($baseUrl . $path);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEFILE => $managerCookie,
        CURLOPT_COOKIEJAR => $managerCookie,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 15,
    ]);
    if ($fields !== null) {
        curl_setopt($handle, CURLOPT_POST, true);
        curl_setopt($handle, CURLOPT_POSTFIELDS, $fields);
    }
    $response = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    $headers = is_string($response) ? substr($response, 0, $headerSize) : '';
    $body = is_string($response) ? substr($response, $headerSize) : '';
    curl_close($handle);
    return [$status, $body, $headers];
};
$assert = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};
$csrf = static function (string $body) use ($assert): string {
    $assert(preg_match('/name="_csrf" value="([^"]+)"/', $body, $matches) === 1, 'Token CSRF tidak ditemukan.');
    return $matches[1];
};

try {
    $user = Database::fetch("SELECT id, penduduk_id FROM users WHERE email = 'warga1@desa.test' AND status = 'aktif' LIMIT 1");
    $foreignSubject = Database::fetch("SELECT penduduk_id FROM users WHERE email = 'kades@desa.test' LIMIT 1");
    $generalType = Database::fetch("SELECT id FROM jenis_surat WHERE kode = 'SKD' AND aktif = 1 LIMIT 1");
    $specialType = Database::fetch("SELECT id FROM jenis_surat WHERE kode = 'PINDAH' AND aktif = 1 LIMIT 1");
    $assert($user && $foreignSubject && $generalType && $specialType, 'Data demo A2 belum tersedia; jalankan migrasi dan seeder.');
    $testProgramCode = 'TST-' . strtoupper(bin2hex(random_bytes(5)));
    Database::query("INSERT INTO program_bansos (kode, nama, deskripsi, jenis_bantuan, periode_nama, tahun, kuota, buka_at, tutup_at, status) VALUES (:kode, 'Program Tes Integrasi', 'Data sementara untuk tes A2.', 'tunai', 'Tes', 2026, 10, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 1 DAY), 'dibuka')", ['kode' => $testProgramCode]);
    $testProgramId = (int) Database::connection()->lastInsertId();
    Database::query("INSERT INTO persyaratan_bansos (program_id, nama, deskripsi, wajib, tipe_berkas, maks_ukuran_kb) VALUES (:program_id, 'Dokumen tes wajib', 'Lampiran sementara tes.', 1, 'pdf,jpg,png', 2048)", ['program_id' => $testProgramId]);
    $program = ['id' => $testProgramId];

    [$status, $loginPage] = $request('/login');
    $token = $csrf($loginPage);
    [$status] = $request('/login', ['_csrf' => $token, 'identifier' => 'warga1@desa.test', 'password' => 'Demo@12345']);
    $assert($status === 302, 'Login warga demo gagal.');

    $beforeCount = (int) (Database::fetch('SELECT COUNT(*) AS jumlah FROM pengajuan_surat WHERE pemohon_user_id = :id', ['id' => $user['id']])['jumlah'] ?? 0);
    [$status, $formPage] = $request('/warga/surat/ajukan-umum');
    $token = $csrf($formPage);
    [$status] = $request('/warga/surat/ajukan-umum', [
        '_csrf' => $token,
        'jenis_surat_id' => $generalType['id'],
        'subjek_penduduk_id' => $foreignSubject['penduduk_id'],
        'keperluan' => 'Tes subjek di luar KK',
    ]);
    $afterRejectedCount = (int) (Database::fetch('SELECT COUNT(*) AS jumlah FROM pengajuan_surat WHERE pemohon_user_id = :id', ['id' => $user['id']])['jumlah'] ?? 0);
    $assert($status === 302 && $afterRejectedCount === $beforeCount, 'Subjek di luar KK tidak ditolak.');

    [$status, $formPage] = $request('/warga/surat/ajukan-umum');
    $token = $csrf($formPage);
    [$status, , $headers] = $request('/warga/surat/ajukan-umum', [
        '_csrf' => $token,
        'jenis_surat_id' => $generalType['id'],
        'subjek_penduduk_id' => $user['penduduk_id'],
        'keperluan' => 'Keperluan uji integrasi',
    ]);
    $assert($status === 302 && preg_match('#Location: /warga/pengajuan/berkas\?id=(\d+)#', $headers, $matches) === 1, 'Draft surat umum gagal dibuat.');
    $letterId = (int) $matches[1];
    $letterIds[] = $letterId;
    $requirement = Database::fetch('SELECT id FROM persyaratan_surat WHERE jenis_surat_id = :id LIMIT 1', ['id' => $generalType['id']]);
    $assert($requirement !== null, 'Persyaratan demo surat tidak ditemukan.');
    [$status, $uploadPage] = $request('/warga/pengajuan/berkas?id=' . $letterId);
    $assert($status === 200, 'Halaman upload draft tidak dapat dibuka.');
    [$status] = $request('/warga/pengajuan/berkas', [
        '_csrf' => $csrf($uploadPage),
        'pengajuan_id' => $letterId,
        'persyaratan_id' => $requirement['id'],
        'aksi' => 'unggah',
        'berkas' => new CURLFile($pdf, 'application/pdf', 'identitas.pdf'),
    ]);
    $assert($status === 302, 'Upload persyaratan gagal.');
    $storedFile = Database::fetch('SELECT path FROM berkas_surat WHERE pengajuan_id = :id LIMIT 1', ['id' => $letterId]);
    $assert($storedFile !== null, 'Record berkas tidak tersimpan.');
    $storedFiles[] = dirname(__DIR__) . '/' . $storedFile['path'];
    [$status, $uploadPage] = $request('/warga/pengajuan/berkas?id=' . $letterId);
    [$status] = $request('/warga/pengajuan/berkas', [
        '_csrf' => $csrf($uploadPage),
        'pengajuan_id' => $letterId,
        'aksi' => 'kirim',
    ]);
    $letter = Database::fetch('SELECT status FROM pengajuan_surat WHERE id = :id AND pemohon_user_id = :user_id', ['id' => $letterId, 'user_id' => $user['id']]);
    $assert($status === 302 && ($letter['status'] ?? '') === 'diajukan', 'Pengajuan surat tidak berpindah ke status diajukan.');

    [$status, $formPage] = $request('/warga/surat/ajukan-khusus');
    [$status, , $headers] = $request('/warga/surat/ajukan-khusus', [
        '_csrf' => $csrf($formPage),
        'jenis_surat_id' => $specialType['id'],
        'subjek_penduduk_id' => $user['penduduk_id'],
        'alamat_tujuan' => 'Jalan Uji No. 10',
        'keperluan' => 'Pindah domisili untuk uji integrasi',
    ]);
    $assert($status === 302 && preg_match('#Location: /warga/pengajuan/berkas\?id=(\d+)#', $headers, $matches) === 1, 'Draft surat khusus gagal dibuat.');
    $letterIds[] = (int) $matches[1];

    [$status, $formPage] = $request('/warga/bansos/daftar');
    $benefitFields = [
        '_csrf' => $csrf($formPage),
        'program_id' => $program['id'],
        'jumlah_tanggungan' => '2',
        'penghasilan' => '2500000',
        'kondisi_rumah' => 'Layak sederhana',
        'alasan' => 'Uji integrasi bantuan',
    ];
    [$status, , $headers] = $request('/warga/bansos/daftar', $benefitFields);
    $assert($status === 302 && preg_match('#Location: /warga/bansos/daftar\?id=(\d+)#', $headers, $matches) === 1, 'Draft pendaftaran bansos gagal dibuat.');
    $benefitId = (int) $matches[1];
    $benefitIds[] = $benefitId;
    $benefitRequirement = Database::fetch('SELECT id FROM persyaratan_bansos WHERE program_id = :id LIMIT 1', ['id' => $program['id']]);
    $assert($benefitRequirement !== null, 'Persyaratan demo bansos tidak ditemukan.');
    $benefitDraft = Database::fetch('SELECT id, status, program_id, pemohon_user_id FROM pendaftaran_bansos WHERE id = :id', ['id' => $benefitId]);
    $assert($benefitDraft && $benefitDraft['status'] === 'draft' && (int) $benefitDraft['pemohon_user_id'] === (int) $user['id'], 'Draft bansos tidak cocok: ' . json_encode(['id' => $benefitId, 'user_id' => $user['id'], 'draft' => $benefitDraft]));
    [$status, $benefitPage] = $request('/warga/bansos/daftar?id=' . $benefitId);
    [$status] = $request('/warga/bansos/daftar', [
        '_csrf' => $csrf($benefitPage),
        'pendaftaran_id' => $benefitId,
        'persyaratan_id' => $benefitRequirement['id'],
        'aksi' => 'unggah',
        'berkas' => new CURLFile($pdf, 'application/pdf', 'dokumen-keluarga.pdf'),
    ]);
    $assert($status === 302, 'Upload dokumen bansos gagal.');
    $benefitFile = Database::fetch('SELECT path FROM berkas_bansos WHERE pendaftaran_id = :id LIMIT 1', ['id' => $benefitId]);
    if ($benefitFile === null) {
        [, $uploadResultPage] = $request('/warga/bansos/daftar?id=' . $benefitId);
        preg_match('/class="alert alert--error" role="alert">(.*?)<\/div>/s', $uploadResultPage, $errorMatch);
        throw new RuntimeException('Record berkas bansos tidak tersimpan: ' . html_entity_decode(strip_tags($errorMatch[1] ?? 'redirect tanpa pesan error'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
    $storedFiles[] = dirname(__DIR__) . '/' . $benefitFile['path'];
    $benefitFileId = (int) (Database::fetch('SELECT id FROM berkas_bansos WHERE pendaftaran_id = :id LIMIT 1', ['id' => $benefitId])['id'] ?? 0);
    $assert($benefitFileId > 0, 'ID lampiran bansos tidak tersedia.');
    [$status, $benefitPage] = $request('/warga/bansos/daftar?id=' . $benefitId);
    [$status] = $request('/warga/bansos/daftar', [
        '_csrf' => $csrf($benefitPage),
        'pendaftaran_id' => $benefitId,
        'aksi' => 'kirim',
    ]);
    $benefit = Database::fetch('SELECT id, status FROM pendaftaran_bansos WHERE id = :id AND pemohon_user_id = :user_id', ['id' => $benefitId, 'user_id' => $user['id']]);
    $assert($status === 302 && ($benefit['status'] ?? '') === 'diajukan', 'Pendaftaran bansos tidak berpindah ke status diajukan.');
    $managerRows = interface_rows('A4.2', '');
    $assert(count(array_filter($managerRows, static fn (array $row): bool => (int) $row['id'] === $benefitId)) === 1, 'Pendaftaran yang dikirim tidak muncul di daftar pengelola A4.2.');
    [$status, $managerLogin] = $managerRequest('/login');
    [$status] = $managerRequest('/login', ['_csrf' => $csrf($managerLogin), 'identifier' => 'pengelola@desa.test', 'password' => 'Demo@12345']);
    $assert($status === 302, 'Login pengelola demo gagal.');
    [$status, $reviewQueue] = $managerRequest('/pengelola/pendaftar/verifikasi');
    $assert($status === 200 && str_contains($reviewQueue, (string) $benefitId) && str_contains($reviewQueue, 'Tinjau'), 'Pendaftaran tidak tampil pada antrean verifikasi A4.3.');
    [$status, $reviewDetail] = $managerRequest('/pengelola/pendaftar/verifikasi?id=' . $benefitId);
    $assert($status === 200 && str_contains($reviewDetail, 'Program Tes Integrasi') && str_contains($reviewDetail, 'Dokumen tes wajib') && str_contains($reviewDetail, 'Buka berkas'), 'Detail pendaftar atau lampiran tidak tampil di A4.3.');
    [$fileStatus, $fileBody, $fileHeaders] = $managerRequest('/pengelola/pendaftar/verifikasi?berkas=' . $benefitFileId);
    $assert($fileStatus === 200 && str_contains($fileHeaders, 'Content-Type: application/pdf') && str_starts_with($fileBody, '%PDF-1.4'), 'Pengelola tidak dapat membuka lampiran secara privat.');
    [$wargaFileStatus] = $request('/pengelola/pendaftar/verifikasi?berkas=' . $benefitFileId);
    $assert($wargaFileStatus === 403, 'Akses lampiran pengelola tidak ditolak untuk role warga.');
    [$status] = $request('/warga/bansos/daftar', $benefitFields);
    $assert($status === 302, 'Pendaftaran duplikat tidak kembali dengan validasi.');
    $duplicateNotice = Database::fetch('SELECT COUNT(*) AS jumlah FROM pendaftaran_bansos WHERE program_id = :program_id AND kk_id = (SELECT kk_id FROM penduduk WHERE id = :person_id)', ['program_id' => $program['id'], 'person_id' => $user['penduduk_id']]);
    $assert((int) $duplicateNotice['jumlah'] === 1, 'Batas satu pendaftaran per KK tidak ditegakkan.');

    echo "PASS: surat umum/khusus tersimpan dan terkirim; pendaftaran bansos terunggah, terkirim, muncul di A4.2, dan duplikasi per KK dibatasi.\n";
} finally {
    foreach ($storedFiles as $path) if (is_file($path)) unlink($path);
    foreach ($letterIds as $id) Database::query('DELETE FROM pengajuan_surat WHERE id = :id', ['id' => $id]);
    foreach ($benefitIds as $id) Database::query('DELETE FROM pendaftaran_bansos WHERE id = :id', ['id' => $id]);
    if ($testProgramId !== null) Database::query('DELETE FROM program_bansos WHERE id = :id', ['id' => $testProgramId]);
    if (is_file($pdf)) unlink($pdf);
    if (is_file($cookie)) unlink($cookie);
    if (is_file($managerCookie)) unlink($managerCookie);
}