<?php
// Anggota 1 mengerjakan interface A1.1 sampai A1.10.
// Renderer ini memilih tampilan publik, autentikasi, dashboard, profil, keamanan, dan bantuan.
declare(strict_types=1);

return static function (array $interface, array $catalog, ?array $user): string {
    $id = (string) $interface['id'];
    $body = match ($id) {
        'A1.1' => '<section class="data-panel interface-panel"><span class="eyebrow">PORTAL DESA SUKAMAJU</span><h2>Layanan publik dalam satu portal</h2><p>Temukan layanan administrasi, informasi desa, dan bantuan sosial.</p><div class="interface-links"><a class="interface-link" href="' . e(url('login')) . '"><span class="interface-link__id">Masuk</span><span><b>Masuk ke akun</b><small>Lanjutkan ke layanan sesuai peran Anda.</small></span><span aria-hidden="true">→</span></a><a class="interface-link" href="' . e(url('daftar')) . '"><span class="interface-link__id">Daftar</span><span><b>Buat akun warga</b><small>Registrasi menggunakan data kependudukan.</small></span><span aria-hidden="true">→</span></a></div></section>',
        'A1.2' => interface_view_form($interface, [['identifier', 'NIK atau email', 'text'], ['password', 'Kata sandi', 'password']], 'Autentikasi berjalan melalui layanan akun portal.'),
        'A1.3' => interface_view_form($interface, [['nik', 'NIK', 'text'], ['no_kk', 'Nomor Kartu Keluarga', 'text'], ['email', 'Alamat email', 'email'], ['password', 'Kata sandi', 'password']], 'Data registrasi harus cocok dengan master kependudukan.'),
        'A1.5' => interface_view_form($interface, [['kode', 'Kode OTP 6 digit', 'text']], 'Kode OTP berlaku terbatas dan hanya dapat digunakan satu kali.'),
        'A1.6' => interface_view_dashboard($interface, $catalog, [['Pengajuan aktif', '0', 'Surat dan bantuan sosial'], ['Menunggu tindakan', '0', 'Pembaruan layanan'], ['Selesai', '0', 'Periode berjalan'], ['Notifikasi', '0', 'Pesan untuk akun']]),
        'A1.7' => warga_profile_view($interface, $user),
        'A1.8' => warga_security_view($interface, $user),
        'A1.9' => interface_view_detail($interface, 'Panduan dan FAQ layanan warga'),
        'A1.10' => '<section class="data-panel interface-panel"><span class="eyebrow">INFORMASI PORTAL</span><h2>Syarat penggunaan dan privasi</h2><p>Informasi penggunaan layanan dan pemrosesan data warga ditampilkan di halaman ini.</p></section>',
        default => throw new RuntimeException('Interface bukan milik Anggota 1.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};

/**
 * Mengambil rincian lengkap akun warga yang sedang login beserta data kependudukan bila tersedia.
 */
function warga_load_account_details(?array $user): array
{
    if (!$user || empty($user['id'])) {
        return [];
    }

    $userId = (int) $user['id'];
    $details = $user;

    try {
        $dbUser = \App\Core\Database::fetch(
            'SELECT u.id, u.nama, u.email, u.telepon, u.nik, u.status, u.created_at,
                    p.no_kk, p.alamat, p.tempat_lahir, p.tanggal_lahir, p.jenis_kelamin, p.agama, p.pekerjaan
             FROM users u
             LEFT JOIN penduduk p ON p.nik = u.nik AND p.deleted_at IS NULL
             WHERE u.id = :id
             LIMIT 1',
            ['id' => $userId]
        );
        if (is_array($dbUser)) {
            $details = array_merge($details, array_filter($dbUser, static fn ($v): bool => $v !== null));
        }
    } catch (\Throwable) {
        // Jika kolom/relasi tertentu belum tersedia, tetap pakai data dari $user session.
    }

    return $details;
}

/**
 * Menampilkan rincian otomatis profil akun warga yang sedang login (A1.7).
 */
function warga_profile_view(array $interface, ?array $user): string
{
    if (!$user || empty($user['id'])) {
        return '<section class="data-panel interface-panel"><div class="empty-state"><b>Anda belum masuk ke akun warga.</b><p>Silakan masuk terlebih dahulu untuk melihat rincian profil akun Anda.</p><a class="button button--primary" href="' . e(url('login')) . '">Masuk ke akun</a></div></section>';
    }

    $profile = warga_load_account_details($user);
    $error = flash('error');
    $success = flash('success');

    $nama = (string) ($profile['nama'] ?? '');
    $nik = (string) ($profile['nik'] ?? '');
    $noKk = (string) ($profile['no_kk'] ?? '');
    $email = (string) ($profile['email'] ?? '');
    $telepon = (string) ($profile['telepon'] ?? '');
    $alamat = (string) ($profile['alamat'] ?? '');
    $status = (string) ($profile['status'] ?? 'aktif');

    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">PROFIL AKUN WARGA</span><h3>' . e($nama !== '' ? $nama : 'Akun Warga') . '</h3></div><span class="record-count">' . e(ucfirst(str_replace('_', ' ', $status))) . '</span></div>';
    if ($error) {
        $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>';
    }
    if ($success) {
        $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    }

    $body .= '<div class="table-scroll"><table class="data-table"><tbody>';
    $rows = [
        'Nama lengkap' => $nama !== '' ? $nama : '—',
        'NIK' => $nik !== '' ? $nik : '—',
        'Nomor Kartu Keluarga' => $noKk !== '' ? $noKk : '—',
        'Alamat email' => $email !== '' ? $email : '—',
        'Nomor telepon' => $telepon !== '' ? $telepon : '—',
        'Alamat domisili' => $alamat !== '' ? $alamat : '—',
        'Status akun' => ucfirst(str_replace('_', ' ', $status)),
    ];
    foreach ($rows as $label => $val) {
        $body .= '<tr><th>' . e($label) . '</th><td>' . e($val) . '</td></tr>';
    }
    $body .= '</tbody></table></div>';

    $action = ltrim((string) ($interface['path'] ?? 'warga/profil'), '/');
    $body .= '<form class="interface-form" method="post" action="' . e(url($action)) . '">'
        . csrf_field()
        . '<input type="hidden" name="aksi" value="update_profil">'
        . '<label class="field"><span>Nama lengkap</span><input type="text" name="nama" value="' . e($nama) . '" maxlength="150" required></label>'
        . '<label class="field"><span>Nomor telepon</span><input type="tel" name="telepon" value="' . e($telepon) . '" maxlength="30"></label>'
        . '<label class="field"><span>Alamat email</span><input type="email" name="email" value="' . e($email) . '" maxlength="150" required></label>'
        . '<label class="field"><span>Alamat domisili</span><textarea name="alamat" rows="3">' . e($alamat) . '</textarea></label>'
        . '<p class="form-note">Informasi profil ditampilkan otomatis mengikuti data akun yang sedang login dan data kependudukan.</p>'
        . '<div class="panel-actions"><button class="button button--primary" type="submit">Simpan perubahan profil</button> <a class="button button--secondary" href="' . e(url('warga/keamanan')) . '">Keamanan Akun</a></div>'
        . '</form></section>';

    return $body;
}

/**
 * Keamanan Akun warga (ubah kata sandi & sesi perangkat).
 */
function warga_security_view(array $interface, ?array $user): string
{
    if (!$user || empty($user['id'])) {
        return '<section class="data-panel interface-panel"><div class="empty-state"><b>Anda belum masuk ke akun warga.</b><p>Silakan masuk terlebih dahulu untuk mengelola keamanan akun Anda.</p><a class="button button--primary" href="' . e(url('login')) . '">Masuk ke akun</a></div></section>';
    }

    $error = flash('error');
    $success = flash('success');
    $action = ltrim((string) ($interface['path'] ?? 'warga/keamanan'), '/');

    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">KEAMANAN AKUN</span><h3>Kata Sandi &amp; Sesi Perangkat</h3></div></div>';
    if ($error) {
        $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>';
    }
    if ($success) {
        $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    }

    $body .= '<form class="interface-form" method="post" action="' . e(url($action)) . '">'
        . csrf_field()
        . '<input type="hidden" name="aksi" value="ubah_password">'
        . '<label class="field"><span>Kata sandi saat ini</span><input type="password" name="password_lama" autocomplete="current-password" required></label>'
        . '<label class="field"><span>Kata sandi baru</span><input type="password" name="password_baru" autocomplete="new-password" minlength="8" required></label>'
        . '<label class="field"><span>Ulangi kata sandi baru</span><input type="password" name="password_konfirmasi" autocomplete="new-password" minlength="8" required></label>'
        . '<p class="form-note">Perubahan kata sandi mengakhiri sesi lain setelah tersimpan.</p>'
        . '<button class="button button--primary" type="submit">Perbarui kata sandi</button>'
        . '</form></section>';

    return $body;
}