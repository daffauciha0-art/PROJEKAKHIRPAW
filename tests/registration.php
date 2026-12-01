<?php
// Anggota 1 — interface A1.3 (Registrasi Warga) dan A1.5 (Verifikasi OTP).
// Tes ini mensimulasikan pencocokan master, unggah KTP/selfie, OTP, dan aktivasi akun.
declare(strict_types=1);

require dirname(__DIR__) . '/app/core/Env.php';
require dirname(__DIR__) . '/app/core/Database.php';

use App\Core\Database;
use App\Core\Env;

if (!extension_loaded('curl')) {
    fwrite(STDERR, "Ekstensi cURL diperlukan.\n");
    exit(2);
}
Env::load(dirname(__DIR__) . '/.env');
$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$cookie = tempnam(sys_get_temp_dir(), 'portal-register-cookie-');
$image = tempnam(sys_get_temp_dir(), 'portal-register-png-');
file_put_contents($image, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/Z6cAAAAASUVORK5CYII=', true));
$email = 'registration-' . bin2hex(random_bytes(4)) . '@desa.test';
$suffix = str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
$nik = '35009999' . $suffix;
$noKk = '35008888' . $suffix;
$personId = null;
$familyId = null;
$userId = null;
$storedFiles = [];

$request = static function (string $path, ?array $fields = null) use ($baseUrl, $cookie): array {
    $handle = curl_init($baseUrl . $path);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEFILE => $cookie, CURLOPT_COOKIEJAR => $cookie, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 15]);
    if ($fields !== null) {
        curl_setopt($handle, CURLOPT_POST, true);
        curl_setopt($handle, CURLOPT_POSTFIELDS, $fields);
    }
    $response = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    $body = is_string($response) ? substr($response, $headerSize) : '';
    $headers = is_string($response) ? substr($response, 0, $headerSize) : '';
    curl_close($handle);
    return [$status, $body, $headers];
};

try {
    $region = Database::fetch("SELECT id FROM wilayah WHERE tingkat = 'rt' AND deleted_at IS NULL ORDER BY id LIMIT 1");
    if (!$region) throw new RuntimeException('Master RT demo tidak tersedia. Jalankan seeder.');
    Database::query('INSERT INTO kartu_keluarga (no_kk, wilayah_id, alamat) VALUES (:no_kk, :wilayah_id, :alamat)', ['no_kk' => $noKk, 'wilayah_id' => $region['id'], 'alamat' => 'Alamat uji registrasi']);
    $familyId = (int) Database::connection()->lastInsertId();
    Database::query("INSERT INTO penduduk (nik, kk_id, nama, jenis_kelamin, tempat_lahir, tanggal_lahir, hubungan_keluarga) VALUES (:nik, :kk_id, :nama, 'L', 'Sukamaju', '1990-05-12', 'kepala_keluarga')", ['nik' => $nik, 'kk_id' => $familyId, 'nama' => 'Warga Uji Registrasi']);
    $personId = (int) Database::connection()->lastInsertId();
    [$status, $body] = $request('/daftar');
    if ($status !== 200 || preg_match('/name="_csrf" value="([^"]+)"/', $body, $csrfMatch) !== 1) throw new RuntimeException('Halaman pendaftaran atau token CSRF tidak tersedia.');
    [$status, , $headers] = $request('/daftar', [
        '_csrf' => $csrfMatch[1], 'setuju' => '1', 'nik' => $nik, 'no_kk' => $noKk,
        'nama' => 'Warga Uji Registrasi', 'tanggal_lahir' => '1990-05-12', 'email' => $email,
        'telepon' => '081234567890', 'password' => 'Demo@12345',
        'foto_ktp' => new CURLFile($image, 'image/png', 'ktp.png'),
        'selfie_ktp' => new CURLFile($image, 'image/png', 'selfie.png'),
    ]);
    if ($status !== 302 || !str_contains($headers, 'Location: /verifikasi-otp')) {
        [, $errorPage] = $request('/daftar');
        preg_match('/<div class="alert alert--error" role="alert">(.*?)<\/div>/s', $errorPage, $errorMatch);
        throw new RuntimeException('Pendaftaran ditolak: ' . strip_tags($errorMatch[1] ?? 'alasan tidak tersedia'));
    }
    [$status, $body] = $request('/verifikasi-otp');
    if ($status !== 200 || preg_match('/Kode OTP pengembangan:\s*<strong>(\d{6})<\/strong>/', $body, $otpMatch) !== 1 || preg_match('/name="_csrf" value="([^"]+)"/', $body, $otpCsrfMatch) !== 1) {
        throw new RuntimeException('Kode OTP tidak tersedia pada halaman pengembangan.');
    }
    [$status] = $request('/verifikasi-otp', ['_csrf' => $otpCsrfMatch[1], 'kode' => $otpMatch[1]]);
    if ($status !== 302) throw new RuntimeException("Verifikasi OTP menghasilkan HTTP {$status}.");
    $account = Database::fetch('SELECT id, status, foto_ktp_path, selfie_ktp_path FROM users WHERE email = :email LIMIT 1', ['email' => $email]);
    if (!$account || $account['status'] !== 'aktif') throw new RuntimeException('Akun tidak aktif setelah verifikasi OTP.');
    $userId = (int) $account['id'];
    $storedFiles = [$account['foto_ktp_path'], $account['selfie_ktp_path']];
    echo "PASS: registrasi cocok dengan master, upload tersimpan, OTP terverifikasi, akun aktif.\n";
} finally {
    $account = Database::fetch('SELECT id, foto_ktp_path, selfie_ktp_path FROM users WHERE email = :email LIMIT 1', ['email' => $email]);
    if ($account) {
        $userId = (int) $account['id'];
        $storedFiles = [$account['foto_ktp_path'], $account['selfie_ktp_path']];
    }
    if ($userId !== null) Database::query('DELETE FROM users WHERE id = :id', ['id' => $userId]);
    foreach ($storedFiles as $storedFile) if (is_string($storedFile) && is_file($storedFile)) unlink($storedFile);
    if ($personId !== null) Database::query('DELETE FROM penduduk WHERE id = :id', ['id' => $personId]);
    if ($familyId !== null) Database::query('DELETE FROM kartu_keluarga WHERE id = :id', ['id' => $familyId]);
    if (is_file($image)) unlink($image);
    if (is_file($cookie)) unlink($cookie);
}
