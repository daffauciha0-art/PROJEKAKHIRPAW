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
$operatorCookie = tempnam(sys_get_temp_dir(), 'portal-a3-cookie-');
$headCookie = tempnam(sys_get_temp_dir(), 'portal-a5-cookie-');
$pdf = tempnam(sys_get_temp_dir(), 'portal-a2-pdf-');
file_put_contents($pdf, "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\n%%EOF");
$letterIds = [];
$benefitIds = [];
$storedFiles = [];
$documentIds = [];
$templateIds = [];
$templateToRestoreId = null;
$signatureIds = [];
$existingTemplateIds = [];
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
$operatorRequest = static function (string $path, ?array $fields = null) use ($baseUrl, $operatorCookie): array {
    $handle = curl_init($baseUrl . $path);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEFILE => $operatorCookie,
        CURLOPT_COOKIEJAR => $operatorCookie,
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
$headRequest = static function (string $path, ?array $fields = null) use ($baseUrl, $headCookie): array {
    $handle = curl_init($baseUrl . $path);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEFILE => $headCookie,
        CURLOPT_COOKIEJAR => $headCookie,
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
    $existingTemplateIds = array_map(static fn (array $row): int => (int) $row['id'], Database::fetchAll('SELECT id FROM template_surat'));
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
    [$status, $formPage] = $request('/warga/surat/ajukan-umum?kode=SKD');
    $assert(str_contains($formPage, 'data-letter-application-form') && str_contains($formPage, 'data-letter-fields') && str_contains($formPage, 'data-letter-requirements') && !str_contains($formPage, 'nama_pasangan'), 'Form pengajuan tidak menampilkan field dinamis sesuai jenis surat.');
    $assert(preg_match('/<option value="' . (int) $generalType['id'] . '"[^>]*selected/', $formPage) === 1, 'Kode SKD dari katalog tidak otomatis terpilih pada formulir.');
    foreach (['nama', 'nik', 'tempat-lahir', 'tanggal-lahir', 'jenis-kelamin', 'agama', 'alamat'] as $identityField) {
        $assert(preg_match('/<(?:input|textarea)\b[^>]*data-resident-value="' . preg_quote($identityField, '/') . '"[^>]*readonly/', $formPage) === 1, 'Field identitas read-only tidak tampil: ' . $identityField . '.');
    }
    $assert(preg_match('/<input type="text" name="pekerjaan" maxlength="150" required>/', $formPage) === 1, 'Pekerjaan tidak tersedia sebagai input manual wajib.');
    $assert(str_contains($formPage, 'data-tempat-lahir=') && str_contains($formPage, 'data-alamat='), 'Pilihan warga tidak membawa data identitas untuk mengisi otomatis form.');
    $token = $csrf($formPage);
    [$status] = $request('/warga/surat/ajukan-umum', [
        '_csrf' => $token,
        'jenis_surat_id' => $generalType['id'],
        'subjek_penduduk_id' => $foreignSubject['penduduk_id'],
        'keperluan' => 'Tes subjek di luar KK',
        'pekerjaan' => 'Pekerjaan uji',
        'tujuan_penggunaan' => 'Validasi data domisili',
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
        'pekerjaan' => 'Wiraswasta manual',
        'tujuan_penggunaan' => 'Pengurusan administrasi',
    ]);
    $assert($status === 302 && preg_match('#Location: /warga/pengajuan/berkas\?id=(\d+)#', $headers, $matches) === 1, 'Draft surat umum gagal dibuat.');
    $letterId = (int) $matches[1];
    $letterIds[] = $letterId;
    $requirements = Database::fetchAll('SELECT id FROM persyaratan_surat WHERE jenis_surat_id = :id ORDER BY urutan, id', ['id' => $generalType['id']]);
    $assert($requirements !== [], 'Persyaratan demo surat tidak ditemukan.');
    foreach ($requirements as $requirement) {
        [$status, $uploadPage] = $request('/warga/pengajuan/berkas?id=' . $letterId);
        $assert($status === 200, 'Halaman upload draft tidak dapat dibuka.');
        [$status] = $request('/warga/pengajuan/berkas', [
            '_csrf' => $csrf($uploadPage),
            'pengajuan_id' => $letterId,
            'persyaratan_id' => $requirement['id'],
            'aksi' => 'unggah',
            'berkas' => new CURLFile($pdf, 'application/pdf', 'persyaratan-' . $requirement['id'] . '.pdf'),
        ]);
        $assert($status === 302, 'Upload persyaratan gagal.');
        $storedFile = Database::fetch('SELECT path FROM berkas_surat WHERE pengajuan_id = :id AND persyaratan_id = :requirement_id LIMIT 1', ['id' => $letterId, 'requirement_id' => $requirement['id']]);
        $assert($storedFile !== null, 'Record berkas tidak tersimpan.');
        $storedFiles[] = dirname(__DIR__) . '/' . $storedFile['path'];
    }
    [$status, $uploadPage] = $request('/warga/pengajuan/berkas?id=' . $letterId);
    [$status] = $request('/warga/pengajuan/berkas', [
        '_csrf' => $csrf($uploadPage),
        'pengajuan_id' => $letterId,
        'aksi' => 'kirim',
    ]);
    $letter = Database::fetch('SELECT status FROM pengajuan_surat WHERE id = :id AND pemohon_user_id = :user_id', ['id' => $letterId, 'user_id' => $user['id']]);
    $assert($status === 302 && ($letter['status'] ?? '') === 'diajukan', 'Pengajuan surat tidak berpindah ke status diajukan.');

    $specialRequirements = Database::fetchAll('SELECT id FROM persyaratan_surat WHERE jenis_surat_id = :id ORDER BY urutan, id', ['id' => $specialType['id']]);
    $assert($specialRequirements !== [], 'Persyaratan demo surat khusus tidak ditemukan.');
    [$status, $formPage] = $request('/warga/surat/ajukan-khusus');
    $specialFields = [
        '_csrf' => $csrf($formPage),
        'jenis_surat_id' => $specialType['id'],
        'subjek_penduduk_id' => $user['penduduk_id'],
        'alamat_tujuan' => 'Jalan Uji No. 10',
        'keperluan' => 'Pindah domisili untuk uji integrasi',
        'pekerjaan' => 'Pekerjaan pindah manual',
        'alasan_pindah' => 'Pekerjaan',
        'anggota_pindah' => 'Budi Santoso',
    ];
    foreach ($specialRequirements as $requirement) $specialFields['berkas_' . $requirement['id']] = new CURLFile($pdf, 'application/pdf', 'persyaratan-pindah-' . $requirement['id'] . '.pdf');
    [$status, , $headers] = $request('/warga/surat/ajukan-khusus', $specialFields);
    $assert($status === 302 && preg_match('#Location: /warga/pengajuan\r?$#m', $headers) === 1, 'Form gabungan tidak mengirim pengajuan dengan berkas lengkap.');
    $specialRequest = Database::fetch('SELECT id, status FROM pengajuan_surat WHERE pemohon_user_id = :user_id AND jenis_surat_id = :type_id ORDER BY id DESC LIMIT 1', ['user_id' => $user['id'], 'type_id' => $specialType['id']]);
    $assert($specialRequest && $specialRequest['status'] === 'diajukan', 'Pengajuan surat khusus dengan lampiran tidak terkirim otomatis.');
    $letterIds[] = (int) $specialRequest['id'];
    foreach (Database::fetchAll('SELECT path FROM berkas_surat WHERE pengajuan_id = :id', ['id' => $specialRequest['id']]) as $specialFile) $storedFiles[] = dirname(__DIR__) . '/' . $specialFile['path'];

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
    [$status, $benefitTracking] = $request('/warga/bansos/tracking?id=' . $benefitId);
    preg_match('/<nav class="workspace-nav">(.*?)<\/nav>/s', $benefitTracking, $benefitNavMatch);
    $assert($status === 200 && str_contains($benefitTracking, 'PROGRES PENDAFTARAN BANSOS') && str_contains($benefitTracking, 'Dokumen tes wajib') && !str_contains($benefitNavMatch[1] ?? '', 'Tracking Status Bansos'), 'Progres bansos atau status persyaratannya tidak tampil pada detail histori.');
    [$status, $applicationHistory] = $request('/warga/pengajuan');
    $assert($status === 200 && str_contains($applicationHistory, (string) $benefitId) && str_contains($applicationHistory, 'BANSOS') && !str_contains($applicationHistory, 'Tracking Status Surat') && !str_contains($applicationHistory, 'Tracking Status Bansos'), 'Histori tidak menggabungkan bansos atau sidebar masih menampilkan menu tracking.');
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

    [$status, $operatorLogin] = $operatorRequest('/login');
    [$status] = $operatorRequest('/login', ['_csrf' => $csrf($operatorLogin), 'identifier' => 'operator@desa.test', 'password' => 'Demo@12345']);
    $assert($status === 302, 'Login operator demo gagal.');
    [$status, $templatePage] = $operatorRequest('/operator/template?jenis_surat_id=' . (int) $generalType['id']);
    $assert($status === 200 && str_contains($templatePage, 'Atur isi surat per jenis') && str_contains($templatePage, 'Simpan versi aktif'), 'Configurator tidak menampilkan editor template surat.');
    $previousTemplate = Database::fetch('SELECT id, versi FROM template_surat WHERE jenis_surat_id = :id AND aktif = 1 ORDER BY versi DESC LIMIT 1', ['id' => $generalType['id']]);
    $templateToRestoreId = $previousTemplate ? (int) $previousTemplate['id'] : null;
    [$status, , $headers] = $operatorRequest('/operator/template?jenis_surat_id=' . (int) $generalType['id'], [
        '_csrf' => $csrf($templatePage),
        'jenis_surat_id' => (int) $generalType['id'],
        'judul' => 'Template uji configurator',
        'konten_html' => '<article><h1>{{jenis_surat}}</h1><p>Konten konfigurator uji: {{nama}}</p><script>alert(1)</script><p onclick="alert(1)">Bagian aman</p></article>',
    ]);
    $activeTemplate = Database::fetch('SELECT id, versi, judul, konten_html FROM template_surat WHERE jenis_surat_id = :id AND aktif = 1 ORDER BY versi DESC LIMIT 1', ['id' => $generalType['id']]);
    if ($activeTemplate && !in_array((int) $activeTemplate['id'], $existingTemplateIds, true)) $templateIds[] = (int) $activeTemplate['id'];
    $assert(
        $status === 302
        && str_contains($headers, '/operator/template?jenis_surat_id=' . (int) $generalType['id'])
        && $activeTemplate !== null
        && (int) $activeTemplate['versi'] === (int) ($previousTemplate['versi'] ?? 0) + 1
        && !str_contains((string) $activeTemplate['konten_html'], '<script')
        && !str_contains((string) $activeTemplate['konten_html'], 'onclick='),
        'Penyimpanan template tidak membuat versi aman yang aktif.'
    );
    [$status, $operatorQueue] = $operatorRequest('/operator/pengajuan');
    $assert($status === 200 && str_contains($operatorQueue, 'Kode surat') && str_contains($operatorQueue, 'Nama pemohon') && str_contains($operatorQueue, (string) $letterId), 'Antrean surat operator tidak menampilkan data pengajuan.');
    [$status, $operatorDetail] = $operatorRequest('/operator/pengajuan/detail?id=' . $letterId);
    $assert($status === 200 && str_contains($operatorDetail, 'Berkas persyaratan') && str_contains($operatorDetail, 'Buka berkas'), 'Detail surat operator tidak menampilkan lampiran.');
    $letterFileId = (int) (Database::fetch('SELECT id FROM berkas_surat WHERE pengajuan_id = :id LIMIT 1', ['id' => $letterId])['id'] ?? 0);
    [$fileStatus, $fileBody, $fileHeaders] = $operatorRequest('/operator/pengajuan/detail?id=' . $letterId . '&berkas=' . $letterFileId);
    $assert($fileStatus === 200 && str_contains($fileHeaders, 'Content-Type: application/pdf') && str_starts_with($fileBody, '%PDF-1.4'), 'Operator tidak dapat membuka lampiran surat secara privat.');
    [$status, $reviewPage] = $operatorRequest('/operator/pengajuan/revisi?id=' . $letterId);
    [$status, , $headers] = $operatorRequest('/operator/pengajuan/revisi?id=' . $letterId, [
        '_csrf' => $csrf($reviewPage), 'pengajuan_id' => $letterId, 'keputusan' => 'setujui', 'kategori' => '', 'keterangan' => '',
    ]);
    $reviewedLetter = Database::fetch('SELECT status FROM pengajuan_surat WHERE id = :id', ['id' => $letterId]);
    $assert($status === 302 && str_contains($headers, '/operator/pengajuan/draft?id=' . $letterId) && ($reviewedLetter['status'] ?? '') === 'draft_surat', 'Persetujuan operator tidak membuat status draft surat.');
    $generatedDocument = Database::fetch('SELECT id, template_id FROM dokumen_surat WHERE pengajuan_id = :id ORDER BY versi DESC LIMIT 1', ['id' => $letterId]);
    $assert($generatedDocument !== null, 'Draft surat otomatis tidak dibuat.');
    $documentIds[] = (int) $generatedDocument['id'];
    if (!in_array((int) $generatedDocument['template_id'], $existingTemplateIds, true)) $templateIds[] = (int) $generatedDocument['template_id'];
    [$status, $draftPage] = $operatorRequest('/operator/pengajuan/draft?id=' . $letterId);
    $assert($status === 200 && str_contains($draftPage, 'Unduh / Cetak PDF') && str_contains($draftPage, 'Konten konfigurator uji: Budi Santoso') && str_contains($draftPage, 'Bagian aman') && str_contains($draftPage, 'data-print'), 'Draft baru tidak menggunakan isi template yang disesuaikan atau variabel pemohon.');
    [$status, , $headers] = $operatorRequest('/operator/pengajuan/draft?id=' . $letterId, [
        '_csrf' => $csrf($draftPage), 'pengajuan_id' => $letterId,
    ]);
    $assert($status === 302 && str_contains($headers, '/kades/surat'), 'Operator tidak dapat meneruskan draft ke Kepala Desa.');

    $missingFile = Database::fetch('SELECT b.id, ps.id AS persyaratan_id, ps.nama FROM berkas_surat b JOIN persyaratan_surat ps ON ps.id = b.persyaratan_id WHERE b.pengajuan_id = :id AND ps.wajib = 1 ORDER BY b.id LIMIT 1', ['id' => $specialRequest['id']]);
    $assert($missingFile !== null, 'Tidak tersedia lampiran wajib untuk tes validasi persetujuan.');
    Database::query('DELETE FROM berkas_surat WHERE id = :id', ['id' => $missingFile['id']]);
    [$status, $incompleteReview] = $operatorRequest('/operator/pengajuan/revisi?id=' . (int) $specialRequest['id']);
    [$status] = $operatorRequest('/operator/pengajuan/revisi?id=' . (int) $specialRequest['id'], [
        '_csrf' => $csrf($incompleteReview), 'pengajuan_id' => (int) $specialRequest['id'], 'keputusan' => 'setujui', 'kategori' => '', 'keterangan' => '',
    ]);
    [$status, $incompleteReview] = $operatorRequest('/operator/pengajuan/revisi?id=' . (int) $specialRequest['id']);
    $assert($status === 200 && str_contains($incompleteReview, 'Berkas wajib belum lengkap') && str_contains($incompleteReview, (string) $missingFile['nama']), 'Alasan draft tidak dibuat tidak tampil pada halaman keputusan operator.');

    [$status, $headLogin] = $headRequest('/login');
    [$status] = $headRequest('/login', ['_csrf' => $csrf($headLogin), 'identifier' => 'kades@desa.test', 'password' => 'Demo@12345']);
    $assert($status === 302, 'Login Kepala Desa demo gagal.');
    [$status, $headQueue] = $headRequest('/kades/surat');
    $assert($status === 200 && str_contains($headQueue, (string) $letterId) && str_contains($headQueue, 'Tinjau'), 'Draft tidak muncul pada antrean tanda tangan Kepala Desa.');
    [$status, $headDetail] = $headRequest('/kades/surat/detail?id=' . $letterId);
    $assert($status === 200 && str_contains($headDetail, 'Passphrase tanda tangan Kepala Desa') && str_contains($headDetail, 'Budi Santoso') && str_contains($headDetail, 'Buka / Simpan PDF'), 'Kepala Desa tidak dapat meninjau atau membuka PDF draft.');
    [$status, , $headers] = $headRequest('/kades/surat/detail?id=' . $letterId, [
        '_csrf' => $csrf($headDetail), 'pengajuan_id' => $letterId, 'passphrase' => 'Kades@TTD2026',
    ]);
    $assert($status === 302 && preg_match('#Location: /verifikasi\?token=([a-f0-9]{32})#', $headers, $tokenMatch) === 1, 'Kepala Desa gagal menandatangani draft atau token publik tidak dibuat.');
    $signedDocument = Database::fetch('SELECT id, nomor_surat, status FROM dokumen_surat WHERE pengajuan_id = :id ORDER BY versi DESC LIMIT 1', ['id' => $letterId]);
    $signedRequest = Database::fetch('SELECT status FROM pengajuan_surat WHERE id = :id', ['id' => $letterId]);
    $signature = Database::fetch('SELECT id FROM tanda_tangan_digital WHERE dokumen_surat_id = :id LIMIT 1', ['id' => $signedDocument['id']]);
    $assert($signedDocument && $signedDocument['status'] === 'final' && $signedDocument['nomor_surat'] !== null && ($signedRequest['status'] ?? '') === 'selesai' && $signature, 'Nomor surat, tanda tangan, atau status selesai tidak tersimpan.');
    $signatureIds[] = (int) $signature['id'];
    [$status, $verifyPage] = $request('/verifikasi?token=' . $tokenMatch[1]);
    $assert($status === 200 && str_contains($verifyPage, 'Tanda tangan valid') && str_contains($verifyPage, (string) $signedDocument['nomor_surat']) && str_contains($verifyPage, 'Buka / Simpan sebagai PDF') && str_contains($verifyPage, 'Kembali ke ruang kerja') && str_contains($verifyPage, 'href="/dashboard"'), 'Verifikasi publik tidak menampilkan dokumen atau tautan kembali ke dashboard warga.');
    [$operatorVerifyStatus, $operatorVerifyPage] = $operatorRequest('/verifikasi?token=' . $tokenMatch[1]);
    $assert($operatorVerifyStatus === 200 && str_contains($operatorVerifyPage, 'Kembali ke ruang kerja') && str_contains($operatorVerifyPage, 'href="/operator"'), 'Operator kehilangan sesi atau tidak dapat kembali setelah memeriksa keaslian.');
    [$status, $issuedDocuments] = $request('/warga/surat/dokumen');
    $assert($status === 200 && str_contains($issuedDocuments, (string) $signedDocument['nomor_surat']) && str_contains($issuedDocuments, 'Buka surat'), 'Dokumen digital yang sudah terbit tidak muncul pada akun warga.');
    [$status, $issuedDocument] = $request('/warga/surat/dokumen?id=' . $letterId);
    $assert($status === 200 && str_contains($issuedDocument, 'Unduh / Cetak PDF') && str_contains($issuedDocument, $tokenMatch[1]) && str_contains($issuedDocument, 'Budi Santoso'), 'Pratinjau surat final atau kode verifikasi tidak tersedia bagi pemohon.');
    [$status, $historyPage] = $request('/warga/pengajuan?periode=minggu&status=selesai');
    $assert($status === 200 && str_contains($historyPage, '7 hari terakhir') && str_contains($historyPage, (string) $letterId), 'Filter histori surat warga tidak menampilkan pengajuan sesuai status/periode.');
    [$status, $trackingPage] = $request('/warga/surat/tracking?id=' . $letterId);
    $assert($status === 200 && str_contains($trackingPage, 'Draft surat dibuat') && str_contains($trackingPage, 'RIWAYAT AKTIVITAS'), 'Linimasa progres surat warga tidak tampil.');
    [$status, $serviceCatalog] = $request('/warga/surat');
    $assert($status === 200 && str_contains($serviceCatalog, 'Program bansos yang dibuka') && str_contains($serviceCatalog, 'Bantuan Sosial Desa 2026') && str_contains($serviceCatalog, 'ajukan-umum?kode=SKD'), 'Katalog tidak menampilkan bansos atau tautan SKD yang membawa pilihan jenis surat.');
    foreach (Database::fetchAll('SELECT kode, kategori FROM jenis_surat WHERE aktif = 1 AND deleted_at IS NULL ORDER BY urutan, nama LIMIT 6') as $catalogType) {
        $formPath = in_array($catalogType['kategori'], ['nikah', 'pindah'], true) ? '/warga/surat/ajukan-khusus' : '/warga/surat/ajukan-umum';
        [$typeFormStatus, $typeForm] = $request($formPath . '?kode=' . rawurlencode((string) $catalogType['kode']));
        $assert($typeFormStatus === 200 && str_contains($typeForm, 'data-letter-code="' . $catalogType['kode'] . '" selected'), 'Jenis surat ' . $catalogType['kode'] . ' tidak otomatis terpilih dari katalog.');
    }
    [$wargaOperatorStatus] = $request('/operator/pengajuan');
    $assert($wargaOperatorStatus === 403, 'Akses interface operator tidak ditolak untuk role warga.');
    [$createResidentStatus] = $request('/admin/penduduk/buat');
    $assert($createResidentStatus === 404, 'Route pembuatan data penduduk admin masih aktif.');
    [$createResidentPostStatus] = $request('/admin/penduduk/buat', ['_csrf' => $csrf($formPage), 'nik' => '3500000099999999']);
    $assert($createResidentPostStatus === 404, 'POST pembuatan data penduduk admin masih aktif.');
    [$status, $revisionPage] = $operatorRequest('/operator/pengajuan/revisi?id=' . (int) $specialRequest['id']);
    [$status] = $operatorRequest('/operator/pengajuan/revisi?id=' . (int) $specialRequest['id'], [
        '_csrf' => $csrf($revisionPage), 'pengajuan_id' => (int) $specialRequest['id'], 'keputusan' => 'revisi', 'kategori' => 'ktp_buram', 'keterangan' => 'Unggah ulang foto KTP dengan tulisan terlihat jelas.',
    ]);
    $revisedLetter = Database::fetch('SELECT status, catatan_petugas FROM pengajuan_surat WHERE id = :id', ['id' => $specialRequest['id']]);
    $assert($status === 302 && ($revisedLetter['status'] ?? '') === 'perlu_revisi' && str_contains((string) $revisedLetter['catatan_petugas'], 'Ktp buram'), 'Keputusan revisi operator tidak tercatat dengan kategori dan keterangan.');
    [$status, $revisionDetail] = $operatorRequest('/operator/pengajuan/detail?id=' . (int) $specialRequest['id']);
    $assert($status === 200 && str_contains($revisionDetail, 'Catatan operator') && str_contains($revisionDetail, 'Unggah ulang foto KTP'), 'Catatan keputusan tidak tampil pada detail verifikasi operator.');
    [$status, $revisionHistory] = $request('/warga/pengajuan?status=perlu_revisi');
    $assert($status === 200 && str_contains($revisionHistory, 'Perbaiki / lengkapi berkas') && str_contains($revisionHistory, (string) $specialRequest['id']), 'Histori warga tidak menyediakan tindakan perbaikan pada pengajuan lama.');
    [$status, $revisionTracking] = $request('/warga/surat/tracking?id=' . (int) $specialRequest['id']);
    $assert($status === 200 && str_contains($revisionTracking, 'Perbaiki / lengkapi berkas') && str_contains($revisionTracking, 'Unggah ulang foto KTP'), 'Detail alur revisi tidak menyediakan tombol perbaikan atau catatan operator.');
    [$status, $revisionUpload] = $request('/warga/pengajuan/berkas?id=' . (int) $specialRequest['id']);
    $assert($status === 200 && str_contains($revisionUpload, 'belum diunggah') && str_contains($revisionUpload, 'KTP'), 'Form perbaikan tidak menampilkan persyaratan yang kurang.');
    $revisionCountBeforeResubmit = (int) (Database::fetch('SELECT COUNT(*) AS jumlah FROM pengajuan_surat WHERE pemohon_user_id = :user_id', ['user_id' => $user['id']])['jumlah'] ?? 0);
    [$status] = $request('/warga/pengajuan/berkas', [
        '_csrf' => $csrf($revisionUpload),
        'pengajuan_id' => (int) $specialRequest['id'],
        'persyaratan_id' => (int) $missingFile['persyaratan_id'],
        'aksi' => 'unggah',
        'berkas' => new CURLFile($pdf, 'application/pdf', 'perbaikan-ktp.pdf'),
    ]);
    $repairedFile = Database::fetch('SELECT path FROM berkas_surat WHERE pengajuan_id = :id AND persyaratan_id = :requirement_id ORDER BY id DESC LIMIT 1', ['id' => $specialRequest['id'], 'requirement_id' => $missingFile['persyaratan_id']]);
    $assert($status === 302 && $repairedFile !== null, 'Berkas revisi tidak dapat diunggah pada pengajuan yang sama.');
    $storedFiles[] = dirname(__DIR__) . '/' . $repairedFile['path'];
    [$status, $revisionUpload] = $request('/warga/pengajuan/berkas?id=' . (int) $specialRequest['id']);
    [$status, , $headers] = $request('/warga/pengajuan/berkas', [
        '_csrf' => $csrf($revisionUpload),
        'pengajuan_id' => (int) $specialRequest['id'],
        'aksi' => 'kirim',
    ]);
    $resubmittedLetter = Database::fetch('SELECT status FROM pengajuan_surat WHERE id = :id', ['id' => $specialRequest['id']]);
    $revisionCountAfterResubmit = (int) (Database::fetch('SELECT COUNT(*) AS jumlah FROM pengajuan_surat WHERE pemohon_user_id = :user_id', ['user_id' => $user['id']])['jumlah'] ?? 0);
    $assert($status === 302 && preg_match('#Location: /warga/pengajuan\r?$#m', $headers) === 1 && ($resubmittedLetter['status'] ?? '') === 'diajukan' && $revisionCountAfterResubmit === $revisionCountBeforeResubmit, 'Pengajuan revisi tidak kembali ke antrean operator dengan ID pengajuan yang sama.');
    [$status, $operatorQueue] = $operatorRequest('/operator/pengajuan');
    $assert($status === 200 && str_contains($operatorQueue, (string) $specialRequest['id']), 'Pengajuan hasil revisi tidak kembali ke antrean operator.');

    [$status] = $request('/warga/bansos/daftar', $benefitFields);
    $assert($status === 302, 'Pendaftaran duplikat tidak kembali dengan validasi.');
    $duplicateNotice = Database::fetch('SELECT COUNT(*) AS jumlah FROM pendaftaran_bansos WHERE program_id = :program_id AND kk_id = (SELECT kk_id FROM penduduk WHERE id = :person_id)', ['program_id' => $program['id'], 'person_id' => $user['penduduk_id']]);
    $assert((int) $duplicateNotice['jumlah'] === 1, 'Batas satu pendaftaran per KK tidak ditegakkan.');

    echo "PASS: pengajuan surat dan bansos warga; antrean, lampiran privat, persetujuan, draft otomatis, serta pembatasan role operator.\n";
} finally {
    foreach ($storedFiles as $path) if (is_file($path)) unlink($path);
    foreach ($signatureIds as $id) Database::query('DELETE FROM tanda_tangan_digital WHERE id = :id', ['id' => $id]);
    foreach ($documentIds as $id) Database::query('DELETE FROM dokumen_surat WHERE id = :id', ['id' => $id]);
    foreach ($templateIds as $id) Database::query('DELETE FROM template_surat WHERE id = :id', ['id' => $id]);
    if ($templateToRestoreId !== null) Database::query('UPDATE template_surat SET aktif = 1 WHERE id = :id', ['id' => $templateToRestoreId]);
    foreach ($letterIds as $id) Database::query('DELETE FROM pengajuan_surat WHERE id = :id', ['id' => $id]);
    foreach ($benefitIds as $id) Database::query('DELETE FROM pendaftaran_bansos WHERE id = :id', ['id' => $id]);
    if ($testProgramId !== null) Database::query('DELETE FROM program_bansos WHERE id = :id', ['id' => $testProgramId]);
    if (is_file($pdf)) unlink($pdf);
    if (is_file($cookie)) unlink($cookie);
    if (is_file($managerCookie)) unlink($managerCookie);
    if (is_file($operatorCookie)) unlink($operatorCookie);
    if (is_file($headCookie)) unlink($headCookie);
}