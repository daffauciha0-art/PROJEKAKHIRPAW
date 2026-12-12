<?php
// Entrypoint bersama seluruh anggota (A1-A6): pemrosesan request, autentikasi, routing, dan rendering.
// Anggota 1 menangani A1.* dan akun; Anggota 2 A2.*; Anggota 3 A3.*;
// Anggota 4 A4.*; Anggota 5 A5.*; Anggota 6 A6.*.
declare(strict_types=1);

require dirname(__DIR__) . '/app/core/Request.php';
require dirname(__DIR__) . '/app/core/Session.php';
require dirname(__DIR__) . '/app/core/Env.php';
require dirname(__DIR__) . '/app/core/Database.php';

use App\Core\Request;
use App\Core\Session;
use App\Core\Database;
use App\Core\Env;
use App\Services\AuthService;
use App\Models\Penduduk;

require dirname(__DIR__) . '/app/services/AuthService.php';
require dirname(__DIR__) . '/app/services/CitizenRequestService.php';
require dirname(__DIR__) . '/app/helpers/interface_renderer.php';
require dirname(__DIR__) . '/app/models/Penduduk.php';

Session::start();

const APP_NAME = 'Sukamaju Digital';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = rtrim(dirname((string) Request::server('SCRIPT_NAME', '/')), '/\\');
    return ($base === '' ? '' : $base) . '/' . ltrim($path, '/');
}

function csrf_field(): string
{
    $token = Session::get('_csrf');
    if (!is_string($token) || $token === '') {
        $token = bin2hex(random_bytes(32));
        Session::set('_csrf', $token);
    }
    return '<input type="hidden" name="_csrf" value="' . e($token) . '">';
}

function verify_csrf(): void
{
    $submitted = (string) Request::input('_csrf', '');
    if ($submitted === '' || !hash_equals((string) Session::get('_csrf', ''), $submitted)) {
        http_response_code(419);
        render_error('Sesi formulir berakhir', 'Muat ulang halaman lalu kirim kembali formulir Anda.');
        exit;
    }
}

function render_error(string $title, string $message): void
{
    render_page($title, '<section class="notice-panel"><span class="eyebrow">Portal Sukamaju</span><h1>' . e($title) . '</h1><p>' . e($message) . '</p><a class="button button--primary" href="' . e(url()) . '">Kembali ke beranda</a></section>', 'public');
}

function db(): ?PDO
{
    try {
        return Database::connection();
    } catch (Throwable) {
        return null;
    }
}

function current_user(): ?array
{
    $user = Session::get('user');
    return is_array($user) ? $user : null;
}

function render_page(string $title, string $content, string $layout = 'app'): void
{
    $user = current_user();
    $pageTitle = e($title);
    $contentHtml = $content;
    $layoutName = $layout;
    require dirname(__DIR__) . '/app/views/layouts/' . $layoutName . '.php';
}

function flash(string $key): ?string
{
    return Session::flash($key);
}

$path = parse_url((string) Request::server('REQUEST_URI', '/'), PHP_URL_PATH) ?: '/';
$scriptDir = rtrim(str_replace('\\', '/', dirname((string) Request::server('SCRIPT_NAME', '/'))), '/');
if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($path, $scriptDir)) {
    $path = substr($path, strlen($scriptDir)) ?: '/';
}
$path = '/' . trim($path, '/');
if ($path === '//') {
    $path = '/';
}
$method = strtoupper((string) Request::server('REQUEST_METHOD', 'GET'));

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

if ($method === 'POST') {
    verify_csrf();
}

if ($path === '/' && $method === 'GET') {
    $content = '<section class="hero"><div class="hero__copy"><p class="eyebrow">LAYANAN PUBLIK DESA SUKAMAJU</p><h1>Urus kebutuhan desa, <em>lebih dekat.</em></h1><p class="hero__lead">Layanan surat dan bantuan sosial dalam satu ruang digital yang mudah diakses, jelas prosesnya, dan dapat dipantau.</p><div class="hero__actions"><a class="button button--primary" href="' . e(url('login')) . '">Masuk ke layanan <span aria-hidden="true">→</span></a><a class="text-link" href="' . e(url('bantuan')) . '">Lihat cara kerja <span aria-hidden="true">↗</span></a></div><div class="hero__proof"><span class="proof-mark">✓</span><span><strong>Transparan sejak awal</strong><small>Pantau setiap tahap pengajuan</small></span></div></div><div class="hero__visual"><img class="hero__image" src="' . e(url('img/hero.svg')) . '" alt="Ilustrasi permukiman Desa Sukamaju"><div class="village-card"><div class="village-card__top"><span class="mini-seal">S</span><span><b>DESA SUKAMAJU</b><small>KABUPATEN NUSANTARA</small></span><span class="online-dot">●</span></div><div class="village-card__rule"></div><div class="village-card__body"><span class="village-card__label">PORTAL PELAYANAN</span><strong>Warga terlayani,<br>desa bertumbuh.</strong><div class="village-card__stats"><span><b>06</b><small>LAYANAN</small></span><span><b>24/7</b><small>AKSES</small></span><span><b>100%</b><small>TERPANTAU</small></span></div></div></div><div class="floating-note"><span class="note-check">✓</span><span><b>Pengajuan tercatat</b><small>Proses lebih terarah</small></span></div></div></section>';
    $content .= '<section class="service-strip"><div><span class="eyebrow">MULAI DARI SINI</span><h2>Layanan untuk setiap kebutuhan.</h2></div><a class="text-link" href="' . e(url('login')) . '">Jelajahi semua layanan <span aria-hidden="true">→</span></a></section><section class="service-grid"><a class="service-item" href="' . e(url('login')) . '"><span class="service-icon service-icon--blue">▤</span><span class="service-item__body"><b>Surat keterangan</b><small>Domisili, usaha, SKTM, dan lainnya</small></span><span class="service-arrow">↗</span></a><a class="service-item" href="' . e(url('login')) . '"><span class="service-icon service-icon--green">⌂</span><span class="service-item__body"><b>Bantuan sosial</b><small>Daftar program dan pantau status</small></span><span class="service-arrow">↗</span></a><a class="service-item" href="' . e(url('verifikasi')) . '"><span class="service-icon service-icon--gold">✓</span><span class="service-item__body"><b>Verifikasi dokumen</b><small>Pastikan surat digital Anda asli</small></span><span class="service-arrow">↗</span></a><a class="service-item" href="' . e(url('bantuan')) . '"><span class="service-icon service-icon--coral">?</span><span class="service-item__body"><b>Pusat bantuan</b><small>Temukan panduan dan jawaban</small></span><span class="service-arrow">↗</span></a></section><section class="steps-band"><div class="steps-heading"><span class="eyebrow">SINGKAT DAN JELAS</span><h2>Empat langkah. Satu urusan beres.</h2></div><div class="steps-list"><div class="step"><span>01</span><b>Buat akun</b><small>Gunakan data kependudukan Anda</small></div><div class="step"><span>02</span><b>Pilih layanan</b><small>Isi formulir sesuai kebutuhan</small></div><div class="step"><span>03</span><b>Pantau proses</b><small>Lihat pembaruan status kapan saja</small></div><div class="step"><span>04</span><b>Terima hasil</b><small>Unduh dokumen atau cek bantuan</small></div></div></section><section class="closing-band"><div><span class="eyebrow">DESA SUKAMAJU · MELAYANI SEPENUH HATI</span><h2>Mulai urusan Anda hari ini.</h2></div><a class="button button--light" href="' . e(url('login')) . '">Masuk / Daftar <span aria-hidden="true">→</span></a></section>';
    render_page('Beranda', $content, 'public');
    exit;
}

if ($path === '/login' && $method === 'GET') {
    $error = flash('error');
    $success = flash('success');
    $content = '<section class="login-shell"><div class="login-aside"><span class="eyebrow">AKSES LAYANAN WARGA</span><h1>Selamat datang<br>kembali.</h1><p>Masuk untuk mengajukan layanan dan mengikuti perkembangannya.</p><div class="login-aside__stamp">S<br><small>SM</small></div><span class="aside-caption">PEMERINTAH DESA SUKAMAJU</span></div><div class="login-panel"><a class="back-link" href="' . e(url()) . '">← Beranda</a><div class="login-panel__inner"><span class="eyebrow">AKUN PORTAL</span><h2>Masuk ke akun</h2><p class="muted">Gunakan NIK atau alamat email terdaftar.</p>' . ($error ? '<div class="alert alert--error" role="alert">' . e($error) . '</div>' : '') . ($success ? '<div class="alert alert--success" role="status">' . e($success) . '</div>' : '') . '<form method="post" action="' . e(url('login')) . '" class="login-form">' . csrf_field() . '<label class="field"><span>NIK atau email</span><input name="identifier" autocomplete="username" required maxlength="150" placeholder="contoh: 3500… atau nama@email.com"></label><label class="field"><span>Kata sandi</span><input type="password" name="password" autocomplete="current-password" required maxlength="255" placeholder="Masukkan kata sandi"></label><button class="button button--primary button--wide" type="submit">Masuk <span aria-hidden="true">→</span></button></form><p class="login-forgot"><a href="' . e(url('lupa-password')) . '">Lupa kata sandi?</a></p><div class="login-help"><span>Belum memiliki akun?</span> <a href="' . e(url('daftar')) . '">Daftar sebagai warga</a></div><div class="security-note"><span aria-hidden="true">◇</span> Data Anda dilindungi dan digunakan untuk keperluan layanan desa.</div></div></div></section>';
    render_page('Masuk', $content, 'auth');
    exit;
}

if ($path === '/login' && $method === 'POST') {
    $identifier = trim((string) Request::input('identifier', ''));
    $password = (string) Request::input('password', '');
    $connection = db();
    $user = null;
    if ($connection instanceof PDO) {
        if (AuthService::loginBlocked($identifier, Request::ip())) {
            http_response_code(429);
            $content = '<section class="page-heading"><span class="eyebrow">AKUN PORTAL</span><h1>Terlalu banyak percobaan</h1><p>Untuk keamanan, coba masuk kembali beberapa menit lagi.</p><a class="button button--primary" href="' . e(url('login')) . '">Kembali</a></section>';
            render_page('Tunggu Sebentar', $content, 'auth');
            exit;
        }
        $statement = $connection->prepare('SELECT u.id, u.nama, u.email, u.nik, u.password_hash, u.status, u.email_verified_at, u.session_version, r.kode AS role_kode FROM users u JOIN roles r ON r.id = u.role_id WHERE (u.nik = :nik OR LOWER(u.email) = :email) AND u.deleted_at IS NULL LIMIT 1');
        $statement->execute(['nik' => $identifier, 'email' => mb_strtolower($identifier)]);
        $user = $statement->fetch() ?: null;
    }
    if ($user && $user['status'] === 'aktif' && password_verify($password, (string) $user['password_hash'])) {
        $maintenance = db()?->prepare('SELECT nilai FROM pengaturan_sistem WHERE kunci = :key');
        if ($maintenance) {
            $maintenance->execute(['key' => 'app.maintenance']);
            if ($maintenance->fetchColumn() === '1' && $user['role_kode'] !== 'super_admin') {
                Session::flash('error', 'Aplikasi sedang dalam mode pemeliharaan. Hanya Super Admin yang dapat masuk sementara.');
                header('Location: ' . url('login'));
                exit;
            }
        }
        AuthService::recordLogin($identifier, Request::ip(), true, (int) $user['id'], (string) $user['role_kode']);
        Session::regenerate();
        unset($user['password_hash'], $user['status']);
        Session::set('user', $user);
        Session::flash('success', 'Selamat datang, ' . $user['nama'] . '.');
        $destinations = ['warga' => 'dashboard', 'operator_surat' => 'operator', 'pengelola_bansos' => 'pengelola', 'kepala_desa' => 'kades', 'super_admin' => 'admin'];
        header('Location: ' . url($destinations[$user['role_kode']] ?? 'dashboard'));
        exit;
    }
    if ($user && $user['status'] === 'pending' && empty($user['email_verified_at']) && password_verify($password, (string) $user['password_hash'])) {
        Session::set('pending_user_id', (int) $user['id']);
        header('Location: ' . url('verifikasi-otp'));
        exit;
    }
    if ($user && $user['status'] === 'pending' && !empty($user['email_verified_at']) && password_verify($password, (string) $user['password_hash'])) {
        Session::flash('error', 'Akun Anda menunggu persetujuan petugas desa.');
        header('Location: ' . url('login'));
        exit;
    }
    if ($connection instanceof PDO) AuthService::recordLogin($identifier, Request::ip(), false);
    Session::flash('error', 'NIK/email atau password salah.');
    header('Location: ' . url('login'));
    exit;
}

if ($path === '/lupa-password' && $method === 'GET') {
    $message = flash('success');
    $debugToken = flash('debug_reset_token');
    $content = '<section class="page-heading"><span class="eyebrow">PEMULIHAN AKUN</span><h1>Lupa kata sandi?</h1><p>Masukkan NIK atau email terdaftar. Jika akun ditemukan, instruksi pemulihan akan dikirim.</p></section><section class="form-surface">' . ($message ? '<div class="alert alert--success" role="status">' . e($message) . '</div>' : '') . '<form method="post" action="' . e(url('lupa-password')) . '" class="otp-form">' . csrf_field() . '<label class="field"><span>NIK atau email</span><input name="identifier" maxlength="150" required></label><button class="button button--primary" type="submit">Kirim instruksi</button></form>' . ($debugToken ? '<p class="debug-otp">Token pemulihan pengembangan: <a href="' . e(url('reset-password/' . $debugToken)) . '">Buka tautan reset</a></p>' : '') . '</section>';
    render_page('Lupa Kata Sandi', $content, 'auth');
    exit;
}

if ($path === '/lupa-password' && $method === 'POST') {
    try {
        AuthService::requestPasswordReset(trim((string) Request::input('identifier', '')));
    } catch (Throwable) {
    }
    Session::flash('success', 'Jika data cocok dengan akun, instruksi pemulihan telah dibuat. Periksa email atau log pengembangan.');
    header('Location: ' . url('lupa-password'));
    exit;
}

if (preg_match('#^/reset-password/([a-f0-9]{64})$#', $path, $resetMatch) === 1 && $method === 'GET') {
    $token = $resetMatch[1];
    $content = '<section class="page-heading"><span class="eyebrow">PEMULIHAN AKUN</span><h1>Buat kata sandi baru</h1><p>Gunakan minimal 10 karakter, huruf besar, huruf kecil, dan angka.</p></section><section class="form-surface"><form method="post" action="' . e(url('reset-password/' . $token)) . '" class="otp-form">' . csrf_field() . '<label class="field"><span>Kata sandi baru</span><input type="password" name="password" minlength="10" autocomplete="new-password" required></label><label class="field"><span>Ulangi kata sandi</span><input type="password" name="password_confirm" minlength="10" autocomplete="new-password" required></label><button class="button button--primary" type="submit">Simpan kata sandi</button></form></section>';
    render_page('Atur Ulang Kata Sandi', $content, 'auth');
    exit;
}

if (preg_match('#^/reset-password/([a-f0-9]{64})$#', $path, $resetMatch) === 1 && $method === 'POST') {
    $password = (string) Request::input('password', '');
    if ($password !== (string) Request::input('password_confirm', '')) {
        Session::flash('error', 'Konfirmasi kata sandi belum sama.');
        header('Location: ' . url('reset-password/' . $resetMatch[1]));
        exit;
    }
    try {
        if (!AuthService::resetPassword($resetMatch[1], $password)) throw new RuntimeException('Tautan tidak valid atau sudah kedaluwarsa.');
        Session::flash('success', 'Kata sandi berhasil diperbarui. Silakan masuk.');
        header('Location: ' . url('login'));
        exit;
    } catch (Throwable $exception) {
        Session::flash('error', $exception->getMessage());
        header('Location: ' . url('reset-password/' . $resetMatch[1]));
        exit;
    }
}

if ($path === '/logout' && $method === 'POST') {
    Session::clear();
    Session::regenerate();
    Session::flash('success', 'Anda telah keluar dari akun.');
    header('Location: ' . url());
    exit;
}

if ($path === '/verifikasi' && $method === 'GET') {
    $token = trim((string) Request::query('token', ''));
    $record = null;
    if ($token !== '') {
        try {
            $record = App\Services\CitizenRequestService::verifyLetter($token);
            if (!$record) $record = App\Services\CitizenRequestService::verifyBenefitSk($token);
        } catch (Throwable) { $record = null; }
    }
    $content = '<section class="page-heading"><span class="eyebrow">LAYANAN PUBLIK</span><h1>Verifikasi surat digital</h1><p>Periksa keaslian dokumen yang diterbitkan Portal Desa Sukamaju.</p></section><section class="form-surface"><form class="search-form" method="get" action="' . e(url('verifikasi')) . '"><label class="field"><span>Token verifikasi</span><input name="token" value="' . e($token) . '" minlength="32" maxlength="32" placeholder="Masukkan token dari surat" required></label><button class="button button--primary" type="submit">Periksa dokumen</button></form>';
    if ($token === '') {
        $content .= '<p class="form-note">Token verifikasi tercantum pada dokumen digital yang telah ditandatangani.</p>';
    } elseif (!$record) {
        $content .= '<div class="alert alert--error" role="status">Token tidak ditemukan atau tidak valid.</div>';
    } else {
        $valid = !empty($record['valid']);
        $content .= '<div class="alert alert--' . ($valid ? 'success' : 'error') . '" role="status"><b>' . ($valid ? 'Tanda tangan valid' : 'Tanda tangan tidak valid') . '</b><p>' . ($valid ? 'Hash dokumen cocok dengan tanda tangan digital yang tersimpan.' : 'Hash atau tanda tangan tidak cocok; jangan gunakan dokumen ini sebagai surat resmi.') . '</p></div><div class="table-scroll"><table class="data-table"><tbody>';
        foreach (['Nomor surat' => $record['nomor_surat'], 'Kode pengajuan' => $record['nomor_tiket'], 'Pemohon' => $record['nama_pemohon'], 'Jenis surat' => $record['jenis_surat'], 'Waktu tanda tangan' => $record['ditandatangani_at']] as $label => $value) $content .= '<tr><th>' . e($label) . '</th><td>' . e((string) $value) . '</td></tr>';
        $content .= '</tbody></table></div>';
        if ($valid) {
            $content .= '<div class="panel-heading"><div><span class="eyebrow">DOKUMEN TERVERIFIKASI</span><h2>Surat digital</h2></div><button class="button button--primary" type="button" data-print>Buka / Simpan sebagai PDF</button></div><article class="letter-paper">' . (string) $record['konten_html'] . '</article>';
        }
    }
    $content .= '</section>';
    render_page('Verifikasi Surat', $content, 'public');
    exit;
}

if ($path === '/bantuan' && $method === 'GET') {
    $content = '<section class="page-heading"><span class="eyebrow">PUSAT BANTUAN</span><h1>Ada yang bisa kami bantu?</h1><p>Panduan singkat layanan Portal Desa Sukamaju.</p></section><div class="faq-list"><details open><summary>Bagaimana cara mengajukan surat?</summary><p>Masuk ke akun warga, pilih layanan surat, lengkapi formulir dan persyaratan, lalu pantau statusnya dari menu Pengajuan Saya.</p></details><details><summary>Bagaimana cara mendaftar bantuan sosial?</summary><p>Pilih program yang sedang dibuka, daftarkan satu kali untuk setiap Kartu Keluarga, dan lengkapi data serta dokumen yang diminta.</p></details><details><summary>Di mana saya dapat melihat status pengajuan?</summary><p>Status dan catatan petugas tersedia pada halaman detail pengajuan setelah Anda masuk.</p></details></div>';
    render_page('Pusat Bantuan', $content, 'public');
    exit;
}

if ($path === '/daftar' && $method === 'GET') {
    $error = flash('error');
    $content = '<section class="page-heading"><span class="eyebrow">AKUN WARGA</span><h1>Daftar layanan digital</h1><p>Isi data sesuai KTP dan Kartu Keluarga yang tercatat di desa.</p></section><section class="form-surface"><form class="registration-form" method="post" action="' . e(url('daftar')) . '" enctype="multipart/form-data">' . csrf_field() . ($error ? '<div class="alert alert--error" role="alert">' . e($error) . '</div>' : '') . '<h2>Data identitas</h2><div class="form-grid"><label class="field"><span>NIK</span><input name="nik" inputmode="numeric" autocomplete="off" minlength="16" maxlength="16" pattern="[0-9]{16}" required></label><label class="field"><span>Nomor Kartu Keluarga</span><input name="no_kk" inputmode="numeric" minlength="16" maxlength="16" pattern="[0-9]{16}" required></label><label class="field"><span>Nama lengkap sesuai KTP</span><input name="nama" autocomplete="name" maxlength="150" required></label><label class="field"><span>Tanggal lahir</span><input type="date" name="tanggal_lahir" autocomplete="bday"></label><label class="field"><span>Email</span><input type="email" name="email" autocomplete="email" maxlength="150" required></label><label class="field"><span>Nomor telepon (opsional)</span><input type="tel" name="telepon" autocomplete="tel" maxlength="20" placeholder="08xxxxxxxxxx"></label><label class="field"><span>Kata sandi</span><input type="password" name="password" autocomplete="new-password" minlength="10" required><small>Minimal 10 karakter, gunakan huruf besar, huruf kecil, dan angka.</small></label></div><h2 class="form-section-title">Verifikasi identitas</h2><div class="form-grid"><label class="field"><span>Foto KTP (JPG/PNG, maks. 2 MB)</span><input type="file" name="foto_ktp" accept="image/jpeg,image/png" required></label><label class="field"><span>Selfie bersama KTP (JPG/PNG, maks. 2 MB)</span><input type="file" name="selfie_ktp" accept="image/jpeg,image/png" required></label></div><label class="check-row"><input type="checkbox" name="setuju" value="1" required><span>Saya menyetujui syarat layanan dan menyatakan data yang diberikan benar.</span></label><button class="button button--primary" type="submit">Daftar dan kirim kode OTP <span aria-hidden="true">→</span></button></form></section>';
    render_page('Daftar Warga', $content, 'auth');
    exit;
}

if ($path === '/daftar' && $method === 'POST') {
    if ((string) Request::input('setuju', '') !== '1') {
        Session::flash('error', 'Persetujuan syarat layanan wajib dicentang.');
        header('Location: ' . url('daftar'));
        exit;
    }
    try {
        $registrationSetting = db()?->prepare('SELECT nilai FROM pengaturan_sistem WHERE kunci = :key');
        if ($registrationSetting) {
            $registrationSetting->execute(['key' => 'registrasi.buka']);
            if ($registrationSetting->fetchColumn() === '0') throw new RuntimeException('Pendaftaran warga sedang ditutup. Silakan hubungi kantor desa.');
        }
        $files = ['foto_ktp' => Request::file('foto_ktp'), 'selfie_ktp' => Request::file('selfie_ktp')];
        $userId = AuthService::register([
            'nik' => Request::input('nik'), 'no_kk' => Request::input('no_kk'), 'nama' => Request::input('nama'),
            'tanggal_lahir' => Request::input('tanggal_lahir'), 'email' => Request::input('email'),
            'telepon' => Request::input('telepon'), 'password' => Request::input('password'),
        ], $files);
        Session::set('pending_user_id', $userId);
        header('Location: ' . url('verifikasi-otp'));
        exit;
    } catch (Throwable $exception) {
        Session::flash('error', $exception instanceof PDOException ? 'Pendaftaran gagal diproses. Periksa koneksi database dan data Anda.' : $exception->getMessage());
        header('Location: ' . url('daftar'));
        exit;
    }
}

if ($path === '/verifikasi-otp' && $method === 'GET') {
    $userId = (int) Session::get('pending_user_id', 0);
    if ($userId < 1) {
        header('Location: ' . url('daftar'));
        exit;
    }
    $debugOtp = flash('debug_otp');
    $error = flash('error');
    $success = flash('success');
    $content = '<section class="page-heading"><span class="eyebrow">VERIFIKASI AKUN</span><h1>Masukkan kode OTP</h1><p>Kode 6 digit berlaku selama 5 menit. Pada konfigurasi pengembangan, kode tersedia di log aplikasi.</p></section><section class="form-surface">' . ($error ? '<div class="alert alert--error" role="alert">' . e($error) . '</div>' : '') . ($success ? '<div class="alert alert--success" role="status">' . e($success) . '</div>' : '') . '<form method="post" action="' . e(url('verifikasi-otp')) . '" class="otp-form">' . csrf_field() . '<label class="field"><span>Kode verifikasi</span><input name="kode" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required></label><button class="button button--primary" type="submit">Verifikasi akun</button></form><form method="post" action="' . e(url('verifikasi-otp/kirim-ulang')) . '" class="resend-form">' . csrf_field() . '<button class="text-button" type="submit">Kirim ulang kode</button></form>' . ($debugOtp !== null ? '<p class="debug-otp">Kode OTP pengembangan: <strong>' . e($debugOtp) . '</strong></p>' : '') . '</section>';
    render_page('Verifikasi OTP', $content, 'auth');
    exit;
}

if ($path === '/verifikasi-otp/kirim-ulang' && $method === 'POST') {
    $userId = (int) Session::get('pending_user_id', 0);
    if ($userId < 1) {
        header('Location: ' . url('daftar'));
        exit;
    }
    try {
        AuthService::resendOtp($userId);
        Session::flash('success', 'Kode verifikasi baru telah dibuat.');
    } catch (Throwable $exception) {
        Session::flash('error', $exception->getMessage());
    }
    header('Location: ' . url('verifikasi-otp'));
    exit;
}

$interfaceCatalog = require dirname(__DIR__) . '/config/interfaces.php';
$interfacesByPath = [];
foreach ($interfaceCatalog as $interfaceId => $interface) {
    $interface['id'] = $interfaceId;
    $interfacesByPath[$interface['path']] = $interface;
}
if (isset($interfacesByPath[$path]) && !in_array($path, ['/', '/login', '/daftar', '/lupa-password', '/verifikasi-otp', '/bantuan', '/verifikasi', '/admin/penduduk'], true) && preg_match('#^/admin/penduduk/\d+/(ubah|hapus)$#', $path) !== 1) {
    $interface = $interfacesByPath[$path];
    $user = current_user();
    if ($interface['role'] !== null && $interface['role'] !== 'any' && !$user) {
        Session::flash('error', 'Silakan masuk untuk melanjutkan.');
        header('Location: ' . url('login'));
        exit;
    }
    if ($interface['role'] === 'any' && !$user) {
        Session::flash('error', 'Silakan masuk untuk mengelola akun.');
        header('Location: ' . url('login'));
        exit;
    }
    if ($user && $interface['role'] !== null && $interface['role'] !== 'any' && ($user['role_kode'] ?? '') !== $interface['role']) {
        http_response_code(403);
        render_error('Akses tidak tersedia', 'Akun Anda tidak memiliki akses ke ruang kerja ini.');
        exit;
    }
    if ($method !== 'GET' && $method !== 'POST') {
        http_response_code(405);
        render_error('Metode tidak didukung', 'Gunakan tautan atau formulir yang tersedia pada halaman.');
        exit;
    }
    if ($interface['id'] === 'A4.3' && $method === 'GET' && Request::query('berkas') !== null) {
        $fileId = filter_var(Request::query('berkas'), FILTER_VALIDATE_INT);
        $attachment = $fileId ? Database::fetch(
            'SELECT b.path, b.nama_asli, b.mime FROM berkas_bansos b JOIN pendaftaran_bansos p ON p.id = b.pendaftaran_id WHERE b.id = :id',
            ['id' => $fileId]
        ) : null;
        $relativePath = (string) ($attachment['path'] ?? '');
        $storageDirectory = realpath(dirname(__DIR__) . '/storage/uploads/bansos');
        $filePath = preg_match('#^storage/uploads/bansos/[a-f0-9]{32}\.(pdf|jpg|png)$#D', $relativePath) === 1
            ? realpath(dirname(__DIR__) . '/' . $relativePath)
            : false;
        $allowedMimeTypes = ['application/pdf', 'image/jpeg', 'image/png'];
        if (!$attachment || !$storageDirectory || !$filePath || !str_starts_with($filePath, $storageDirectory . DIRECTORY_SEPARATOR) || !is_file($filePath) || !in_array($attachment['mime'], $allowedMimeTypes, true)) {
            http_response_code(404);
            render_error('Berkas tidak ditemukan', 'Lampiran tidak tersedia atau sudah dipindahkan.');
            exit;
        }
        header('Content-Type: ' . $attachment['mime']);
        header('Content-Length: ' . (string) filesize($filePath));
        header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode(basename((string) $attachment['nama_asli'])));
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit;
    }
    if ($interface['id'] === 'A3.3' && $method === 'GET' && Request::query('berkas') !== null) {
        $fileId = filter_var(Request::query('berkas'), FILTER_VALIDATE_INT);
        $attachment = $fileId ? App\Services\CitizenRequestService::operatorLetterFile($fileId) : null;
        $relativePath = (string) ($attachment['path'] ?? '');
        $storageDirectory = realpath(dirname(__DIR__) . '/storage/uploads/surat');
        $filePath = preg_match('#^storage/uploads/surat/[a-f0-9]{32}\.(pdf|jpg|png)$#D', $relativePath) === 1
            ? realpath(dirname(__DIR__) . '/' . $relativePath)
            : false;
        $allowedMimeTypes = ['application/pdf', 'image/jpeg', 'image/png'];
        if (!$attachment || !$storageDirectory || !$filePath || !str_starts_with($filePath, $storageDirectory . DIRECTORY_SEPARATOR) || !is_file($filePath) || !in_array($attachment['mime'], $allowedMimeTypes, true)) {
            http_response_code(404);
            render_error('Berkas tidak ditemukan', 'Lampiran tidak tersedia atau sudah dipindahkan.');
            exit;
        }
        header('Content-Type: ' . $attachment['mime']);
        header('Content-Length: ' . (string) filesize($filePath));
        header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode(basename((string) $attachment['nama_asli'])));
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit;
    }
    if ($method === 'POST' && in_array($interface['id'], ['A2.2', 'A2.3', 'A2.4', 'A2.6'], true)) {
        try {
            $userId = (int) ($user['id'] ?? 0);
            if ($interface['id'] === 'A2.2' || $interface['id'] === 'A2.3') {
                $categories = $interface['id'] === 'A2.2' ? 'umum' : ['nikah', 'pindah'];
                $requestId = App\Services\CitizenRequestService::createLetter($userId, $categories, $_POST);
                $requirements = App\Services\CitizenRequestService::letterRequirements($userId, $requestId);
                $requiredCount = count(array_filter($requirements, static fn (array $requirement): bool => !empty($requirement['wajib'])));
                $uploadedRequired = 0;
                foreach ($requirements as $requirement) {
                    $file = Request::file('berkas_' . (int) $requirement['id']);
                    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                    App\Services\CitizenRequestService::uploadLetterFile($userId, $requestId, (int) $requirement['id'], $file);
                    if (!empty($requirement['wajib'])) $uploadedRequired++;
                }
                if ($uploadedRequired === $requiredCount) {
                    App\Services\CitizenRequestService::submitLetter($userId, $requestId);
                    Session::flash('success', 'Pengajuan dan berkas persyaratan berhasil dikirim ke operator.');
                    header('Location: ' . url('warga/pengajuan'));
                } else {
                    Session::flash('success', 'Draft tersimpan. Lengkapi berkas yang belum diunggah untuk mengirim pengajuan.');
                    header('Location: ' . url('warga/pengajuan/berkas?id=' . $requestId));
                }
                exit;
            }
            if ($interface['id'] === 'A2.4') {
                $requestId = filter_var(Request::input('pengajuan_id', 0), FILTER_VALIDATE_INT) ?: 0;
                if (Request::input('aksi') === 'unggah') {
                    App\Services\CitizenRequestService::uploadLetterFile(
                        $userId,
                        $requestId,
                        (int) (filter_var(Request::input('persyaratan_id', 0), FILTER_VALIDATE_INT) ?: 0),
                        Request::file('berkas') ?? []
                    );
                    Session::flash('success', 'Berkas berhasil diunggah.');
                } elseif (Request::input('aksi') === 'kirim') {
                    App\Services\CitizenRequestService::submitLetter($userId, $requestId);
                    Session::flash('success', 'Pengajuan surat berhasil dikirim ke petugas.');
                    header('Location: ' . url('warga/pengajuan'));
                    exit;
                } else {
                    throw new RuntimeException('Aksi formulir tidak dikenali.');
                }
                header('Location: ' . url('warga/pengajuan/berkas?id=' . $requestId));
                exit;
            }
            if ($interface['id'] === 'A2.6') {
                $applicationId = filter_var(Request::input('pendaftaran_id', 0), FILTER_VALIDATE_INT) ?: 0;
                if (Request::input('aksi') === 'unggah') {
                    App\Services\CitizenRequestService::uploadBenefitFile(
                        $userId,
                        $applicationId,
                        (int) (filter_var(Request::input('persyaratan_id', 0), FILTER_VALIDATE_INT) ?: 0),
                        Request::file('berkas') ?? []
                    );
                    Session::flash('success', 'Berkas persyaratan bansos berhasil diunggah.');
                    header('Location: ' . url('warga/bansos/daftar?id=' . $applicationId));
                    exit;
                }
                if (Request::input('aksi') === 'kirim') {
                    App\Services\CitizenRequestService::submitBenefitApplication($userId, $applicationId);
                    Session::flash('success', 'Pendaftaran bantuan berhasil dikirim.');
                    header('Location: ' . url('warga/pengajuan'));
                    exit;
                }
                $applicationId = App\Services\CitizenRequestService::createBenefitDraft($userId, $_POST);
                Session::flash('success', 'Draft pendaftaran tersimpan. Lengkapi persyaratan sebelum mengirim.');
                header('Location: ' . url('warga/bansos/daftar?id=' . $applicationId));
                exit;
            }
        } catch (Throwable $exception) {
            Session::flash('error', $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Pengajuan belum dapat disimpan. Pastikan migrasi database sudah berhasil, lalu coba lagi.');
            $suffix = match ($interface['id']) {
                'A2.4' => '?id=' . (int) (filter_var(Request::input('pengajuan_id', 0), FILTER_VALIDATE_INT) ?: 0),
                'A2.6' => '?id=' . (int) (filter_var(Request::input('pendaftaran_id', 0), FILTER_VALIDATE_INT) ?: 0),
                default => '',
            };
            $target = in_array($interface['id'], ['A2.2', 'A2.3'], true) && isset($requestId) && $requestId > 0
                ? 'warga/pengajuan/berkas?id=' . $requestId
                : ltrim((string) $interface['path'], '/') . $suffix;
            header('Location: ' . url($target));
            exit;
        }
        header('Location: ' . url(ltrim((string) $interface['path'], '/')));
        exit;
    }
    if ($method === 'POST' && $interface['id'] === 'A3.4') {
        $requestId = filter_var(Request::input('pengajuan_id', 0), FILTER_VALIDATE_INT) ?: 0;
        try {
            App\Services\CitizenRequestService::reviewLetter(
                (int) ($user['id'] ?? 0),
                $requestId,
                (string) Request::input('keputusan', ''),
                (string) Request::input('kategori', ''),
                (string) Request::input('keterangan', '')
            );
            $approved = Request::input('keputusan') === 'setujui';
            Session::flash('success', $approved ? 'Pengajuan disetujui dan draft surat otomatis dibuat.' : 'Keputusan dan keterangan berhasil dicatat.');
            header('Location: ' . url($approved ? 'operator/pengajuan/draft?id=' . $requestId : 'operator/pengajuan/detail?id=' . $requestId));
        } catch (Throwable $exception) {
            Session::flash('error', $exception instanceof RuntimeException ? $exception->getMessage() : 'Keputusan belum dapat disimpan.');
            header('Location: ' . url('operator/pengajuan/revisi?id=' . $requestId));
        }
        exit;
    }
    if ($method === 'POST' && $interface['id'] === 'A3.5') {
        $requestId = filter_var(Request::input('pengajuan_id', 0), FILTER_VALIDATE_INT) ?: 0;
        try {
            App\Services\CitizenRequestService::forwardLetterDraft((int) ($user['id'] ?? 0), $requestId);
            Session::flash('success', 'Draft diteruskan ke antrean tanda tangan Kepala Desa.');
            header('Location: ' . url('kades/surat'));
        } catch (Throwable $exception) {
            Session::flash('error', $exception instanceof RuntimeException ? $exception->getMessage() : 'Draft belum dapat diteruskan.');
            header('Location: ' . url('operator/pengajuan/draft?id=' . $requestId));
        }
        exit;
    }
    if ($method === 'POST' && $interface['id'] === 'A5.3') {
        $requestId = filter_var(Request::input('pengajuan_id', 0), FILTER_VALIDATE_INT) ?: 0;
        try {
            $token = App\Services\CitizenRequestService::signLetter(
                (int) ($user['id'] ?? 0),
                $requestId,
                (string) Request::input('passphrase', ''),
                Request::ip(),
                Request::userAgent()
            );
            Session::flash('success', 'Surat berhasil ditandatangani secara digital.');
            header('Location: ' . url('verifikasi?token=' . $token));
        } catch (Throwable $exception) {
            Session::flash('error', $exception instanceof RuntimeException ? $exception->getMessage() : 'Tanda tangan belum dapat disimpan.');
            header('Location: ' . url('kades/surat/detail?id=' . $requestId));
        }
        exit;
    }
    if ($method === 'POST' && $interface['id'] === 'A4.3') {
        $applicationId = filter_var(Request::input('pendaftaran_id', 0), FILTER_VALIDATE_INT) ?: 0;
        try {
            $skId = App\Services\CitizenRequestService::processBenefitUnified((int) ($user['id'] ?? 0), $applicationId, $_POST);
            Session::flash('success', $skId > 0 ? 'Verifikasi, survey, scoring, dan tanda tangan pengelola selesai. Dokumen diteruskan ke Kepala Desa.' : 'Keputusan verifikasi bansos berhasil disimpan.');
            header('Location: ' . url('pengelola/pendaftar/verifikasi?id=' . $applicationId));
        } catch (Throwable $exception) {
            Session::flash('error', $exception instanceof RuntimeException ? $exception->getMessage() : 'Keputusan verifikasi belum dapat diproses.');
            header('Location: ' . url('pengelola/pendaftar/verifikasi?id=' . $applicationId));
        }
        exit;
    }
    if ($method === 'POST' && $interface['id'] === 'A5.5') {
        $skId = filter_var(Request::input('sk_id', 0), FILTER_VALIDATE_INT) ?: 0;
        try {
            $token = App\Services\CitizenRequestService::signBenefitSk((int) ($user['id'] ?? 0), $skId, (string) Request::input('passphrase', ''), Request::ip(), Request::userAgent());
            Session::flash('success', 'Dokumen jadwal dan hasil survey berhasil disetujui serta ditandatangani.');
            header('Location: ' . url('verifikasi?token=' . $token));
        } catch (Throwable $exception) {
            Session::flash('error', $exception instanceof RuntimeException ? $exception->getMessage() : 'Approval belum dapat diproses.');
            header('Location: ' . url('kades/bansos/detail?id=' . $skId));
        }
        exit;
    }
    if ($method === 'POST' && $interface['id'] === 'A6.5') {
        $userId = filter_var(Request::input('user_id', 0), FILTER_VALIDATE_INT) ?: 0;
        $action = (string) Request::input('aksi', '');
        try {
            if ($userId < 1) throw new RuntimeException('Pengguna tidak valid.');
            $target = Database::fetch('SELECT u.id,r.kode AS role_kode FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=:id AND u.deleted_at IS NULL', ['id'=>$userId]);
            if (!$target) throw new RuntimeException('Pengguna tidak ditemukan.');
            if ($target['role_kode'] === 'super_admin' && (int)$target['id'] === (int)$user['id']) throw new RuntimeException('Akun Super Admin aktif tidak dapat dinonaktifkan atau diturunkan.');
            if ($action === 'ubah_role') {
                $roleId = filter_var(Request::input('role_id', 0), FILTER_VALIDATE_INT) ?: 0;
                $role = Database::fetch('SELECT id,kode,nama FROM roles WHERE id=:id', ['id'=>$roleId]);
                if (!$role) throw new RuntimeException('Role tidak valid.');
                Database::query('UPDATE users SET role_id=:role,session_version=session_version+1,updated_at=NOW() WHERE id=:id', ['role'=>$roleId,'id'=>$userId]);
                Database::query('INSERT INTO audit_log (user_id,peran,aksi,entitas,entitas_id,deskripsi,ip,user_agent) VALUES (:user,:role,:aksi,:entitas,:entity_id,:desc,:ip,:agent)', ['user'=>$user['id'],'role'=>'super_admin','aksi'=>'user.role.update','entitas'=>'users','entity_id'=>$userId,'desc'=>'Role pengguna diubah menjadi '.$role['nama'].'.','ip'=>Request::ip(),'agent'=>Request::userAgent()]);
            } elseif ($action === 'ubah_status') {
                $status = (string) Request::input('status','');
                if (!in_array($status,['aktif','suspend','pending','ditolak'],true)) throw new RuntimeException('Status pengguna tidak valid.');
                Database::query('UPDATE users SET status=:status,session_version=session_version+1,updated_at=NOW() WHERE id=:id', ['status'=>$status,'id'=>$userId]);
                Database::query('INSERT INTO audit_log (user_id,peran,aksi,entitas,entitas_id,deskripsi,ip,user_agent) VALUES (:user,:role,:aksi,:entitas,:entity_id,:desc,:ip,:agent)', ['user'=>$user['id'],'role'=>'super_admin','aksi'=>'user.status.update','entitas'=>'users','entity_id'=>$userId,'desc'=>'Status pengguna diubah menjadi '.$status.'.','ip'=>Request::ip(),'agent'=>Request::userAgent()]);
            } else throw new RuntimeException('Aksi pengguna tidak dikenal.');
            Session::flash('success','Perubahan akun pengguna berhasil disimpan.');
        } catch (Throwable $exception) {
            Session::flash('error',$exception instanceof RuntimeException?$exception->getMessage():'Perubahan akun belum dapat disimpan.');
        }
        header('Location: '.url('admin/user')); exit;
    }
    if ($method === 'POST' && $interface['id'] === 'A6.10') {
        try {
            $directory=dirname(__DIR__).'/storage/backups';
            if (!is_dir($directory)&&!mkdir($directory,0775,true)&&!is_dir($directory)) throw new RuntimeException('Folder backup tidak dapat dibuat.');
            $name='backup-portal-desa-'.date('Ymd-His').'.sql'; $path=$directory.'/'.$name;
            $exe='C:\xampp\mysql\bin\mysqldump.exe';
            if (!is_file($exe)) throw new RuntimeException('mysqldump tidak ditemukan pada instalasi XAMPP.');
            $host=Env::get('DB_HOST','127.0.0.1'); $port=Env::get('DB_PORT','3306'); $db=Env::get('DB_NAME','portal_desa'); $dbUser=Env::get('DB_USER','root'); $dbPass=Env::get('DB_PASS','');
            $command=escapeshellarg($exe).' --host='.escapeshellarg($host).' --port='.escapeshellarg($port).' --user='.escapeshellarg($dbUser).($dbPass!==''?' --password='.escapeshellarg($dbPass):'').' --single-transaction --routines --triggers '.escapeshellarg($db).' > '.escapeshellarg($path).' 2>&1';
            exec($command,$output,$code);
            if ($code!==0||!is_file($path)||filesize($path)<20) throw new RuntimeException('Proses backup gagal: '.implode(' | ',array_slice($output,0,3)));
            $size=(int)filesize($path); $hash=hash_file('sha256',$path);
            Database::query('INSERT INTO backup_log (nama_file,ukuran_bytes,jenis,status,dibuat_oleh,catatan,sha256) VALUES (:file,:size,\'manual\',\'berhasil\',:user,:catatan,:hash)', ['file'=>$name,'size'=>$size,'user'=>$user['id'],'catatan'=>'Backup manual dibuat dari konsol Super Admin.','hash'=>$hash]);
            Database::query('INSERT INTO audit_log (user_id,peran,aksi,entitas,deskripsi,ip,user_agent) VALUES (:user,:role,:aksi,:entitas,:desc,:ip,:agent)', ['user'=>$user['id'],'role'=>'super_admin','aksi'=>'backup.create','entitas'=>'backup','desc'=>'Backup database manual berhasil dibuat.','ip'=>Request::ip(),'agent'=>Request::userAgent()]);
            Session::flash('success','Backup database berhasil dibuat: '.$name);
        } catch (Throwable $exception) {
            try { Database::query('INSERT INTO backup_log (nama_file,ukuran_bytes,jenis,status,dibuat_oleh,catatan) VALUES (:file,0,\'manual\',\'gagal\',:user,:catatan)', ['file'=>'backup-gagal-'.date('Ymd-His').'.sql','user'=>$user['id'],'catatan'=>$exception instanceof RuntimeException?$exception->getMessage():'Backup gagal.']); } catch (Throwable) {}
            Session::flash('error',$exception instanceof RuntimeException?$exception->getMessage():'Backup database belum dapat dibuat.');
        }
        header('Location: '.url('admin/backup')); exit;
    }
    render_page((string) $interface['title'], render_interface_screen($interface, $interfaceCatalog, $user), $user ? 'app' : 'public');
    exit;
}

if ($path === '/admin/penduduk' && $method === 'GET') {
    $user = current_user();
    if (!$user) {
        Session::flash('error', 'Silakan masuk untuk melanjutkan.');
        header('Location: ' . url('login'));
        exit;
    }
    if (($user['role_kode'] ?? '') !== 'super_admin') {
        http_response_code(403);
        render_error('Akses tidak tersedia', 'Fitur ini hanya dapat digunakan oleh administrator.');
        exit;
    }
    $result = Penduduk::paginate((string) Request::query('q', ''), (int) Request::query('page', 1), (int) Request::query('per_page', 10));
    $rowsHtml = '';
    foreach ($result['data'] as $row) {
        $rowsHtml .= '<tr><td>' . e(substr($row['nik'], 0, 4) . '********' . substr($row['nik'], -4)) . '</td><td>' . e($row['nama']) . '</td><td>' . e($row['jenis_kelamin']) . '</td><td>' . e($row['tanggal_lahir']) . '</td><td>' . e(substr($row['no_kk'], 0, 4) . '********' . substr($row['no_kk'], -4)) . '</td><td>' . e($row['rt']) . '</td><td>' . e($row['status_hidup']) . '</td></tr>';
    }
    if ($rowsHtml === '') $rowsHtml = '<tr><td colspan="7">Belum ada data penduduk.</td></tr>';
    $content = '<div class="workspace"><main class="workspace-main"><div class="workspace-content"><header class="workspace-topline"><div><span class="eyebrow">SUPER ADMIN / A6.2</span><h1>Master Data Kependudukan</h1><p>Menampilkan ' . count($result['data']) . ' dari ' . $result['total'] . ' penduduk.</p></div></header><section class="data-panel interface-panel"><form class="table-toolbar" method="get"><label class="field"><span class="sr-only">Cari penduduk</span><input name="q" value="' . e(Request::query('q', '')) . '" placeholder="Cari NIK, nama, atau No. KK"></label><button class="button button--secondary" type="submit">Cari</button></form><div class="table-scroll"><table class="data-table"><thead><tr><th>NIK</th><th>Nama</th><th>JK</th><th>Tanggal lahir</th><th>No. KK</th><th>RT</th><th>Status</th></tr></thead><tbody>' . $rowsHtml . '</tbody></table></div></section></div></main></div>';
    render_page('Master Data Kependudukan', $content, 'app');
    exit;
}

if ($path === '/admin/penduduk/buat') {
    http_response_code(404);
    render_error('Halaman tidak ditemukan', 'Data penduduk baru dicatat melalui pendaftaran warga.');
    exit;
}

if (preg_match('#^/admin/penduduk/\d+/ubah$#', $path) === 1) {
    $user = current_user();
    if (!$user) {
        Session::flash('error', 'Silakan masuk untuk melanjutkan.');
        header('Location: ' . url('login'));
        exit;
    }
    if (($user['role_kode'] ?? '') !== 'super_admin') {
        http_response_code(403);
        render_error('Akses tidak tersedia', 'Fitur ini hanya dapat digunakan oleh administrator.');
        exit;
    }
    if ($method === 'GET') {
        $editId = preg_match('#^/admin/penduduk/(\d+)/ubah$#', $path, $editMatch) === 1 ? (int) $editMatch[1] : 0;
        $record = $editId > 0 ? Penduduk::find($editId) : [];
        $record ??= [];
        $formAction = 'admin/penduduk/' . $editId . '/ubah';
        $content = '<div class="workspace"><main class="workspace-main"><div class="workspace-content"><header class="workspace-topline"><div><span class="eyebrow">SUPER ADMIN / A6.2</span><h1>Ubah data penduduk</h1></div></header><section class="data-panel interface-panel"><form class="interface-form" method="post" action="' . e(url($formAction)) . '">' . csrf_field() . '<label class="field"><span>NIK (16 digit)</span><input name="nik" value="' . e($record['nik'] ?? '') . '" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" required></label><label class="field"><span>ID Kartu Keluarga</span><input type="number" name="kk_id" value="' . e($record['kk_id'] ?? '') . '" min="1" required></label><label class="field"><span>Nama lengkap</span><input name="nama" value="' . e($record['nama'] ?? '') . '" maxlength="150" required></label><label class="field"><span>Jenis kelamin</span><select name="jenis_kelamin"><option value="L"' . (($record['jenis_kelamin'] ?? '') === 'L' ? ' selected' : '') . '>Laki-laki</option><option value="P"' . (($record['jenis_kelamin'] ?? '') === 'P' ? ' selected' : '') . '>Perempuan</option></select></label><label class="field"><span>Tanggal lahir</span><input type="date" name="tanggal_lahir" value="' . e($record['tanggal_lahir'] ?? '') . '" required></label><label class="field"><span>Tempat lahir</span><input name="tempat_lahir" value="' . e($record['tempat_lahir'] ?? '') . '"></label><label class="field"><span>Pekerjaan</span><input name="pekerjaan" value="' . e($record['pekerjaan'] ?? '') . '"></label><button class="button button--primary" type="submit">Simpan perubahan</button></form></section></div></main></div>';
        render_page('Form Data Penduduk', $content, 'app');
        exit;
    }
}

if (preg_match('#^/admin/penduduk/\d+/ubah$#', $path, $editPostMatch) === 1 && $method === 'POST') {
    $user = current_user();
    if (!$user) {
        Session::flash('error', 'Silakan masuk untuk melanjutkan.');
        header('Location: ' . url('login'));
        exit;
    }
    if (($user['role_kode'] ?? '') !== 'super_admin') {
        http_response_code(403);
        render_error('Akses tidak tersedia', 'Fitur ini hanya dapat digunakan oleh administrator.');
        exit;
    }
    $recordId = isset($editPostMatch[1]) ? (int) $editPostMatch[1] : 0;
    $data = [
        'nik' => trim((string) Request::input('nik', '')),
        'kk_id' => (int) Request::input('kk_id', 0),
        'nama' => trim((string) Request::input('nama', '')),
        'jenis_kelamin' => (string) Request::input('jenis_kelamin', ''),
        'tanggal_lahir' => (string) Request::input('tanggal_lahir', ''),
        'tempat_lahir' => trim((string) Request::input('tempat_lahir', '')),
        'pekerjaan' => trim((string) Request::input('pekerjaan', '')),
    ];
    $valid = preg_match('/^\d{16}$/', $data['nik']) === 1
        && $data['kk_id'] > 0
        && $data['nama'] !== ''
        && in_array($data['jenis_kelamin'], ['L', 'P'], true)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['tanggal_lahir']) === 1
        && strtotime($data['tanggal_lahir']) !== false
        && strtotime($data['tanggal_lahir']) < time();
    $family = $data['kk_id'] > 0 ? Database::fetch('SELECT id FROM kartu_keluarga WHERE id = :id AND deleted_at IS NULL', ['id' => $data['kk_id']]) : null;
    if (!$valid || !$family) {
        Session::flash('error', 'Periksa kembali NIK, KK, nama, jenis kelamin, dan tanggal lahir.');
        header('Location: ' . url('admin/penduduk/' . $recordId . '/ubah'));
        exit;
    }
    try {
        Database::transaction(static function () use ($data, $recordId, $user): void {
            $before = Penduduk::find($recordId);
            if (!$before) throw new RuntimeException('Data penduduk tidak ditemukan.');
            Penduduk::update($recordId, $data);
            Database::query('INSERT INTO audit_log (user_id, peran, aksi, entitas, entitas_id, deskripsi, data_sebelum, data_sesudah, ip, user_agent) VALUES (:user, :role, :action, :entity, :entity_id, :description, :before, :after, :ip, :agent)', [
                'user' => $user['id'], 'role' => 'super_admin', 'action' => 'penduduk.update', 'entity' => 'penduduk', 'entity_id' => $recordId,
                'description' => 'Data kependudukan disimpan.', 'before' => $before ? json_encode($before, JSON_THROW_ON_ERROR) : null,
                'after' => json_encode($data, JSON_THROW_ON_ERROR), 'ip' => Request::ip(), 'agent' => Request::userAgent(),
            ]);
        });
        Session::flash('success', 'Data penduduk berhasil disimpan.');
        header('Location: ' . url('admin/penduduk'));
        exit;
    } catch (Throwable) {
        Session::flash('error', 'Data tidak tersimpan. Pastikan NIK belum digunakan dan data KK valid.');
        header('Location: ' . url('admin/penduduk/' . $recordId . '/ubah'));
        exit;
    }
}

if (preg_match('#^/admin/penduduk/(\d+)/hapus$#', $path, $deleteMatch) === 1 && $method === 'POST') {
    $user = current_user();
    if (!$user) {
        Session::flash('error', 'Silakan masuk untuk melanjutkan.');
        header('Location: ' . url('login'));
        exit;
    }
    if (($user['role_kode'] ?? '') !== 'super_admin') {
        http_response_code(403);
        render_error('Akses tidak tersedia', 'Fitur ini hanya dapat digunakan oleh administrator.');
        exit;
    }
    $recordId = (int) $deleteMatch[1];
    $linkedUser = Database::fetch('SELECT id FROM users WHERE penduduk_id = :id AND deleted_at IS NULL LIMIT 1', ['id' => $recordId]);
    if ($linkedUser) {
        Session::flash('error', 'Penduduk yang sudah memiliki akun tidak dapat dihapus. Ubah status hidupnya.');
    } else {
        Penduduk::softDelete($recordId);
        Database::query('INSERT INTO audit_log (user_id, peran, aksi, entitas, entitas_id, deskripsi, ip, user_agent) VALUES (:user, :role, :action, :entity, :entity_id, :description, :ip, :agent)', ['user' => $user['id'], 'role' => 'super_admin', 'action' => 'penduduk.delete', 'entity' => 'penduduk', 'entity_id' => $recordId, 'description' => 'Data penduduk diarsipkan.', 'ip' => Request::ip(), 'agent' => Request::userAgent()]);
        Session::flash('success', 'Data penduduk berhasil diarsipkan.');
    }
    header('Location: ' . url('admin/penduduk'));
    exit;
}

if ($path === '/verifikasi-otp' && $method === 'POST') {
    $userId = (int) Session::get('pending_user_id', 0);
    if ($userId < 1) {
        header('Location: ' . url('daftar'));
        exit;
    }
    if (AuthService::verifyOtp($userId, (string) Request::input('kode', ''))) {
        Session::remove('pending_user_id');
        Session::flash('success', 'Verifikasi berhasil. Silakan masuk menggunakan akun Anda.');
        header('Location: ' . url('login'));
        exit;
    }
    Session::flash('error', 'Kode salah, kedaluwarsa, atau jumlah percobaan telah habis.');
    header('Location: ' . url('verifikasi-otp'));
    exit;
}

if (in_array($path, ['/dashboard', '/operator', '/pengelola', '/kades', '/admin', '/warga'], true)) {
    $user = current_user();
    if (!$user) {
        Session::flash('error', 'Silakan masuk untuk melanjutkan.');
        header('Location: ' . url('login'));
        exit;
    }
    $role = (string) ($user['role_kode'] ?? 'warga');
    $module = match (true) {
        str_starts_with($path, '/operator') => 'operator',
        str_starts_with($path, '/pengelola') => 'pengelola',
        str_starts_with($path, '/kades') => 'kades',
        str_starts_with($path, '/admin') => 'admin',
        default => 'warga',
    };
    $roleModules = ['warga' => ['warga'], 'operator_surat' => ['operator'], 'pengelola_bansos' => ['pengelola'], 'kepala_desa' => ['kades'], 'super_admin' => ['admin']];
    if (!in_array($module, $roleModules[$role] ?? [], true)) {
        http_response_code(403);
        render_error('Akses tidak tersedia', 'Akun Anda tidak memiliki akses ke ruang kerja ini.');
        exit;
    }
    $moduleInfo = [
        'warga' => ['Ruang warga', 'Layanan Anda, dalam satu tempat.', ['Ringkasan', 'Layanan surat', 'Program bansos', 'Pengajuan saya', 'Notifikasi']],
        'operator' => ['Operator surat', 'Antrean layanan dan dokumen warga.', ['Ringkasan', 'Pengajuan masuk', 'Verifikasi berkas', 'Draft surat', 'Jenis surat', 'Template', 'Laporan', 'Agenda']],
        'pengelola' => ['Pengelola bansos', 'Kelola verifikasi hingga penyaluran.', ['Ringkasan', 'Pendaftar', 'Verifikasi berkas', 'Survey lapangan', 'Penilaian', 'Program bansos', 'Ranking', 'Sanggah', 'Penyaluran']],
        'kades' => ['Kepala desa', 'Persetujuan dan ringkasan pelayanan.', ['Ringkasan eksekutif', 'Approval surat', 'Approval bansos', 'Riwayat tanda tangan', 'Analitik', 'LPJ']],
        'admin' => ['Super Admin', 'Kendali data dan konfigurasi sistem.', ['Ringkasan sistem', 'Data penduduk', 'Impor data', 'Data keluarga', 'Pengguna', 'Hak akses', 'Struktur wilayah', 'Audit log', 'Pengaturan', 'Backup']],
    ];
    [$moduleTitle, $moduleDescription, $moduleMenus] = $moduleInfo[$module];
    $selected = trim(substr($path, strlen($module === 'warga' ? '' : '/' . $module)), '/');
    if ($path === '/dashboard' || $selected === '') {
        $selected = 'Ringkasan';
    }
    $greeting = flash('success');
    $menuHtml = '';
    foreach ($moduleMenus as $index => $menu) {
        $active = ($selected === 'Ringkasan' && $index === 0) || strtolower(str_replace('-', ' ', $selected)) === strtolower($menu);
        $icons = ['▦', '▤', '◎', '◷', '◇', '⚙', '⌂', '≡', '▧', '↗'];
        $menuHtml .= '<a class="workspace-nav__item' . ($active ? ' is-active' : '') . '" href="#" data-menu="' . e($menu) . '"><span class="nav-glyph">' . $icons[$index % count($icons)] . '</span><span>' . e($menu) . '</span>' . ($index === 1 && in_array($module, ['operator', 'pengelola', 'kades'], true) ? '<span class="nav-count">' . ($module === 'operator' ? '8' : '5') . '</span>' : '') . '</a>';
    }
    $mainContent = '<div class="workspace-topline"><div><span class="eyebrow">DESA SUKAMAJU <span class="crumb-separator">/</span> ' . e(strtoupper($moduleTitle)) . '</span><h1>' . e($moduleTitle) . '</h1><p>' . e($moduleDescription) . '</p></div><div class="topline-actions"><button class="icon-button notification-button" type="button" aria-label="Notifikasi">♧<i></i></button><span class="user-avatar">' . e(strtoupper(substr((string) ($user['nama'] ?? 'W'), 0, 1))) . '</span><span class="user-name">' . e((string) ($user['nama'] ?? 'Warga')) . '<small>' . e(str_replace('_', ' ', $role)) . '</small></span></div></div>';
    if ($greeting) {
        $mainContent .= '<div class="alert alert--success" role="status">' . e($greeting) . '</div>';
    }
    $mainContent .= '<div class="welcome-line"><div><h2>Selamat pagi, ' . e(explode(' ', (string) ($user['nama'] ?? 'Warga'))[0]) . '.</h2><p>Berikut ringkasan layanan Anda hari ini.</p></div><span class="date-pill">◷ &nbsp; Jumat, 23 Oktober 2026</span></div><div class="metric-grid"><article class="metric-card metric-card--navy"><div class="metric-card__head"><span>Pengajuan diproses</span><span class="metric-icon">◷</span></div><strong>' . ($module === 'warga' ? '02' : '18') . '</strong><small><span class="metric-trend">↗ 12%</span> dari bulan lalu</small><div class="metric-line"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div></article><article class="metric-card"><div class="metric-card__head"><span>Menunggu tindakan</span><span class="metric-icon metric-icon--amber">!</span></div><strong>' . ($module === 'warga' ? '01' : '08') . '</strong><small>Perlu ditinjau hari ini</small><div class="metric-footnote">Periksa agar proses tetap lancar</div></article><article class="metric-card"><div class="metric-card__head"><span>Selesai bulan ini</span><span class="metric-icon metric-icon--green">✓</span></div><strong>' . ($module === 'warga' ? '04' : '126') . '</strong><small><span class="metric-trend">↗ 8%</span> dibanding bulan lalu</small><div class="metric-footnote">Pelayanan terus bergerak</div></article><article class="metric-card metric-card--accent"><div class="metric-card__head"><span>Program aktif</span><span class="metric-icon">⌂</span></div><strong>03</strong><small>Program bansos dibuka</small><a href="#" class="metric-link" data-menu="Program bansos">Lihat program <span>→</span></a></article></div><div class="dashboard-grid"><section class="data-panel"><div class="panel-heading"><div><span class="eyebrow">AKTIVITAS TERBARU</span><h3>Pengajuan terkini</h3></div><a href="#" data-menu="Pengajuan saya" class="text-link">Lihat semua <span>→</span></a></div><div class="table-scroll"><table class="data-table"><thead><tr><th>No. tiket</th><th>Layanan</th><th>Tanggal</th><th>Status</th><th></th></tr></thead><tbody><tr><td><b>SRT-202610-00042</b></td><td>Surat Keterangan Domisili</td><td>22 Okt 2026</td><td><span class="status status--warning">Menunggu verifikasi</span></td><td><a href="#" aria-label="Lihat pengajuan">↗</a></td></tr><tr><td><b>BNS-202610-00018</b></td><td>Bantuan Sembako</td><td>18 Okt 2026</td><td><span class="status status--info">Survey dijadwalkan</span></td><td><a href="#" aria-label="Lihat pengajuan">↗</a></td></tr><tr><td><b>SRT-202609-00031</b></td><td>Surat Keterangan Usaha</td><td>04 Okt 2026</td><td><span class="status status--success">Selesai</span></td><td><a href="#" aria-label="Lihat pengajuan">↗</a></td></tr></tbody></table></div><div class="panel-foot"><span>Menampilkan 3 aktivitas terbaru</span><a href="#" data-menu="Pengajuan saya">Buka riwayat →</a></div></section><aside class="side-stack"><section class="announcement"><span class="announcement__icon">⌂</span><span class="eyebrow">INFO PROGRAM</span><h3>Bantuan Sembako<br>Periode 2026</h3><p>Pendaftaran dibuka hingga 30 Oktober 2026. Pastikan data keluarga Anda sudah sesuai.</p><a href="#" data-menu="Program bansos">Lihat persyaratan <span>→</span></a><div class="announcement__number">01</div></section><section class="help-panel"><div class="help-icon">?</div><div><b>Butuh bantuan?</b><p>Tim layanan kami siap membantu.</p><a href="' . e(url('bantuan')) . '">Buka pusat bantuan →</a></div></section></aside></div>';
    $content = '<div class="workspace"><aside class="workspace-sidebar"><a class="brand brand--sidebar" href="' . e(url()) . '"><span class="brand__seal">S</span><span><b>SUKAMAJU</b><small>PORTAL DIGITAL</small></span></a><div class="sidebar-caption">MENU UTAMA</div><nav class="workspace-nav">' . $menuHtml . '</nav><div class="sidebar-bottom"><div class="support-card"><span>?</span><b>Perlu bantuan?</b><small>Hubungi layanan warga</small><a href="' . e(url('bantuan')) . '">Pusat bantuan →</a></div><form method="post" action="' . e(url('logout')) . '">' . csrf_field() . '<button class="logout-button" type="submit"><span>↪</span> Keluar dari akun</button></form><div class="sidebar-version">Portal Desa Sukamaju <span>v1.0</span></div></div></aside><main class="workspace-main"><header class="mobile-topbar"><button type="button" class="menu-toggle" aria-expanded="false" aria-label="Buka menu">☰</button><span class="brand__seal">S</span><b>SUKAMAJU</b></header><div class="workspace-content">' . $mainContent . '</div></main></div><div class="toast-region" aria-live="polite"></div>';
    render_page('Ruang Kerja', $content, 'app');
    exit;
}

http_response_code(404);
render_error('Halaman tidak ditemukan', 'Alamat yang Anda buka tidak tersedia. Periksa kembali tautan atau kembali ke beranda.');