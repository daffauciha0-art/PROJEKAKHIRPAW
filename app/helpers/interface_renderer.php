<?php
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
        if ($interfaceId === 'A6.5') {
            return Database::fetchAll('SELECT u.id, u.nama, u.email, u.status, r.nama AS peran, u.created_at FROM users u JOIN roles r ON r.id = u.role_id WHERE u.deleted_at IS NULL AND (:q1 = :empty1 OR u.nama LIKE :q2 OR u.email LIKE :q3) ORDER BY u.created_at DESC LIMIT 50', ['q1' => $query, 'empty1' => '', 'q2' => $search, 'q3' => $search]);
        }
        if ($interfaceId === 'A6.8') {
            return Database::fetchAll('SELECT id, aksi, entitas, entitas_id, deskripsi, ip, created_at FROM audit_log WHERE (:q1 = :empty1 OR aksi LIKE :q2 OR deskripsi LIKE :q3) ORDER BY created_at DESC LIMIT 50', ['q1' => $query, 'empty1' => '', 'q2' => $search, 'q3' => $search]);
        }
        if ($interfaceId === 'A6.7') {
            return Database::fetchAll('SELECT id, tingkat, kode, nama, kepala_nama FROM wilayah WHERE deleted_at IS NULL ORDER BY tingkat, nama LIMIT 100');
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
    if (($interface['id'] ?? '') === 'A6.2') {
        $body .= '<a class="button button--primary" href="' . e(url('admin/penduduk/buat')) . '">Tambah penduduk</a>';
    }
    $body .= '</form>';
    if ($rows === []) {
        return $body . '<div class="empty-state"><span class="empty-state__icon">⌕</span><b>' . e($emptyMessage) . '</b><p>Data akan muncul setelah transaksi tercatat atau filter diubah.</p></div></section>';
    }
    $columns = array_keys($rows[0]);
    $body .= '<div class="table-scroll"><table class="data-table"><thead><tr>';
    foreach ($columns as $column) {
        $body .= '<th>' . e(str_replace('_', ' ', ucfirst((string) $column))) . '</th>';
    }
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
        $body .= '</tr>';
    }
    return $body . '</tbody></table></div></section>';
}

function interface_view_form(array $interface, array $fields, string $note): string
{
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">FORMULIR</span><h3>' . e((string) $interface['title']) . '</h3></div></div><form class="interface-form" method="post" action="' . e(url(ltrim((string) $interface['path'], '/'))) . '">' . csrf_field();
    foreach ($fields as $field) {
        [$name, $label, $type] = $field;
        $body .= '<label class="field"><span>' . e($label) . '</span>';
        if ($type === 'textarea') {
            $body .= '<textarea name="' . e($name) . '" rows="4"></textarea>';
        } elseif ($type === 'select') {
            $body .= '<select name="' . e($name) . '"><option value="">Pilih opsi</option>';
            foreach (($field[3] ?? []) as $option) {
                $body .= '<option value="' . e($option) . '">' . e($option) . '</option>';
            }
            $body .= '</select>';
        } else {
            $body .= '<input type="' . e($type) . '" name="' . e($name) . '"' . ($type === 'file' ? ' accept="image/jpeg,image/png,application/pdf"' : '') . '>';
        }
        $body .= '</label>';
    }
    return $body . '<p class="form-note">' . e($note) . '</p><button class="button button--primary" type="submit" disabled>Aksi belum tersedia</button></form></section>';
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
