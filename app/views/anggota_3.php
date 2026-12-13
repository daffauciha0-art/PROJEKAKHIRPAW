<?php
// Anggota 3 mengerjakan interface A3.1 sampai A3.10.
// Renderer ini menyusun dashboard operator, verifikasi surat, jenis surat, template, laporan, dan agenda.
declare(strict_types=1);

return static function (array $interface, array $catalog, ?array $user): string {
    $id = (string) $interface['id'];
    $query = trim((string) \App\Core\Request::query('q', ''));
    $body = match ($id) {
        'A3.1' => interface_view_dashboard($interface, $catalog, operator_letter_metrics()),
        'A3.2' => operator_letter_queue($interface, $query),
        'A3.3' => operator_letter_detail($interface),
        'A3.4' => operator_letter_review($interface),
        'A3.5' => operator_letter_draft($interface),
        'A3.6' => operator_letter_types($interface),
        'A3.7' => '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">KATALOG TERKENDALI</span><h3>Jenis surat resmi</h3></div></div><p class="form-note">Katalog layanan dibatasi maksimal enam jenis yang ditetapkan. Operator tidak dapat membuat jenis baru; pengajuan di luar katalog dilayani langsung di kantor desa.</p><a class="text-link" href="' . e(url('operator/jenis-surat')) . '">Lihat jenis surat yang tersedia</a></section>',
        'A3.8' => operator_letter_templates($interface),
        'A3.9' => operator_letter_report($interface),
        'A3.10' => operator_outgoing_letters($interface),
        default => throw new RuntimeException('Interface bukan milik Anggota 3.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};

function operator_letter_metrics(): array
{
    try {
        $counts = \App\Services\CitizenRequestService::operatorLetterMetrics();
        return [
            ['Seluruh pengajuan', (string) (int) ($counts['total'] ?? 0), 'Semua status tercatat'],
            ['Menunggu pemeriksaan', (string) (int) ($counts['menunggu'] ?? 0), 'Perlu diperiksa operator'],
            ['Perlu revisi', (string) (int) ($counts['revisi'] ?? 0), 'Menunggu perbaikan warga'],
            ['Draft / selesai', (string) ((int) ($counts['draft'] ?? 0) + (int) ($counts['selesai'] ?? 0)), 'Draft ditinjau dan layanan selesai'],
        ];
    } catch (\Throwable) {
        return [['Data layanan', '—', 'Belum dapat dimuat'], ['Pemeriksaan', '—', 'Belum dapat dimuat'], ['Perlu revisi', '—', 'Belum dapat dimuat'], ['Draft', '—', 'Belum dapat dimuat']];
    }
}

function operator_letter_queue(array $interface, string $query): string
{
    try { $rows = \App\Services\CitizenRequestService::operatorLetterRows($query); } catch (\Throwable) { $rows = []; }
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">ANTREAN SURAT</span><h3>Pengajuan warga</h3></div><span class="record-count">' . count($rows) . ' pengajuan</span></div><form class="table-toolbar" method="get" action="' . e(url('operator/pengajuan')) . '"><label class="field"><span class="sr-only">Cari pengajuan</span><input name="q" value="' . e($query) . '" placeholder="Cari kode, nama, atau jenis surat"></label><button class="button button--secondary" type="submit">Cari</button></form>';
    if ($rows === []) return $body . '<div class="empty-state"><b>Antrean surat masih kosong.</b><p>Pengajuan akan tampil setelah warga mengirim berkas persyaratan.</p></div></section>';
    $body .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Kode surat</th><th>Nama pemohon</th><th>Jenis surat</th><th>Status</th><th>Diajukan</th><th>Aksi</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $body .= '<tr><td>' . e((string) $row['kode_surat']) . '</td><td>' . e((string) $row['nama_pemohon']) . '</td><td>' . e((string) $row['jenis_surat']) . '</td><td>' . e(ucfirst(str_replace('_', ' ', (string) $row['status']))) . '</td><td>' . e((string) $row['diajukan_at']) . '</td><td><a class="text-link" href="' . e(url('operator/pengajuan/detail?id=' . (int) $row['id'])) . '">Periksa</a></td></tr>';
    }
    return $body . '</tbody></table></div></section>';
}

function operator_letter_detail(array $interface): string
{
    $id = filter_var(\App\Core\Request::query('id', 0), FILTER_VALIDATE_INT) ?: 0;
    $request = $id > 0 ? \App\Services\CitizenRequestService::operatorLetterDetail($id) : null;
    if (!$request) return '<section class="data-panel interface-panel"><div class="empty-state"><b>Pengajuan tidak ditemukan.</b><a class="text-link" href="' . e(url('operator/pengajuan')) . '">Kembali ke antrean</a></div></section>';
    $form = json_decode((string) $request['data_form'], true);
    $form = is_array($form) ? $form : [];
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">DETAIL PENGAJUAN</span><h3>' . e((string) $request['nomor_tiket']) . '</h3></div><span class="record-count">' . e(ucfirst(str_replace('_', ' ', (string) $request['status']))) . '</span></div><div class="table-scroll"><table class="data-table"><tbody>';
    foreach (['Kode surat' => $request['nomor_tiket'], 'Nama pemohon' => $request['nama_pemohon'], 'Nama pada surat' => $request['nama_subjek'] ?? '', 'NIK' => $request['nik'] ?? $request['nik_akun'] ?? '', 'Jenis surat' => $request['jenis_surat'], 'Keperluan' => $form['keperluan'] ?? $request['catatan_pemohon'] ?? '', 'Pekerjaan' => $form['pekerjaan'] ?? '', 'Alamat' => $request['alamat'] ?? ''] as $label => $value) {
        $body .= '<tr><th>' . e($label) . '</th><td>' . e((string) $value) . '</td></tr>';
    }
    foreach ($form as $key => $value) {
        if (in_array($key, ['keperluan', 'pekerjaan', 'catatan'], true) || !is_scalar($value)) continue;
        $body .= '<tr><th>' . e(ucfirst(str_replace('_', ' ', (string) $key))) . '</th><td>' . e((string) $value) . '</td></tr>';
    }
    if (!empty($request['catatan_petugas'])) {
        $body .= '<tr><th>Catatan operator</th><td>' . e((string) $request['catatan_petugas']) . '</td></tr>';
    }
    $body .= '</tbody></table></div><div class="panel-heading"><div><span class="eyebrow">LAMPIRAN</span><h3>Berkas persyaratan</h3></div><span class="record-count">' . count($request['berkas']) . ' berkas</span></div>';
    if ($request['berkas'] === []) $body .= '<p class="form-note">Belum ada berkas yang diunggah.</p>';
    else {
        $body .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Persyaratan</th><th>Nama berkas</th><th>Ukuran</th><th>Status</th><th></th></tr></thead><tbody>';
        foreach ($request['berkas'] as $file) $body .= '<tr><td>' . e((string) ($file['persyaratan'] ?? 'Lampiran')) . '</td><td>' . e((string) $file['nama_asli']) . '</td><td>' . e(number_format(((int) $file['ukuran_bytes']) / 1024, 0, ',', '.')) . ' KB</td><td>' . e((string) $file['status_verifikasi']) . '</td><td><a class="text-link" target="_blank" rel="noopener" href="' . e(url('operator/pengajuan/detail?id=' . $id . '&berkas=' . (int) $file['id'])) . '">Buka berkas</a></td></tr>';
        $body .= '</tbody></table></div>';
    }
    $body .= '<div class="panel-heading"><div><span class="eyebrow">KELENGKAPAN</span><h3>Persyaratan jenis surat</h3></div></div><ul class="requirement-list">';
    foreach ($request['persyaratan'] as $requirement) $body .= '<li>' . e((string) $requirement['nama']) . ' · ' . ((int) $requirement['jumlah_berkas'] > 0 ? 'terunggah' : (!empty($requirement['wajib']) ? 'belum lengkap' : 'opsional')) . '</li>';
    $body .= '</ul>';
    if ($request['status'] === 'draft_surat') {
        $body .= '<div class="alert alert--success" role="status">Pengajuan disetujui. Draft surat sudah dibuat.</div><a class="button button--primary" href="' . e(url('operator/pengajuan/draft?id=' . $id)) . '">Buka draft surat</a>';
    } elseif (in_array($request['status'], ['diajukan', 'verifikasi'], true)) {
        $body .= '<a class="button button--primary" href="' . e(url('operator/pengajuan/revisi?id=' . $id)) . '">Catat keputusan</a>';
    }
    $body .= '</section>';
    return $body;
}

function operator_letter_review(array $interface): string
{
    $id = filter_var(\App\Core\Request::query('id', 0), FILTER_VALIDATE_INT) ?: 0;
    $request = $id > 0 ? \App\Services\CitizenRequestService::operatorLetterDetail($id) : null;
    if (!$request) return '<section class="data-panel interface-panel"><div class="empty-state"><b>Pilih pengajuan dari antrean sebelum mencatat keputusan.</b><a class="text-link" href="' . e(url('operator/pengajuan')) . '">Buka antrean</a></div></section>';
    $error = flash('error');
    $success = flash('success');
    if (!in_array($request['status'], ['diajukan', 'verifikasi'], true)) {
        $message = '<section class="data-panel interface-panel">';
        if ($error) $message .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>';
        if ($success) $message .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
        $message .= '<div class="empty-state"><b>Pengajuan ini sudah diproses.</b><p>Status saat ini: ' . e((string) $request['status']) . '</p><a class="text-link" href="' . e(url('operator/pengajuan/detail?id=' . $id)) . '">Kembali ke detail</a>';
        if ($request['status'] === 'draft_surat') $message .= ' · <a class="text-link" href="' . e(url('operator/pengajuan/draft?id=' . $id)) . '">Buka draft</a>';
        return $message . '</div></section>';
    }
    $body = '<section class="data-panel interface-panel">';
    if ($error) $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>';
    if ($success) $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    $body .= '<div class="panel-heading"><div><span class="eyebrow">KEPUTUSAN VERIFIKASI</span><h3>' . e((string) $request['nomor_tiket']) . ' · ' . e((string) $request['nama_pemohon']) . '</h3></div></div><p class="form-note">Kode surat dan jenis layanan: ' . e((string) $request['nomor_tiket']) . ' · ' . e((string) $request['jenis_surat']) . '</p><form class="interface-form" method="post" action="' . e(url('operator/pengajuan/revisi?id=' . $id)) . '">' . csrf_field() . '<input type="hidden" name="pengajuan_id" value="' . $id . '"><label class="field"><span>Keputusan</span><select name="keputusan" required><option value="">Pilih keputusan</option><option value="setujui">Disetujui</option><option value="revisi">Perlu revisi</option><option value="tolak">Ditolak</option></select></label><label class="field"><span>Kategori alasan revisi / penolakan</span><select name="kategori"><option value="">Pilih kategori</option><option value="nama_tidak_sesuai">Nama tidak sesuai</option><option value="ktp_buram">Foto KTP buram</option><option value="dokumen_rusak">Dokumen rusak</option><option value="berkas_tidak_lengkap">Berkas tidak lengkap</option><option value="lainnya">Lainnya</option></select></label><label class="field"><span>Keterangan untuk warga</span><textarea name="keterangan" rows="4" maxlength="2000" placeholder="Jelaskan bagian dokumen yang perlu diperbaiki"></textarea></label><p class="form-note">Draft hanya dibuat jika disetujui dan semua berkas wajib tersedia. Jika berkas belum lengkap, lengkapi dahulu atau pilih perlu revisi.</p><button class="button button--primary" type="submit">Simpan keputusan</button></form></section>';
    return $body;
}

function operator_letter_draft(array $interface): string
{
    $id = filter_var(\App\Core\Request::query('id', 0), FILTER_VALIDATE_INT) ?: 0;
    $draft = $id > 0 ? \App\Services\CitizenRequestService::operatorLetterDraft($id) : null;
    if (!$draft) return '<section class="data-panel interface-panel"><div class="empty-state"><b>Draft belum tersedia.</b><p>Draft dibuat otomatis setelah pengajuan disetujui dan seluruh persyaratan berkas wajib dinyatakan lengkap.</p><a class="text-link" href="' . e(url('operator/pengajuan')) . '">Pilih pengajuan</a></div></section>';
    $actions = '<button class="button button--secondary" type="button" data-print>Unduh / Cetak PDF</button>';
    if ($draft['status'] === 'draft_surat') {
        $actions .= '<form method="post" action="' . e(url('operator/pengajuan/draft?id=' . $id)) . '">' . csrf_field() . '<input type="hidden" name="pengajuan_id" value="' . $id . '"><button class="button button--primary" type="submit">Teruskan ke Kepala Desa</button></form>';
    }
    return '<section class="data-panel interface-panel draft-preview"><div class="panel-heading"><div><span class="eyebrow">PRATINJAU DRAFT · VERSI ' . (int) $draft['versi'] . '</span><h3>' . e((string) $draft['nomor_tiket']) . ' · ' . e((string) $draft['nama_pemohon']) . '</h3></div><div class="topline-actions">' . $actions . '</div></div><article class="letter-paper">' . (string) $draft['konten_html'] . '</article><p class="form-note">Periksa identitas, jenis surat, dan keperluan sebelum meneruskan draft ke Kepala Desa.</p></section>';
}

function operator_letter_types(array $interface): string
{
    try { $rows = \App\Core\Database::fetchAll('SELECT id, kode, nama, kategori, aktif FROM jenis_surat WHERE deleted_at IS NULL ORDER BY urutan, nama LIMIT 6'); } catch (\Throwable) { $rows = []; }
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">MASTER TERKENDALI</span><h3>Jenis surat tersedia</h3></div><span class="record-count">' . count($rows) . ' / 6</span></div><p class="form-note">Jenis di luar daftar ini diajukan langsung di kantor desa. Penambahan jenis baru tidak tersedia pada akun operator.</p>';
    if ($rows === []) return $body . '<div class="empty-state"><b>Jenis surat belum tersedia.</b></div></section>';
    $body .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Kode</th><th>Nama jenis surat</th><th>Kategori</th><th>Status</th></tr></thead><tbody>';
    foreach ($rows as $row) $body .= '<tr><td>' . e((string) $row['kode']) . '</td><td>' . e((string) $row['nama']) . '</td><td>' . e((string) $row['kategori']) . '</td><td>' . ((int) $row['aktif'] === 1 ? 'Aktif' : 'Nonaktif') . '</td></tr>';
    return $body . '</tbody></table></div></section>';
}

function operator_letter_templates(array $interface): string
{
    $error = flash('error');
    $success = flash('success');
    $loadError = false;
    try {
        $rows = \App\Services\CitizenRequestService::operatorLetterTemplates();
    } catch (\Throwable) {
        $rows = [];
        $loadError = true;
    }

    $requestedTypeId = filter_var(\App\Core\Request::query('jenis_surat_id', 0), FILTER_VALIDATE_INT) ?: 0;
    $selected = null;
    foreach ($rows as $row) {
        if ((int) $row['id'] === $requestedTypeId) {
            $selected = $row;
            break;
        }
    }
    if (!$selected && $rows !== []) {
        $selected = $rows[0];
    }

    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">TEMPLATE SURAT</span><h3>Atur isi surat per jenis</h3></div></div>';
    if ($error) $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>';
    if ($success) $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    if ($loadError) return $body . '<div class="alert alert--error" role="alert">Daftar template belum dapat dimuat. Pastikan database tersedia lalu muat ulang halaman.</div></section>';
    $body .= '<p class="form-note">Pilih jenis surat, lalu ubah naskahnya. Perubahan disimpan sebagai versi aktif baru dan digunakan untuk draft berikutnya; dokumen yang sudah dibuat tidak berubah.</p>';
    if ($rows === []) return $body . '<div class="empty-state"><b>Belum ada jenis surat aktif untuk dikonfigurasi.</b></div></section>';

    $body .= '<form class="table-toolbar" method="get" action="' . e(url('operator/template')) . '"><label class="field"><span>Pilih jenis surat</span><select name="jenis_surat_id" required>';
    foreach ($rows as $row) {
        $body .= '<option value="' . (int) $row['id'] . '"' . ((int) $row['id'] === (int) $selected['id'] ? ' selected' : '') . '>' . e((string) $row['kode'] . ' · ' . $row['jenis_surat']) . '</option>';
    }
    $body .= '</select></label><button class="button button--secondary" type="submit">Pilih surat</button></form>';
    $body .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Kode</th><th>Jenis surat</th><th>Template aktif</th><th>Versi</th><th></th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $editUrl = url('operator/template?jenis_surat_id=' . (int) $row['id']);
        $body .= '<tr><td>' . e((string) $row['kode']) . '</td><td>' . e((string) $row['jenis_surat']) . '</td><td>' . e((string) ($row['judul'] ?? 'Belum ada template')) . '</td><td>' . e((string) ($row['versi'] ?? '—')) . '</td><td><a class="text-link" href="' . e($editUrl) . '">Edit isi</a></td></tr>';
    }
    $body .= '</tbody></table></div>';

    $starterContent = '<article><h1>{{jenis_surat}}</h1><p>Nomor: {{kode_surat}}</p><p>Nama: {{nama}}</p><p>NIK: {{nik}}</p><p>Alamat: {{alamat}}</p><p>Keperluan: {{keperluan}}</p><p>Demikian surat ini dibuat agar dapat dipergunakan sebagaimana mestinya.</p><div class="signature"><p>Kepala Desa Sukamaju</p><p class="signature-space"></p><b>{{nama_kepala_desa}}</b></div></article>';
    $templateTitle = (string) ($selected['judul'] ?? ('Template Sistem - ' . $selected['jenis_surat']));
    $templateContent = (string) ($selected['konten_html'] ?? $starterContent);
    $body .= '<div class="panel-heading"><div><span class="eyebrow">EDITOR NASKAH</span><h3>' . e((string) $selected['jenis_surat']) . '</h3></div><span class="record-count">' . (!empty($selected['versi']) ? 'Versi ' . (int) $selected['versi'] : 'Template baru') . '</span></div>';
    $body .= '<form class="interface-form" method="post" action="' . e(url('operator/template')) . '">' . csrf_field() . '<input type="hidden" name="jenis_surat_id" value="' . (int) $selected['id'] . '"><label class="field"><span>Judul template</span><input name="judul" value="' . e($templateTitle) . '" maxlength="180" required></label><label class="field"><span>Isi surat (HTML)</span><textarea name="konten_html" rows="22" maxlength="100000" spellcheck="false" required>' . e($templateContent) . '</textarea></label><p class="form-note">Variabel dinamis yang tersedia: <code>{{jenis_surat}}</code>, <code>{{kode_surat}}</code>, <code>{{nama}}</code>, <code>{{nik}}</code>, <code>{{tempat_lahir}}</code>, <code>{{tanggal_lahir}}</code>, <code>{{jenis_kelamin}}</code>, <code>{{agama}}</code>, <code>{{pekerjaan}}</code>, <code>{{alamat}}</code>, <code>{{keperluan}}</code>, <code>{{nama_kepala_desa}}</code>, serta <code>{{field:nama_field}}</code> untuk data tambahan jenis surat. Elemen HTML naskah yang aman akan dipertahankan.</p><button class="button button--primary" type="submit">Simpan versi aktif</button></form></section>';
    return $body;
}

function operator_letter_report(array $interface): string
{
    try {
        $rows = \App\Core\Database::fetchAll("SELECT status, COUNT(*) AS jumlah FROM pengajuan_surat GROUP BY status ORDER BY status");
        $metrics = \App\Services\CitizenRequestService::operatorLetterMetrics();
    } catch (\Throwable) { $rows = []; $metrics = []; }
    $cards = [['Seluruh pengajuan', $metrics['total'] ?? 0], ['Selesai', $metrics['selesai'] ?? 0], ['Ditolak', $metrics['ditolak'] ?? 0], ['Menunggu pemeriksaan', $metrics['menunggu'] ?? 0], ['Perlu revisi', $metrics['revisi'] ?? 0]];
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">REKAPITULASI OTOMATIS</span><h3>Pelayanan surat</h3></div></div><div class="metric-grid">';
    foreach ($cards as [$label, $count]) $body .= '<article class="metric-card"><div class="metric-card__head">' . e($label) . '</div><strong>' . (int) $count . '</strong><small>Diperbarui dari status pengajuan</small></article>';
    $body .= '</div><div class="table-scroll"><table class="data-table"><thead><tr><th>Status</th><th>Jumlah</th></tr></thead><tbody>';
    foreach ($rows as $row) $body .= '<tr><td>' . e(ucfirst(str_replace('_', ' ', (string) $row['status']))) . '</td><td>' . (int) $row['jumlah'] . '</td></tr>';
    return $body . '</tbody></table></div></section>';
}

function operator_outgoing_letters(array $interface): string
{
    try { $rows = \App\Core\Database::fetchAll("SELECT p.id, p.nomor_tiket AS kode_surat, d.nomor_surat, u.nama AS nama_pemohon, js.nama AS jenis_surat, p.status, d.created_at FROM dokumen_surat d JOIN pengajuan_surat p ON p.id = d.pengajuan_id JOIN users u ON u.id = p.pemohon_user_id JOIN jenis_surat js ON js.id = p.jenis_surat_id WHERE d.status IN ('final','menunggu_ttd') ORDER BY d.created_at DESC LIMIT 100"); } catch (\Throwable) { $rows = []; }
    return interface_view_table($interface, $rows, '', 'Belum ada surat keluar yang menunggu tanda tangan atau sudah diterbitkan.');
}