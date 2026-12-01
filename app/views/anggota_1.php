<?php
// Anggota 1 mengerjakan interface A1.1 sampai A1.10.
// Renderer ini memilih tampilan publik, autentikasi, dashboard, profil, keamanan, dan bantuan.
declare(strict_types=1);

return static function (array $interface, array $catalog, ?array $user): string {
    $body = match ((string) $interface['id']) {
        'A1.1' => '<section class="data-panel interface-panel"><span class="eyebrow">PORTAL DESA SUKAMAJU</span><h2>Layanan publik dalam satu portal</h2><p>Temukan layanan administrasi, informasi desa, dan bantuan sosial.</p><div class="interface-links"><a class="interface-link" href="' . e(url('login')) . '"><span class="interface-link__id">Masuk</span><span><b>Masuk ke akun</b><small>Lanjutkan ke layanan sesuai peran Anda.</small></span><span aria-hidden="true">→</span></a><a class="interface-link" href="' . e(url('daftar')) . '"><span class="interface-link__id">Daftar</span><span><b>Buat akun warga</b><small>Registrasi menggunakan data kependudukan.</small></span><span aria-hidden="true">→</span></a></div></section>',
        'A1.2' => interface_view_form($interface, [['identifier', 'NIK atau email', 'text'], ['password', 'Kata sandi', 'password']], 'Autentikasi berjalan melalui layanan akun portal.'),
        'A1.3' => interface_view_form($interface, [['nik', 'NIK', 'text'], ['no_kk', 'Nomor Kartu Keluarga', 'text'], ['email', 'Alamat email', 'email'], ['password', 'Kata sandi', 'password']], 'Data registrasi harus cocok dengan master kependudukan.'),
        'A1.4' => interface_view_form($interface, [['email', 'Alamat email terdaftar', 'email']], 'Tautan pemulihan hanya dikirim ke alamat yang terdaftar.'),
        'A1.5' => interface_view_form($interface, [['kode', 'Kode OTP 6 digit', 'text']], 'Kode OTP berlaku terbatas dan hanya dapat digunakan satu kali.'),
        'A1.6' => interface_view_dashboard($interface, $catalog, [['Pengajuan aktif', '0', 'Surat dan bantuan sosial'], ['Menunggu tindakan', '0', 'Pembaruan layanan'], ['Selesai', '0', 'Periode berjalan'], ['Notifikasi', '0', 'Pesan untuk akun']]),
        'A1.7' => interface_view_form($interface, [['nama', 'Nama lengkap', 'text'], ['telepon', 'Nomor telepon', 'tel'], ['email', 'Alamat email', 'email'], ['alamat', 'Alamat domisili', 'textarea']], 'Informasi profil ditampilkan mengikuti data akun dan kependudukan.'),
        'A1.8' => interface_view_form($interface, [['password_lama', 'Kata sandi saat ini', 'password'], ['password_baru', 'Kata sandi baru', 'password'], ['password_konfirmasi', 'Ulangi kata sandi baru', 'password']], 'Perubahan kata sandi mengakhiri sesi lain setelah tersimpan.'),
        'A1.9' => interface_view_detail($interface, 'Panduan dan FAQ layanan warga'),
        'A1.10' => '<section class="data-panel interface-panel"><span class="eyebrow">INFORMASI PORTAL</span><h2>Syarat penggunaan dan privasi</h2><p>Informasi penggunaan layanan dan pemrosesan data warga ditampilkan di halaman ini.</p></section>',
        default => throw new RuntimeException('Interface bukan milik Anggota 1.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};