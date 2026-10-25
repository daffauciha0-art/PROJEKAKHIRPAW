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

function render_interface_screen(array $interface, array $catalog, ?array $user): string
{
    foreach ($catalog as $interfaceId => &$catalogItem) {
        $catalogItem['id'] = $interfaceId;
    }
    unset($catalogItem);
    $id = (string) $interface['id'];
    $module = (string) $interface['module'];
    $role = (string) ($user['role_kode'] ?? 'publik');
    $path = (string) $interface['path'];
    $query = trim((string) Request::query('q', ''));
    $nav = '';
    foreach ($catalog as $item) {
        if (($item['module'] ?? '') === $module && ($item['role'] ?? null) !== null && ($item['role'] ?? null) !== 'any') {
            $nav .= '<a class="workspace-nav__item' . (($item['id'] ?? '') === $id ? ' is-active' : '') . '" href="' . e(url(ltrim((string) $item['path'], '/'))) . '"><span class="nav-glyph">' . e(substr((string) $item['id'], -1)) . '</span><span>' . e((string) $item['title']) . '</span></a>';
        }
    }
    $content = '<header class="workspace-topline"><div><span class="eyebrow">DESA SUKAMAJU <span class="crumb-separator">/</span> ' . e(strtoupper($module)) . ' <span class="crumb-separator">/</span> ' . e($id) . '</span><h1>' . e((string) $interface['title']) . '</h1><p>' . e((string) $interface['description']) . '</p></div><div class="topline-actions"><span class="user-avatar">' . e(strtoupper(substr((string) ($user['nama'] ?? 'S'), 0, 1))) . '</span><span class="user-name">' . e((string) ($user['nama'] ?? 'Pengunjung')) . '<small>' . e(str_replace('_', ' ', $role)) . '</small></span></div></header>';
    $content .= '<div class="interface-notice"><span aria-hidden="true">i</span><span>Layar ' . e($id) . ' · Data live tersedia pada master penduduk, pengguna, wilayah, dan audit. Transaksi domain lain memerlukan tabel workflow terkait.</span></div>';
    $kind = (string) $interface['kind'];
    if ($kind === 'dashboard') {
        $content .= '<div class="metric-grid"><article class="metric-card metric-card--navy"><div class="metric-card__head">Dalam proses</div><strong>12</strong><small>Permohonan aktif</small></article><article class="metric-card"><div class="metric-card__head">Menunggu tindakan</div><strong>08</strong><small>Perlu ditinjau</small></article><article class="metric-card"><div class="metric-card__head">Selesai bulan ini</div><strong>36</strong><small>Angka demo</small></article><article class="metric-card metric-card--accent"><div class="metric-card__head">Layanan aktif</div><strong>06</strong><small>Program dan surat</small></article></div><section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">AKSES CEPAT</span><h3>Menu kerja</h3></div></div><div class="interface-links">';
        foreach ($catalog as $item) {
            if (($item['module'] ?? '') === $module && ($item['kind'] ?? '') !== 'dashboard') {
                $content .= '<a class="interface-link" href="' . e(url(ltrim((string) $item['path'], '/'))) . '"><span class="interface-link__id">' . e((string) $item['id']) . '</span><span><b>' . e((string) $item['title']) . '</b><small>' . e((string) $item['description']) . '</small></span><span aria-hidden="true">→</span></a>';
            }
        }
        $content .= '</div></section>';
    } elseif (in_array($kind, ['list', 'catalog', 'report', 'import', 'permissions', 'map', 'backup'], true)) {
        $rows = interface_rows($id, $query);
        $content .= '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">DAFTAR & RINGKASAN</span><h3>' . e((string) $interface['title']) . '</h3></div><span class="record-count">' . count($rows) . ' baris</span></div><form class="table-toolbar" method="get" action="' . e(url(ltrim($path, '/'))) . '"><label class="field"><span class="sr-only">Cari data</span><input name="q" value="' . e($query) . '" placeholder="Cari nama, kode, atau status"></label><button class="button button--secondary" type="submit">Cari</button>';
        if ($id === 'A6.2') $content .= '<a class="button button--primary" href="' . e(url('admin/penduduk/buat')) . '">Tambah penduduk</a>';
        $content .= '</form>';
        if ($rows !== []) {
            $columns = array_keys($rows[0]);
            $content .= '<div class="table-scroll"><table class="data-table"><thead><tr>';
            foreach ($columns as $column) $content .= '<th>' . e(str_replace('_', ' ', ucfirst((string) $column))) . '</th>';
            $content .= '</tr></thead><tbody>';
            foreach ($rows as $row) {
                $content .= '<tr>';
                foreach ($columns as $column) {
                    $value = (string) ($row[$column] ?? '');
                    if ($column === 'nik' && $role !== 'super_admin') $value = substr($value, 0, 4) . '********' . substr($value, -4);
                    $content .= '<td>' . e($value) . '</td>';
                }
                $content .= '</tr>';
            }
            $content .= '</tbody></table></div>';
        } else {
            $content .= '<div class="empty-state"><span class="empty-state__icon">⌕</span><b>Belum ada data untuk ditampilkan</b><p>Data akan muncul setelah transaksi tercatat atau filter diubah.</p></div>';
        }
        $content .= '</section>';
    } elseif (in_array($kind, ['form', 'files', 'scoring', 'template', 'signature'], true)) {
        $content .= '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">FORMULIR LAYANAN</span><h3>Lengkapi informasi</h3></div></div><form class="interface-form" method="post" action="' . e(url(ltrim($path, '/'))) . '">' . csrf_field();
        $fields = match ($kind) {
            'files' => [['Berkas persyaratan', 'file'], ['Catatan pengajuan', 'textarea']],
            'scoring' => [['Hasil penilaian', 'select'], ['Catatan penilai', 'textarea']],
            'template' => [['Nama template', 'text'], ['Isi template surat', 'textarea']],
            'signature' => [['Passphrase TTD', 'password'], ['Pernyataan persetujuan', 'checkbox']],
            default => [['Nama / judul', 'text'], ['Keterangan', 'textarea'], ['Status', 'select']],
        };
        foreach ($fields as $index => [$label, $type]) {
            $fieldName = 'field_' . $index;
            $content .= '<label class="field"><span>' . e($label) . '</span>';
            if ($type === 'textarea') $content .= '<textarea name="' . e($fieldName) . '" rows="4"></textarea>';
            elseif ($type === 'select') $content .= '<select name="' . e($fieldName) . '"><option value="">Pilih status</option><option>Dalam proses</option><option>Selesai</option></select>';
            elseif ($type === 'checkbox') $content .= '<input type="checkbox" name="' . e($fieldName) . '" value="1">';
            else $content .= '<input type="' . e($type) . '" name="' . e($fieldName) . '"' . ($type === 'file' ? ' accept="image/jpeg,image/png,application/pdf"' : '') . '>';
            $content .= '</label>';
        }
        $content .= '<p class="form-note">Layar ' . e($id) . ' menampilkan struktur form; aksi simpan hanya aktif setelah workflow domain terkait tersedia.</p><button class="button button--primary" type="submit" disabled>Simpan belum tersedia</button></form></section>';
    } elseif (in_array($kind, ['detail', 'document'], true)) {
        $content .= '<section class="data-panel interface-panel detail-surface"><div class="empty-state"><span class="empty-state__icon">▤</span><b>Pilih data untuk melihat rincian</b><p>Detail akan muncul setelah transaksi tersedia.</p></div></section>';
    } else {
        $content .= '<section class="data-panel interface-panel"><div class="empty-state"><b>Konten informasi</b><p>' . e((string) $interface['description']) . '</p></div></section>';
    }
    if (!$user) return '<div class="public-main interface-public"><a class="back-link" href="' . e(url()) . '">← Kembali ke beranda</a>' . $content . '</div>';
    return '<div class="workspace"><aside class="workspace-sidebar"><a class="brand brand--sidebar" href="' . e(url()) . '"><img class="brand__logo" src="' . e(url('img/logo.svg')) . '" alt=""><span><b>SUKAMAJU</b><small>PORTAL DIGITAL</small></span></a><div class="sidebar-caption">MENU MODUL</div><nav class="workspace-nav">' . $nav . '</nav><div class="sidebar-bottom"><a class="workspace-nav__item" href="' . e(url('bantuan')) . '">Pusat bantuan</a><form method="post" action="' . e(url('logout')) . '">' . csrf_field() . '<button class="logout-button" type="submit">↪ Keluar dari akun</button></form><div class="sidebar-version">Portal Desa Sukamaju <span>v1.0</span></div></div></aside><main class="workspace-main"><header class="mobile-topbar"><button type="button" class="menu-toggle" aria-expanded="false" aria-label="Buka menu">☰</button><img class="brand__logo" src="' . e(url('img/logo.svg')) . '" alt=""><b>SUKAMAJU</b></header><div class="workspace-content">' . $content . '</div></main></div>';
}
