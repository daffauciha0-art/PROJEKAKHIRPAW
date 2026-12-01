<?php
// Anggota 6 mengerjakan interface A6.1 sampai A6.10.
// Renderer ini menyusun dashboard admin, penduduk, KK, akun staf, wilayah, pengaturan, audit, dan backup.
declare(strict_types=1);

return static function (array $interface, array $catalog, ?array $user): string {
    $id = (string) $interface['id'];
    $query = trim((string) \App\Core\Request::query('q', ''));
    $body = match ($id) {
        'A6.1' => interface_view_dashboard($interface, $catalog, [['Akun aktif', '0', 'Status pengguna'], ['Data penduduk', '0', 'Master kependudukan'], ['Aktivitas audit', '0', 'Catatan sistem'], ['Status backup', 'Belum ada', 'Cadangan database']]),
        'A6.2' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada data penduduk.'),
        'A6.3' => interface_view_form($interface, [['file_csv', 'Berkas CSV penduduk', 'file'], ['mode', 'Mode impor', 'select', ['Validasi dan pratinjau', 'Impor data tervalidasi']]], 'Periksa pratinjau dan duplikasi sebelum data diimpor.'),
        'A6.4' => interface_view_detail($interface, 'Pilih kartu keluarga untuk melihat kepala keluarga, wilayah, dan anggota.'),
        'A6.5' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada akun pengguna.'),
        'A6.6' => interface_view_table($interface, interface_rows($id, $query), $query, 'Matriks permission belum dikonfigurasi.'),
        'A6.7' => interface_view_table($interface, interface_rows($id, $query), $query, 'Data wilayah belum tersedia.'),
        'A6.8' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada aktivitas audit.'),
        'A6.9' => interface_view_form($interface, [['nama_desa', 'Nama desa', 'text'], ['alamat_desa', 'Alamat kantor desa', 'textarea'], ['registrasi_buka', 'Status pendaftaran', 'select', ['Dibuka', 'Ditutup']], ['maintenance', 'Mode pemeliharaan', 'select', ['Aktif', 'Nonaktif']]], 'Pengaturan yang diubah harus dicatat ke audit log.'),
        'A6.10' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada catatan backup database.'),
        default => throw new RuntimeException('Interface bukan milik Anggota 6.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};