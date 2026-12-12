<?php
// Infrastruktur tampilan bersama:
// Anggota 1 mengelola A1.*, Anggota 2 mengelola A2.*, Anggota 3 mengelola A3.*,
// Anggota 4 mengelola A4.*, Anggota 5 mengelola A5.*, dan Anggota 6 mengelola A6.*.
// Berkas ini membentuk layout, navigasi, tabel, formulir, dashboard, dan detail antar-interface.
/** @interface renderer for catalogued portal screens */
declare(strict_types=1);

use App\Core\Database;
use App\Core\Request;

function interface_rows(string $interfaceId, string $query): array
{
    try {
        $search = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $query) . '%';
        if ($interfaceId === 'A6.2') {
            return Database::fetchAll('SELECT p.id, p.nik, p.nama, p.jenis_kelamin, p.tanggal_lahir, p.pekerjaan, kk.no_kk, w.nama AS rt FROM penduduk p JOIN kartu_keluarga kk ON kk.id = p.kk_id JOIN wilayah w ON w.id = kk.wilayah_id WHERE p.deleted_at IS NULL AND (:q1 = :empty1 OR p.nik LIKE :q2 OR p.nama LIKE :q3 OR kk.no_kk LIKE :q4) ORDER BY p.nama LIMIT 50', ['q1' => $query, 'empty1' => '', 'q2' => $search, 'q3' => $search, 'q4' => $search]);
        }
        if ($interfaceId === 'A4.2') {
            return Database::fetchAll(
                'SELECT p.id, p.nomor_tiket AS tiket, pr.nama AS program, u.nama AS nama_pemohon, CONCAT(LEFT(kk.no_kk, 4), \'********\', RIGHT(kk.no_kk, 4)) AS no_kk, p.status, DATE_FORMAT(COALESCE(p.diajukan_at, p.created_at), \'%Y-%m-%d %H:%i\') AS diajukan_at, (SELECT COUNT(*) FROM berkas_bansos b WHERE b.pendaftaran_id = p.id) AS jumlah_berkas, (SELECT COUNT(*) FROM persyaratan_bansos sy WHERE sy.program_id = p.program_id AND sy.wajib = 1) AS berkas_wajib FROM pendaftaran_bansos p JOIN program_bansos pr ON pr.id = p.program_id JOIN users u ON u.id = p.pemohon_user_id JOIN kartu_keluarga kk ON kk.id = p.kk_id WHERE (:q_empty = :empty_value OR p.nomor_tiket LIKE :q_tiket OR pr.nama LIKE :q_program OR u.nama LIKE :q_nama OR kk.no_kk LIKE :q_kk) ORDER BY p.created_at DESC, p.id DESC LIMIT 100',
                ['q_empty' => $query, 'empty_value' => '', 'q_tiket' => $search, 'q_program' => $search, 'q_nama' => $search, 'q_kk' => $search]
            );
        }
        if ($interfaceId === 'A4.3') {
            return Database::fetchAll(
                "SELECT p.id, p.nomor_tiket AS tiket, pr.nama AS program, u.nama AS nama_pemohon, p.status, DATE_FORMAT(COALESCE(p.diajukan_at, p.created_at), '%Y-%m-%d %H:%i') AS diajukan_at, (SELECT COUNT(*) FROM berkas_bansos b WHERE b.pendaftaran_id = p.id) AS jumlah_berkas FROM pendaftaran_bansos p JOIN program_bansos pr ON pr.id = p.program_id JOIN users u ON u.id = p.pemohon_user_id WHERE p.status IN ('diajukan','verifikasi_berkas','perlu_revisi') AND (:q_empty = :empty_value OR p.nomor_tiket LIKE :q_tiket OR pr.nama LIKE :q_program OR u.nama LIKE :q_nama) ORDER BY FIELD(p.status, 'diajukan', 'verifikasi_berkas', 'perlu_revisi'), p.diajukan_at ASC, p.id ASC LIMIT 100",
                ['q_empty' => $query, 'empty_value' => '', 'q_tiket' => $search, 'q_program' => $search, 'q_nama' => $search]
            );
        }
        if ($interfaceId === 'A6.5') {
            return Database::fetchAll("SELECT u.id, u.nama, u.email, u.status, r.kode AS kode_peran, r.nama AS peran, DATE_FORMAT(u.created_at, '%Y-%m-%d %H:%i') AS dibuat FROM users u JOIN roles r ON r.id = u.role_id WHERE u.deleted_at IS NULL AND (:q1 = :empty1 OR u.nama LIKE :q2 OR u.email LIKE :q3 OR r.nama LIKE :q4) ORDER BY u.created_at DESC LIMIT 100", ['q1' => $query, 'empty1' => '', 'q2' => $search, 'q3' => $search, 'q4' => $search]);
        }
        if ($interfaceId === 'A6.6') {
            return Database::fetchAll('SELECT r.kode AS role, r.nama AS nama_role, COUNT(rp.permission_id) AS jumlah_permission FROM roles r LEFT JOIN role_permissions rp ON rp.role_id = r.id GROUP BY r.id, r.kode, r.nama ORDER BY r.nama');
        }
        if ($interfaceId === 'A6.8') {
            return Database::fetchAll('SELECT id, aksi, entitas, entitas_id, deskripsi, ip, created_at FROM audit_log WHERE (:q1 = :empty1 OR aksi LIKE :q2 OR deskripsi LIKE :q3) ORDER BY created_at DESC LIMIT 50', ['q1' => $query, 'empty1' => '', 'q2' => $search, 'q3' => $search]);
        }
        if ($interfaceId === 'A6.7') {
            return Database::fetchAll("SELECT w.id, w.tingkat, w.kode, w.nama, COALESCE(w.kepala_nama, '-') AS kepala, COALESCE(induk.nama, '-') AS induk FROM wilayah w LEFT JOIN wilayah induk ON induk.id = w.induk_id WHERE w.deleted_at IS NULL AND (:q1 = :empty1 OR w.kode LIKE :q2 OR w.nama LIKE :q3) ORDER BY FIELD(w.tingkat,'dusun','rw','rt'), w.nama LIMIT 100", ['q1' => $query, 'empty1' => '', 'q2' => $search, 'q3' => $search]);
        }
        if ($interfaceId === 'A6.10') {
            return Database::fetchAll("SELECT b.id,b.nama_file,b.jenis,b.status,ROUND(b.ukuran_bytes/1024,1) AS ukuran_kb,COALESCE(u.nama,'Sistem') AS dibuat_oleh,b.created_at FROM backup_log b LEFT JOIN users u ON u.id=b.dibuat_oleh ORDER BY b.created_at DESC,b.id DESC LIMIT 100");
        }
    } catch (Throwable) {
        return [];
    }
    return [];
}

function interface_role_profile(string $role): array
{
    return match ($role) {
        'warga' => ['class' => 'warga', 'title' => 'Ruang Layanan Warga', 'authority' => 'Pemohon layanan', 'scope' => 'Data dan pengajuan milik akun Anda', 'nav' => 'LAYANAN SAYA'],
        'operator_surat' => ['class' => 'operator', 'title' => 'Meja Layanan Surat', 'authority' => 'Petugas administrasi', 'scope' => 'Verifikasi berkas dan siapkan draft surat', 'nav' => 'OPERASIONAL SURAT'],
        'pengelola_bansos' => ['class' => 'pengelola', 'title' => 'Pusat Pengelolaan Bansos', 'authority' => 'Verifikator program', 'scope' => 'Validasi, survey, penilaian, dan penyaluran', 'nav' => 'SIKLUS BANTUAN'],
        'kepala_desa' => ['class' => 'kades', 'title' => 'Ruang Keputusan Desa', 'authority' => 'Kepala Desa · approver', 'scope' => 'Persetujuan final, tanda tangan, dan pengawasan', 'nav' => 'KEPUTUSAN & PENGAWASAN'],
        'super_admin' => ['class' => 'admin', 'title' => 'Konsol Administrasi Sistem', 'authority' => 'Super Admin · administrator sistem', 'scope' => 'Data master, pengguna, konfigurasi, dan audit', 'nav' => 'KONTROL SISTEM'],
        default => ['class' => 'public', 'title' => 'Portal Desa Sukamaju', 'authority' => 'Informasi publik', 'scope' => 'Informasi layanan desa', 'nav' => 'MENU'],
    };
}

function interface_view_page(array $interface, array $catalog, ?array $user, string $body): string
{
    foreach ($catalog as $interfaceId => &$catalogItem) {
        $catalogItem['id'] = $interfaceId;
    }
    unset($catalogItem);
    $id = (string) $interface['id'];
    $module = (string) $interface['module'];
    $role = (string) ($user['role_kode'] ?? 'publik');
    $profile = interface_role_profile($role);
    $nav = '';
    foreach ($catalog as $item) {
        if (in_array($item['id'] ?? '', ['A2.8', 'A2.9', 'A4.4', 'A4.5'], true)) continue;
        if (($item['module'] ?? '') === $module && ($item['role'] ?? null) !== null && ($item['role'] ?? null) !== 'any') {
            $nav .= '<a class="workspace-nav__item' . (($item['id'] ?? '') === $id ? ' is-active' : '') . '" href="' . e(url(ltrim((string) $item['path'], '/'))) . '"><span class="nav-glyph">' . e(substr((string) $item['id'], -1)) . '</span><span>' . e((string) $item['title']) . '</span></a>';
        }
    }
    $content = '<header class="workspace-topline"><div><span class="eyebrow">DESA SUKAMAJU <span class="crumb-separator">/</span> ' . e(strtoupper($module)) . ' <span class="crumb-separator">/</span> ' . e($id) . '</span><h1>' . e((string) $interface['title']) . '</h1><p>' . e((string) $interface['description']) . '</p></div><div class="topline-actions"><span class="user-avatar">' . e(strtoupper(substr((string) ($user['nama'] ?? 'S'), 0, 1))) . '</span><span class="user-name">' . e((string) ($user['nama'] ?? 'Pengunjung')) . '<small>' . e($profile['authority']) . '</small></span><span class="role-chip">' . e(strtoupper($profile['class'])) . '</span></div></header>';
    $content .= '<div class="interface-notice"><span aria-hidden="true">i</span><span>' . e((string) ($interface['notice'] ?? 'Data yang tampil mengikuti akses akun dan ketersediaan transaksi pada modul ini.')) . '</span></div>' . $body;
    if (!$user) {
        return '<div class="public-main interface-public"><a class="back-link" href="' . e(url()) . '">← Kembali ke beranda</a>' . $content . '</div>';
    }
    return '<div class="workspace role--' . e($profile['class']) . '"><aside class="workspace-sidebar"><a class="brand brand--sidebar" href="' . e(url()) . '"><img class="brand__logo" src="' . e(url('img/logo.svg')) . '" alt=""><span><b>SUKAMAJU</b><small>' . e(strtoupper($profile['class'])) . ' PORTAL</small></span></a><section class="authority-card"><span class="authority-card__mark">' . e(strtoupper(substr($profile['class'], 0, 1))) . '</span><span class="authority-card__copy"><b>' . e($profile['authority']) . '</b><small>' . e($profile['scope']) . '</small></span></section><div class="sidebar-caption">' . e($profile['nav']) . '</div><nav class="workspace-nav">' . $nav . '</nav><div class="sidebar-bottom"><a class="workspace-nav__item" href="' . e(url('bantuan')) . '">Pusat bantuan</a><form method="post" action="' . e(url('logout')) . '">' . csrf_field() . '<button class="logout-button" type="submit">↪ Keluar dari akun</button></form><div class="sidebar-version">Portal Desa Sukamaju <span>v1.0</span></div></div></aside><main class="workspace-main"><header class="mobile-topbar"><button type="button" class="menu-toggle" aria-expanded="false" aria-label="Buka menu">☰</button><img class="brand__logo" src="' . e(url('img/logo.svg')) . '" alt=""><b>SUKAMAJU</b><span class="mobile-role">' . e(strtoupper($profile['class'])) . '</span></header><div class="workspace-content">' . $content . '</div></main></div>';
}

function interface_view_dashboard(array $interface, array $catalog, array $metrics): string
{
    $prefix = substr((string) $interface['id'], 0, 2);
    $role = match ($prefix) {'A1' => 'warga', 'A3' => 'operator_surat', 'A4' => 'pengelola_bansos', 'A5' => 'kepala_desa', 'A6' => 'super_admin', default => 'warga'};
    $profile = interface_role_profile($role);
    $focus = match ($role) {
        'warga' => ['LANGKAH ANDA', 'Pantau progres layanan pribadi', 'Lanjutkan pengajuan yang sedang berjalan atau pilih layanan baru.'],
        'operator_surat' => ['ANTREAN PETUGAS', 'Dahulukan verifikasi surat', 'Periksa kelengkapan, catat keputusan, lalu siapkan draft untuk persetujuan.'],
        'pengelola_bansos' => ['SIKLUS PROGRAM', 'Jaga proses bantuan tetap tertib', 'Verifikasi pendaftar, jadwalkan survey, dan finalisasi penilaian sesuai kriteria.'],
        'kepala_desa' => ['MEJA KEPUTUSAN', 'Tinjau sebelum menyetujui', 'Periksa integritas dokumen dan ringkasan dampak sebelum persetujuan final.'],
        default => ['KESEHATAN SISTEM', 'Kelola data dan akses dengan akuntabel', 'Periksa perubahan master, aktivitas audit, dan konfigurasi layanan.'],
    };
    $body = '<section class="role-focus"><div class="role-focus__index">' . e(strtoupper(substr($profile['class'], 0, 2))) . '</div><div><span class="eyebrow">' . e($focus[0]) . '</span><h2>' . e($focus[1]) . '</h2><p>' . e($focus[2]) . '</p></div><span class="role-focus__scope">' . e($profile['authority']) . '</span></section><div class="metric-grid">';
    foreach ($metrics as $index => [$label, $value, $hint]) {
        $body .= '<article class="metric-card' . ($index === 0 ? ' metric-card--role' : '') . '"><div class="metric-card__head">' . e($label) . '</div><strong>' . e($value) . '</strong><small>' . e($hint) . '</small></article>';
    }
    $body .= '</div><section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">MODUL</span><h3>Akses kerja</h3></div></div><div class="interface-links">';
    foreach ($catalog as $id => $item) {
        if (substr((string) $id, 0, 2) === substr((string) $interface['id'], 0, 2) && ($item['kind'] ?? '') !== 'dashboard') {
            $body .= '<a class="interface-link" href="' . e(url(ltrim((string) $item['path'], '/'))) . '"><span class="interface-link__id">' . e((string) $id) . '</span><span><b>' . e((string) $item['title']) . '</b><small>' . e((string) $item['description']) . '</small></span><span aria-hidden="true">→</span></a>';
        }
    }
    return $body . '</div></section>';
}

function interface_view_table(array $interface, array $rows, string $query = '', string $emptyMessage = 'Belum ada data untuk ditampilkan'): string
{
    $path = (string) $interface['path'];
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">DATA MODUL</span><h3>' . e((string) $interface['title']) . '</h3></div><span class="record-count">' . count($rows) . ' baris</span></div><form class="table-toolbar" method="get" action="' . e(url(ltrim($path, '/'))) . '"><label class="field"><span class="sr-only">Cari data</span><input name="q" value="' . e($query) . '" placeholder="Cari data"></label><button class="button button--secondary" type="submit">Cari</button>';
    $body .= '</form>';
    if ($rows === []) {
        return $body . '<div class="empty-state"><span class="empty-state__icon">⌕</span><b>' . e($emptyMessage) . '</b><p>Data akan muncul setelah transaksi tercatat atau filter diubah.</p></div></section>';
    }
    $columns = array_keys($rows[0]);
    $body .= '<div class="table-scroll"><table class="data-table"><thead><tr>';
    foreach ($columns as $column) {
        $body .= '<th>' . e(str_replace('_', ' ', ucfirst((string) $column))) . '</th>';
    }
    if (($interface['id'] ?? '') === 'A4.2') $body .= '<th>Aksi</th>';
    $body .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $body .= '<tr>';
        foreach ($columns as $column) {
            $value = (string) ($row[$column] ?? '');
            if ($column === 'nik' && (($interface['role'] ?? '') !== 'super_admin')) {
                $value = substr($value, 0, 4) . '********' . substr($value, -4);
            }
            $body .= '<td>' . e($value) . '</td>';
        }
        if (($interface['id'] ?? '') === 'A4.2') {
            $body .= '<td><a class="text-link" href="' . e(url('pengelola/pendaftar/verifikasi?id=' . (int) ($row['id'] ?? 0))) . '">Periksa</a></td>';
        }
        $body .= '</tr>';
    }
    return $body . '</tbody></table></div></section>';
}

function interface_view_form(array $interface, array $fields, string $note, string $submitLabel = ''): string
{
    $multipart = count(array_filter($fields, static fn (array $field): bool => ($field[2] ?? '') === 'file')) > 0;
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">FORMULIR</span><h3>' . e((string) $interface['title']) . '</h3></div></div>';
    $error = flash('error');
    $success = flash('success');
    if ($error) $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>';
    if ($success) $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    $body .= '<form class="interface-form" method="post" action="' . e(url(ltrim((string) $interface['path'], '/'))) . '"' . ($multipart ? ' enctype="multipart/form-data"' : '') . '>' . csrf_field();
    foreach ($fields as $field) {
        [$name, $label, $type] = $field;
        $required = !empty($field[4]) ? ' required' : '';
        $body .= '<label class="field"><span>' . e($label) . '</span>';
        if ($type === 'textarea') {
            $body .= '<textarea name="' . e($name) . '" rows="4"' . $required . '></textarea>';
        } elseif ($type === 'select') {
            $body .= '<select name="' . e($name) . '"' . $required . '><option value="">Pilih opsi</option>';
            foreach (($field[3] ?? []) as $option) {
                if (is_array($option)) {
                    $value = (string) ($option['value'] ?? '');
                    $optionLabel = (string) ($option['label'] ?? $value);
                } else {
                    $value = (string) $option;
                    $optionLabel = $value;
                }
                $body .= '<option value="' . e($value) . '">' . e($optionLabel) . '</option>';
            }
            $body .= '</select>';
        } else {
            $body .= '<input type="' . e($type) . '" name="' . e($name) . '"' . ($type === 'file' ? ' accept="image/jpeg,image/png,application/pdf"' : '') . $required . '>';
        }
        $body .= '</label>';
    }
    $body .= '<p class="form-note">' . e($note) . '</p>';
    $body .= $submitLabel !== ''
        ? '<button class="button button--primary" type="submit">' . e($submitLabel) . '</button>'
        : '<button class="button button--primary" type="submit" disabled>Aksi belum tersedia</button>';
    return $body . '</form></section>';
}

function interface_view_detail(array $interface, string $message, array $rows = []): string
{
    if ($rows !== []) {
        return interface_view_table($interface, $rows, trim((string) Request::query('q', '')), $message);
    }
    return '<section class="data-panel interface-panel detail-surface"><div class="panel-heading"><div><span class="eyebrow">RINCIAN</span><h3>' . e((string) $interface['title']) . '</h3></div></div><div class="empty-state"><span class="empty-state__icon">▤</span><b>' . e($message) . '</b><p>Informasi ditampilkan setelah data terkait tersedia.</p></div></section>';
}

function render_interface_screen(array $interface, array $catalog, ?array $user): string
{
    $id = (string) ($interface['id'] ?? '');
    if (preg_match('/^A([1-6])\./', $id, $matches) !== 1) {
        throw new RuntimeException('ID interface tidak valid: ' . $id);
    }
    $renderer = require dirname(__DIR__) . '/views/anggota_' . $matches[1] . '.php';
    if (!is_callable($renderer)) {
        throw new RuntimeException('Renderer anggota tidak valid untuk ' . $id);
    }
    return $renderer($interface, $catalog, $user);
}
