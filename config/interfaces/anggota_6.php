<?php
// Anggota 6 — katalog interface A6.1 sampai A6.10: administrasi penduduk, pengguna, sistem, dan audit.
declare(strict_types=1);

return [
    'A6.1' => ['module' => 'admin', 'role' => 'super_admin', 'path' => '/admin', 'title' => 'Dashboard Super Admin', 'description' => 'Kesehatan sistem, akun, dan aktivitas terbaru.', 'kind' => 'dashboard'],
    'A6.2' => ['module' => 'admin', 'role' => 'super_admin', 'path' => '/admin/penduduk', 'title' => 'Master Data Kependudukan', 'description' => 'Cari, filter, dan kelola data penduduk.', 'kind' => 'list'],
    'A6.3' => ['module' => 'admin', 'role' => 'super_admin', 'path' => '/admin/penduduk/impor', 'title' => 'Impor Data Warga', 'description' => 'Pratinjau dan validasi CSV sebelum impor.', 'kind' => 'import'],
    'A6.4' => ['module' => 'admin', 'role' => 'super_admin', 'path' => '/admin/kk', 'title' => 'Detail Kartu Keluarga', 'description' => 'Data keluarga, wilayah, dan anggota KK.', 'kind' => 'detail'],
    'A6.5' => ['module' => 'admin', 'role' => 'super_admin', 'path' => '/admin/user', 'title' => 'Manajemen Pengguna', 'description' => 'Kelola akun, role, dan status pengguna.', 'kind' => 'list'],
    'A6.6' => ['module' => 'admin', 'role' => 'super_admin', 'path' => '/admin/role', 'title' => 'Hak Akses per Role', 'description' => 'Matriks role dan permission aplikasi.', 'kind' => 'permissions'],
    'A6.7' => ['module' => 'admin', 'role' => 'super_admin', 'path' => '/admin/wilayah', 'title' => 'Struktur Wilayah', 'description' => 'Hierarki dusun, RW, dan RT.', 'kind' => 'list'],
    'A6.8' => ['module' => 'admin', 'role' => 'super_admin', 'path' => '/admin/audit', 'title' => 'Audit Log', 'description' => 'Jejak aktivitas sistem yang append-only.', 'kind' => 'list'],
    'A6.9' => ['module' => 'admin', 'role' => 'super_admin', 'path' => '/admin/pengaturan', 'title' => 'Pengaturan Aplikasi', 'description' => 'Identitas desa, registrasi, dan keamanan.', 'kind' => 'form'],
    'A6.10' => ['module' => 'admin', 'role' => 'super_admin', 'path' => '/admin/backup', 'title' => 'Backup & Maintenance', 'description' => 'Status salinan database dan mode pemeliharaan.', 'kind' => 'backup'],
];