<?php
// Pengujian bersama seluruh anggota (A1-A6) dan kontrol akses lintas lima role.
// Tes ini memeriksa login role, akses katalog interface, pembatasan 403, dan respons 404.
declare(strict_types=1);

if (!extension_loaded('curl')) {
    fwrite(STDERR, "Ekstensi cURL diperlukan untuk tes route HTTP.\n");
    exit(2);
}
$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$catalog = require dirname(__DIR__) . '/config/interfaces.php';
$accounts = [
    'warga' => 'warga1@desa.test',
    'operator_surat' => 'operator@desa.test',
    'pengelola_bansos' => 'pengelola@desa.test',
    'kepala_desa' => 'kades@desa.test',
    'super_admin' => 'admin@desa.test',
];
$roleHomes = [
    'warga' => '/dashboard',
    'operator_surat' => '/operator',
    'pengelola_bansos' => '/pengelola',
    'kepala_desa' => '/kades',
    'super_admin' => '/admin',
];
$failures = [];
foreach ($accounts as $role => $email) {
    $cookie = tempnam(sys_get_temp_dir(), 'portal-route-');
    $request = static function (string $path, ?string $body = null) use ($baseUrl, $cookie): array {
        $handle = curl_init($baseUrl . $path);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_COOKIEFILE => $cookie,
            CURLOPT_COOKIEJAR => $cookie,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 10,
        ]);
        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POST, true);
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }
        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
        $bodyText = is_string($response) ? substr($response, $headerSize) : '';
        curl_close($handle);
        return [$status, $bodyText];
    };
    [$status, $loginPage] = $request('/login');
    preg_match('/name="_csrf" value="([^"]+)"/', $loginPage, $csrfMatch);
    if ($status !== 200 || empty($csrfMatch[1])) {
        $failures[] = "{$role}: halaman login/CSRF gagal.";
        @unlink($cookie);
        continue;
    }
    [$loginStatus] = $request('/login', http_build_query(['_csrf' => $csrfMatch[1], 'identifier' => $email, 'password' => 'Demo@12345']));
    if ($loginStatus !== 302) {
        $failures[] = "{$role}: login menghasilkan HTTP {$loginStatus}.";
        @unlink($cookie);
        continue;
    }
    [$verifyStatus, $verifyBody] = $request('/verifikasi');
    if ($verifyStatus !== 200 || !str_contains($verifyBody, 'Kembali ke ruang kerja') || !str_contains($verifyBody, 'href="' . $roleHomes[$role] . '"')) {
        $failures[] = "{$role}: tautan kembali dari verifikasi publik tidak mengarah ke ruang kerja.";
    }
    foreach ($catalog as $id => $interface) {
        if ($interface['role'] !== $role && $interface['role'] !== 'any') continue;
        if (in_array($interface['path'], ['/login', '/daftar', '/lupa-password', '/verifikasi-otp'], true)) continue;
        [$routeStatus, $body] = $request($interface['path']);
        if ($routeStatus !== 200 || str_contains($body, 'Warning:') || str_contains($body, 'Fatal error')) {
            $failures[] = "{$role} {$id} {$interface['path']}: HTTP {$routeStatus}";
        }
    }
    @unlink($cookie);
}
if ($failures === []) {
    $cookie = tempnam(sys_get_temp_dir(), 'portal-negative-');
    $handle = curl_init($baseUrl . '/login');
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEFILE => $cookie, CURLOPT_COOKIEJAR => $cookie]);
    $loginPage = curl_exec($handle);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    $loginBody = is_string($loginPage) ? substr($loginPage, $headerSize) : '';
    curl_close($handle);
    $handle = curl_init($baseUrl . '/verifikasi');
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false]);
    $publicPageResponse = curl_exec($handle);
    $publicHeaderSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    $publicPageBody = is_string($publicPageResponse) ? substr($publicPageResponse, $publicHeaderSize) : '';
    curl_close($handle);
    if (!str_contains($publicPageBody, 'Masuk') || str_contains($publicPageBody, 'Kembali ke ruang kerja')) {
        $failures[] = 'Pengunjung tanpa sesi tidak mendapat navigasi publik yang sesuai.';
    }
    preg_match('/name="_csrf" value="([^"]+)"/', $loginBody, $csrfMatch);
    $handle = curl_init($baseUrl . '/login');
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEFILE => $cookie, CURLOPT_COOKIEJAR => $cookie, CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['_csrf' => $csrfMatch[1] ?? '', 'identifier' => 'warga1@desa.test', 'password' => 'Demo@12345'])]);
    curl_exec($handle);
    curl_close($handle);
    foreach (['/admin', '/operator', '/pengelola', '/kades'] as $forbiddenPath) {
        $handle = curl_init($baseUrl . $forbiddenPath);
        curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => false, CURLOPT_COOKIEFILE => $cookie, CURLOPT_COOKIEJAR => $cookie]);
        curl_exec($handle);
        $forbiddenStatus = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);
        if ($forbiddenStatus !== 403) $failures[] = "warga mengakses {$forbiddenPath}: HTTP {$forbiddenStatus}, seharusnya 403.";
    }
    @unlink($cookie);
}
$unknown = curl_init($baseUrl . '/operator/path-tidak-terdaftar');
curl_setopt_array($unknown, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => false]);
curl_exec($unknown);
$unknownStatus = (int) curl_getinfo($unknown, CURLINFO_RESPONSE_CODE);
curl_close($unknown);
if ($unknownStatus !== 404) $failures[] = "URL yang tidak terdaftar menghasilkan HTTP {$unknownStatus}, seharusnya 404.";
if ($failures !== []) {
    fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL);
    exit(1);
}
echo "PASS: rute katalog yang ditetapkan untuk lima role merespons HTTP 200 tanpa warning.\n";
