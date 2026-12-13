<?php
// Anggota 6 mengerjakan interface A6.1 sampai A6.10.
// Renderer ini menyusun dashboard admin, penduduk, KK, akun staf, wilayah, pengaturan, audit, dan backup.
declare(strict_types=1);

return static function (array $interface, array $catalog, ?array $user): string {
    $id = (string) $interface['id'];
    $query = trim((string) \App\Core\Request::query('q', ''));
    $body = match ($id) {
        'A6.1' => interface_view_dashboard($interface, $catalog, admin_dashboard_metrics()),
        'A6.2' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada data penduduk.'),
        'A6.3' => admin_import_view($interface),
        'A6.4' => admin_family_view($interface, $query),
        'A6.5' => admin_users_view($interface, $query),
        'A6.6' => admin_permissions_view($interface, $query),
        'A6.7' => interface_view_table($interface, interface_rows($id, $query), $query, 'Data wilayah belum tersedia.'),
        'A6.8' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada aktivitas audit.'),
        'A6.9' => admin_settings_view($interface),
        'A6.10' => admin_backup_view($interface, $query),
        default => throw new RuntimeException('Interface bukan milik Anggota 6.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};

function admin_dashboard_metrics(): array
{
    try {
        $counts = \App\Core\Database::fetch(
            "SELECT (SELECT COUNT(*) FROM users WHERE status = 'aktif' AND deleted_at IS NULL) AS akun, (SELECT COUNT(*) FROM penduduk WHERE deleted_at IS NULL) AS penduduk, (SELECT COUNT(*) FROM pengajuan_surat WHERE status IN ('diajukan','verifikasi','menunggu_ttd')) AS surat_proses, (SELECT COUNT(*) FROM pendaftaran_bansos WHERE status IN ('diajukan','verifikasi_berkas','layak_ditetapkan')) AS bansos_proses, (SELECT status FROM backup_log ORDER BY created_at DESC, id DESC LIMIT 1) AS backup_status"
        ) ?? [];
        return [
            ['Akun aktif', (string) (int) ($counts['akun'] ?? 0), 'Seluruh role pengguna'],
            ['Data penduduk', (string) (int) ($counts['penduduk'] ?? 0), 'Master kependudukan'],
            ['Layanan proses', (string) ((int) ($counts['surat_proses'] ?? 0) + (int) ($counts['bansos_proses'] ?? 0)), 'Surat dan bansos menunggu tindakan'],
            ['Status backup', $counts['backup_status'] ? ucfirst((string) $counts['backup_status']) : 'Belum ada', 'Cadangan database terakhir'],
        ];
    } catch (\Throwable) {
        return [['Akun aktif', '—', 'Data belum dapat dimuat'], ['Data penduduk', '—', 'Data belum dapat dimuat'], ['Aktivitas audit', '—', 'Data belum dapat dimuat'], ['Status backup', '—', 'Data belum dapat dimuat']];
    }
}

function admin_users_view(array $interface, string $query): string
{
    $rows = interface_rows('A6.5', $query);
    $roles = \App\Core\Database::fetchAll('SELECT id,kode,nama FROM roles ORDER BY nama');
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">AKUN SISTEM</span><h3>Manajemen Pengguna</h3></div><span class="record-count">' . count($rows) . ' akun</span></div><form class="table-toolbar" method="get" action="' . e(url('admin/user')) . '"><label class="field"><span class="sr-only">Cari pengguna</span><input name="q" value="' . e($query) . '" placeholder="Cari nama, email, atau role"></label><button class="button button--secondary" type="submit">Cari</button></form>';
    if ($rows === []) return $body . '<div class="empty-state"><b>Belum ada pengguna sesuai filter.</b></div></section>';
    $body .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $body .= '<tr><td>' . e((string) $row['nama']) . '</td><td>' . e((string) $row['email']) . '</td><td><form class="inline-admin-form" method="post" action="' . e(url('admin/user')) . '">' . csrf_field() . '<input type="hidden" name="aksi" value="ubah_role"><input type="hidden" name="user_id" value="' . (int) $row['id'] . '"><select name="role_id">';
        foreach ($roles as $role) $body .= '<option value="' . (int) $role['id'] . '"' . ($role['kode'] === $row['kode_peran'] ? ' selected' : '') . '>' . e((string) $role['nama']) . '</option>';
        $body .= '</select><button class="text-button" type="submit">Simpan role</button></form></td><td><span class="status status--' . ($row['status'] === 'aktif' ? 'success' : 'warning') . '">' . e(ucfirst((string) $row['status'])) . '</span></td><td>' . e((string) $row['dibuat']) . '</td><td><form method="post" action="' . e(url('admin/user')) . '">' . csrf_field() . '<input type="hidden" name="aksi" value="ubah_status"><input type="hidden" name="user_id" value="' . (int) $row['id'] . '"><input type="hidden" name="status" value="' . ($row['status'] === 'aktif' ? 'suspend' : 'aktif') . '"><button class="text-button" type="submit">' . ($row['status'] === 'aktif' ? 'Suspend' : 'Aktifkan') . '</button></form></td></tr>';
    }
    return $body . '</tbody></table></div></section>';
}

function admin_permissions_view(array $interface, string $query): string
{
    $rows = interface_rows('A6.6', $query);
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">MATRIX AKSES</span><h3>Hak Akses per Role</h3></div><span class="record-count">' . count($rows) . ' role</span></div><div class="table-scroll"><table class="data-table"><thead><tr><th>Role</th><th>Nama role</th><th>Jumlah permission</th><th>Status konfigurasi</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $count = (int) $row['jumlah_permission'];
        $body .= '<tr><td>' . e((string) $row['role']) . '</td><td>' . e((string) $row['nama_role']) . '</td><td>' . $count . '</td><td><span class="status status--' . ($count > 0 ? 'success' : 'warning') . '">' . ($count > 0 ? 'Terdaftar' : 'Belum memiliki permission') . '</span></td></tr>';
    }
    return $body . '</tbody></table></div><p class="form-note">Aturan aplikasi tetap dikunci berdasarkan role pada routing. Perubahan user role berlaku setelah akun masuk kembali.</p></section>';
}

function admin_family_view(array $interface, string $query): string
{
    $kkId = filter_var(\App\Core\Request::query('id', 0), FILTER_VALIDATE_INT) ?: 0;
    $search = trim($query);
    $backUrl = url('admin/kk' . ($search !== '' ? '?q=' . urlencode($search) : ''));

    if ($kkId > 0) {
        $family = \App\Core\Database::fetch(
            'SELECT kk.*, w.nama AS wilayah, p.nama AS kepala
             FROM kartu_keluarga kk
             JOIN wilayah w ON w.id = kk.wilayah_id
             LEFT JOIN penduduk p ON p.id = kk.kepala_penduduk_id
             WHERE kk.id = :id AND kk.deleted_at IS NULL',
            ['id' => $kkId]
        );
        if ($family) {
            $members = \App\Core\Database::fetchAll(
                'SELECT nik, nama, jenis_kelamin, tanggal_lahir, hubungan_keluarga, status_hidup
                 FROM penduduk
                 WHERE kk_id = :kk AND deleted_at IS NULL
                 ORDER BY hubungan_keluarga, nama',
                ['kk' => $kkId]
            );
            $detail = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">RINCIAN KK</span><h3>' . e((string) $family['no_kk']) . '</h3></div></div><p><b>Kepala keluarga:</b> ' . e((string) ($family['kepala'] ?? '-')) . '<br><b>Wilayah:</b> ' . e((string) $family['wilayah']) . '<br><b>Alamat:</b> ' . e((string) $family['alamat']) . '</p><div class="table-scroll"><table class="data-table"><thead><tr><th>NIK</th><th>Nama</th><th>JK</th><th>Tanggal lahir</th><th>Hubungan</th><th>Status</th></tr></thead><tbody>';
            foreach ($members as $member) {
                $detail .= '<tr><td>' . e((string) $member['nik']) . '</td><td>' . e((string) $member['nama']) . '</td><td>' . e((string) $member['jenis_kelamin']) . '</td><td>' . e((string) $member['tanggal_lahir']) . '</td><td>' . e(str_replace('_', ' ', (string) $member['hubungan_keluarga'])) . '</td><td>' . e((string) $member['status_hidup']) . '</td></tr>';
            }
            $detail .= '</tbody></table></div><div class="panel-actions" style="margin-top: 1rem;"><a class="button button--secondary" href="' . e($backUrl) . '">← Kembali</a></div></section>';
            return $detail;
        }
    }

    $likePattern = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
    $families = \App\Core\Database::fetchAll(
        "SELECT kk.id, kk.no_kk, kk.alamat, w.nama AS wilayah, p.nama AS kepala
         FROM kartu_keluarga kk
         JOIN wilayah w ON w.id = kk.wilayah_id
         LEFT JOIN penduduk p ON p.id = kk.kepala_penduduk_id
         WHERE kk.deleted_at IS NULL
           AND (:empty = '' OR kk.no_kk LIKE :q_kk OR p.nama LIKE :q_nama)
         ORDER BY kk.no_kk
         LIMIT 50",
        [
            'empty' => $search,
            'q_kk' => $likePattern,
            'q_nama' => $likePattern,
        ]
    );
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">DATA KELUARGA</span><h3>Detail Kartu Keluarga</h3></div><span class="record-count">' . count($families) . ' KK</span></div><form class="table-toolbar" method="get" action="' . e(url('admin/kk')) . '"><label class="field"><span class="sr-only">Cari KK</span><input name="q" value="' . e($query) . '" placeholder="Cari No. KK atau kepala keluarga"></label><button class="button button--secondary" type="submit">Cari</button></form>';
    foreach ($families as $family) {
        $detailQuery = ['id' => (int) $family['id']];
        if ($search !== '') {
            $detailQuery['q'] = $search;
        }
        $body .= '<a class="interface-link" href="' . e(url('admin/kk?' . http_build_query($detailQuery))) . '"><span class="interface-link__id">KK</span><span><b>' . e((string) $family['no_kk']) . '</b><small>' . e((string) ($family['kepala'] ?? '-')) . ' · ' . e((string) $family['wilayah']) . '</small></span><span aria-hidden="true">→</span></a>';
    }
    if ($families === []) {
        $body .= '<div class="empty-state"><b>Belum ada kartu keluarga.</b></div>';
    }
    $body .= '</section>';
    return $body;
}

function admin_settings_view(array $interface): string
{
    $settings = \App\Core\Database::fetchAll('SELECT kunci,nilai,label,grup,deskripsi FROM pengaturan_sistem ORDER BY grup,kunci');
    $values = [];
    foreach ($settings as $setting) $values[(string)$setting['kunci']] = (string)$setting['nilai'];
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">KONFIGURASI SISTEM</span><h3>Pengaturan Aplikasi</h3></div></div>';
    $error=flash('error'); $success=flash('success');
    if ($error) $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>'; if ($success) $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    $body .= '<form class="interface-form" method="post" action="' . e(url('admin/pengaturan')) . '">' . csrf_field() . '<label class="field"><span>Nama desa</span><input name="app_nama_desa" value="' . e($values['app.nama_desa'] ?? 'Desa Sukamaju') . '" maxlength="150" required></label><label class="field"><span>Pendaftaran warga</span><select name="registrasi_buka"><option value="1"' . (($values['registrasi.buka'] ?? '1')==='1'?' selected':'') . '>Dibuka</option><option value="0"' . (($values['registrasi.buka'] ?? '1')==='0'?' selected':'') . '>Ditutup</option></select></label><label class="field"><span>Persetujuan admin registrasi</span><select name="registrasi_verifikasi_admin"><option value="1"' . (($values['registrasi.perlu_verifikasi_admin'] ?? '0')==='1'?' selected':'') . '>Wajib</option><option value="0"' . (($values['registrasi.perlu_verifikasi_admin'] ?? '0')==='0'?' selected':'') . '>Tidak wajib</option></select></label><label class="field"><span>Mode pemeliharaan</span><select name="maintenance"><option value="0"' . (($values['app.maintenance'] ?? '0')==='0'?' selected':'') . '>Nonaktif</option><option value="1"' . (($values['app.maintenance'] ?? '0')==='1'?' selected':'') . '>Aktif</option></select></label><p class="form-note">Perubahan disimpan dengan jejak audit dan berlaku untuk proses berikutnya.</p><button class="button button--primary" type="submit">Simpan pengaturan</button></form></section>';
    return $body;
}

function admin_import_view(array $interface): string
{
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">DATA WARGA</span><h3>Impor Data Warga</h3></div></div>';
    $error=flash('error'); $success=flash('success'); if ($error) $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>'; if ($success) $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    $body .= '<form class="interface-form" method="post" enctype="multipart/form-data" action="' . e(url('admin/penduduk/impor')) . '">' . csrf_field() . '<input type="hidden" name="aksi" value="impor_csv"><label class="field"><span>Berkas CSV</span><input type="file" name="file_csv" accept=".csv,text/csv" required></label><p class="form-note">Kolom CSV: nik,no_kk,nama,jenis_kelamin,tanggal_lahir,alamat. Gunakan 16 digit untuk NIK dan No. KK.</p><button class="button button--primary" type="submit">Impor & validasi CSV</button></form></section>';
    return $body;
}

function admin_backup_view(array $interface, string $query): string
{
    $rows = interface_rows('A6.10', $query);
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">PEMELIHARAAN</span><h3>Backup & Maintenance</h3></div><span class="record-count">' . count($rows) . ' backup</span></div>';
    $error=flash('error'); $success=flash('success'); if ($error) $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>'; if ($success) $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    $body .= '<form class="interface-form" method="post" action="' . e(url('admin/backup')) . '">' . csrf_field() . '<input type="hidden" name="aksi" value="buat_backup"><p class="form-note">Membuat cadangan database manual. File disimpan aman pada folder storage/backup.</p><button class="button button--primary" type="submit">Buat backup database sekarang</button></form>';
    if ($rows === []) return $body . '<div class="empty-state"><b>Belum ada riwayat backup.</b></div></section>';
    $body .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Nama file</th><th>Jenis</th><th>Status</th><th>Ukuran KB</th><th>Dibuat oleh</th><th>Tanggal</th></tr></thead><tbody>';
    foreach ($rows as $row) $body .= '<tr><td>' . e((string)$row['nama_file']) . '</td><td>' . e((string)$row['jenis']) . '</td><td>' . e((string)$row['status']) . '</td><td>' . e((string)$row['ukuran_kb']) . '</td><td>' . e((string)$row['dibuat_oleh']) . '</td><td>' . e((string)$row['created_at']) . '</td></tr>';
    return $body . '</tbody></table></div></section>';
}