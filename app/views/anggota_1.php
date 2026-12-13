<?php
// Renderer interface Anggota 1 (A1.1 - A1.10): beranda publik, autentikasi, profil, keamanan, bantuan, dan syarat ketentuan.
declare(strict_types=1);

use App\Core\Database;

return static function (array $interface, array $catalog, ?array $user): string {
    $id = (string) ($interface['id'] ?? '');
    $userId = (int) ($user['id'] ?? 0);

    // A1.6: Dashboard Warga
    if ($id === 'A1.6') {
        $aktif = 0;
        $tindakan = 0;
        $selesai = 0;
        $notif = 0;
        try {
            $aktif = (int) (Database::fetch(
                "SELECT COUNT(*) AS c FROM pengajuan_surat WHERE pemohon_user_id = :u AND status NOT IN ('selesai','ditolak','dibatalkan')",
                ['u' => $userId]
            )['c'] ?? 0);
            $tindakan = (int) (Database::fetch(
                "SELECT COUNT(*) AS c FROM pengajuan_surat WHERE pemohon_user_id = :u AND status IN ('perlu_revisi','dikembalikan')",
                ['u' => $userId]
            )['c'] ?? 0);
            $selesai = (int) (Database::fetch(
                "SELECT COUNT(*) AS c FROM pengajuan_surat WHERE pemohon_user_id = :u AND status = 'selesai'",
                ['u' => $userId]
            )['c'] ?? 0);
            $notif = (int) (Database::fetch(
                'SELECT COUNT(*) AS c FROM notifikasi WHERE user_id = :u AND dibaca_at IS NULL',
                ['u' => $userId]
            )['c'] ?? 0);
        } catch (Throwable) {
        }

        $body = interface_view_dashboard($interface, $catalog, [
            ['Pengajuan aktif', (string) $aktif, 'Surat dan bantuan sosial'],
            ['Menunggu tindakan', (string) $tindakan, 'Pembaruan layanan'],
            ['Selesai', (string) $selesai, 'Periode berjalan'],
            ['Notifikasi', (string) $notif, 'Pesan untuk akun'],
        ]);
        return interface_view_page($interface, $catalog, $user, $body);
    }

    // A1.7: Profil Akun
    if ($id === 'A1.7') {
        $nik = (string) ($user['nik'] ?? '');
        $nama = (string) ($user['nama'] ?? '');
        $email = (string) ($user['email'] ?? '');
        $telepon = (string) ($user['telepon'] ?? '');
        $alamat = (string) ($user['alamat'] ?? '');

        try {
            $row = Database::fetch(
                'SELECT u.nik, u.nama, u.email, u.telepon FROM users u WHERE u.id = :id AND u.deleted_at IS NULL LIMIT 1',
                ['id' => $userId]
            );
            if ($row) {
                $nik = (string) ($row['nik'] ?? $nik);
                $nama = (string) ($row['nama'] ?? $nama);
                $email = (string) ($row['email'] ?? $email);
                $telepon = (string) ($row['telepon'] ?? $telepon);
            }
            $savedTel = Database::fetch('SELECT nilai FROM pengaturan_sistem WHERE kunci = :k LIMIT 1', ['k' => 'profil.user.' . $userId . '.telepon']);
            if ($savedTel && (string) $savedTel['nilai'] !== '') {
                $telepon = (string) $savedTel['nilai'];
            }
            $savedAlamat = Database::fetch('SELECT nilai FROM pengaturan_sistem WHERE kunci = :k LIMIT 1', ['k' => 'profil.user.' . $userId . '.alamat']);
            if ($savedAlamat) {
                $alamat = (string) $savedAlamat['nilai'];
            }
        } catch (Throwable) {
        }

        $fields = [
            ['nik_display', 'NIK (16 digit)', 'text', [], false, $nik, 'Nomor Induk Kependudukan'],
            ['nama', 'Nama lengkap', 'text', [], true, $nama, 'Masukkan nama lengkap'],
            ['email', 'Alamat email', 'email', [], true, $email, 'nama@email.com'],
            ['telepon', 'Nomor telepon', 'tel', [], false, $telepon, '08xxxxxxxxxx'],
            ['alamat', 'Alamat domisili', 'textarea', [], false, $alamat, 'Masukkan alamat lengkap tempat tinggal'],
        ];

        $body = interface_view_form(
            $interface,
            $fields,
            'Pastikan alamat email dan nomor telepon aktif untuk menerima pemberitahuan layanan.',
            'Simpan perubahan profil'
        );
        return interface_view_page($interface, $catalog, $user, $body);
    }

    // A1.8: Keamanan Akun (Ubah Kata Sandi)
    if ($id === 'A1.8') {
        $currentPlainPassword = '';
        try {
            $savedPass = Database::fetch(
                'SELECT nilai FROM pengaturan_sistem WHERE kunci = :k LIMIT 1',
                ['k' => 'profil.user.' . $userId . '.plain_password']
            );
            if ($savedPass && (string) $savedPass['nilai'] !== '') {
                $currentPlainPassword = (string) $savedPass['nilai'];
            }
        } catch (Throwable) {
        }

        $fields = [
            ['password_lama', 'Kata sandi saat ini', 'password', [], true, $currentPlainPassword, 'Masukkan kata sandi saat ini'],
            ['password_baru', 'Kata sandi baru', 'password', [], true, '', 'Minimal 10 karakter (huruf besar, huruf kecil, dan angka)'],
            ['password_konfirmasi', 'Ulangi kata sandi baru', 'password', [], true, '', 'Ketik ulang kata sandi baru'],
        ];

        $body = interface_view_form(
            $interface,
            $fields,
            'Perubahan kata sandi mengakhiri sesi lain setelah tersimpan.',
            'Simpan kata sandi baru'
        );
        return interface_view_page($interface, $catalog, $user, $body);
    }

    // Fallback untuk halaman informasi/detail lainnya di modul A1
    $body = interface_view_detail($interface, 'Informasi layanan tersedia pada halaman ini.');
    return interface_view_page($interface, $catalog, $user, $body);
};