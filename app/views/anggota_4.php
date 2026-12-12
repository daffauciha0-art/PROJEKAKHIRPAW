<?php
// Anggota 4 mengerjakan interface A4.1 sampai A4.10.
// Renderer ini menyusun alur pengelolaan program bansos, verifikasi, survey, penilaian, dan penyaluran.
declare(strict_types=1);

return static function (array $interface, array $catalog, ?array $user): string {
    $id = (string) $interface['id'];
    $query = trim((string) \App\Core\Request::query('q', ''));
    $body = match ($id) {
        'A4.1' => interface_view_dashboard($interface, $catalog, interface_benefit_metrics()),
        'A4.2' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada pendaftar bantuan.'),
        'A4.3' => interface_view_benefit_review($interface, $query),
        'A4.4' => interface_view_form($interface, [['program', 'Program bantuan', 'select', []], ['opsi_kriteria', 'Hasil tiap kriteria', 'textarea'], ['catatan', 'Catatan penilaian', 'textarea']], 'Skor akhir harus dihitung server dari bobot dan pilihan kriteria.'),
        'A4.5' => interface_view_form($interface, [['jadwal_at', 'Jadwal survey', 'datetime-local'], ['kondisi_rumah', 'Kondisi rumah', 'select', ['permanen', 'semi_permanen', 'tidak_permanen']], ['hasil', 'Hasil kunjungan', 'textarea'], ['rekomendasi', 'Rekomendasi', 'select', ['layak', 'tidak_layak', 'perlu_kaji_ulang']]], 'Hasil survey dicatat bersama petugas dan waktu kunjungan.'),
        'A4.6' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada program bantuan.'),
        'A4.7' => interface_view_form($interface, [['kode', 'Kode program', 'text'], ['nama', 'Nama program', 'text'], ['kuota', 'Kuota penerima', 'number'], ['buka_at', 'Mulai pendaftaran', 'datetime-local'], ['tutup_at', 'Akhir pendaftaran', 'datetime-local'], ['kriteria', 'Kriteria dan bobot', 'textarea']], 'Total bobot kriteria harus 100 sebelum program dibuka.'),
        'A4.8' => interface_view_table($interface, interface_rows($id, $query), $query, 'Ranking tersedia setelah penilaian difinalkan.'),
        'A4.9' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada sanggahan yang masuk.'),
        'A4.10' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada data penyaluran.'),
        default => throw new RuntimeException('Interface bukan milik Anggota 4.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};

function interface_benefit_metrics(): array
{
    try {
        $counts = \App\Core\Database::fetch(
            "SELECT SUM(p.status IN ('diajukan','verifikasi_berkas')) AS pendaftar_baru, SUM(p.status = 'survey') AS perlu_survey, SUM(p.status = 'penilaian') AS penilaian_final, (SELECT COUNT(*) FROM program_bansos WHERE status = 'dibuka' AND deleted_at IS NULL AND buka_at <= NOW() AND tutup_at >= NOW()) AS program_aktif FROM pendaftaran_bansos p"
        ) ?? [];
        return [
            ['Pendaftar baru', (string) (int) ($counts['pendaftar_baru'] ?? 0), 'Menunggu pemeriksaan berkas'],
            ['Perlu survey', (string) (int) ($counts['perlu_survey'] ?? 0), 'Kunjungan lapangan'],
            ['Penilaian final', (string) (int) ($counts['penilaian_final'] ?? 0), 'Siap dirangking'],
            ['Program aktif', (string) (int) ($counts['program_aktif'] ?? 0), 'Pendaftaran dibuka'],
        ];
    } catch (\Throwable) {
        return [
            ['Pendaftar baru', '—', 'Data belum dapat dimuat'],
            ['Perlu survey', '—', 'Data belum dapat dimuat'],
            ['Penilaian final', '—', 'Data belum dapat dimuat'],
            ['Program aktif', '—', 'Data belum dapat dimuat'],
        ];
    }
}

function interface_view_benefit_review(array $interface, string $query): string
{
    $applicationId = filter_var(\App\Core\Request::query('id', 0), FILTER_VALIDATE_INT) ?: 0;
    $rows = interface_rows('A4.3', $query);
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">ANTREAN VERIFIKASI</span><h3>Pendaftar yang perlu diperiksa</h3></div><span class="record-count">' . count($rows) . ' pendaftar</span></div><form class="table-toolbar" method="get" action="' . e(url('pengelola/pendaftar/verifikasi')) . '"><label class="field"><span class="sr-only">Cari pendaftar</span><input name="q" value="' . e($query) . '" placeholder="Cari tiket, nama, atau program"></label><button class="button button--secondary" type="submit">Cari</button></form>';
    if ($rows === []) {
        $body .= '<div class="empty-state"><span class="empty-state__icon">⌕</span><b>Belum ada pendaftar yang menunggu verifikasi.</b><p>Pendaftar akan muncul setelah warga mengirim formulir bansos.</p></div>';
    } else {
        $body .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Tiket</th><th>Nama pemohon</th><th>Program</th><th>Status</th><th>Berkas</th><th>Dikirim</th><th>Aksi</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $body .= '<tr><td>' . e((string) $row['tiket']) . '</td><td>' . e((string) $row['nama_pemohon']) . '</td><td>' . e((string) $row['program']) . '</td><td>' . e(ucfirst(str_replace('_', ' ', (string) $row['status']))) . '</td><td>' . e((string) $row['jumlah_berkas']) . '</td><td>' . e((string) $row['diajukan_at']) . '</td><td><a class="text-link" href="' . e(url('pengelola/pendaftar/verifikasi?id=' . (int) $row['id'])) . '">Tinjau</a></td></tr>';
        }
        $body .= '</tbody></table></div>';
    }
    $body .= '</section>';

    if ($applicationId < 1) return $body;

    try {
        $application = \App\Core\Database::fetch(
            'SELECT p.id, p.nomor_tiket, p.status, p.data_form, p.diajukan_at, p.created_at, pr.nama AS program, pr.periode_nama, u.nama AS nama_pemohon, u.nik AS user_nik, pend.nama AS nama_penduduk, pend.nik, pend.tanggal_lahir, pend.telepon, kk.no_kk, kk.alamat FROM pendaftaran_bansos p JOIN program_bansos pr ON pr.id = p.program_id JOIN users u ON u.id = p.pemohon_user_id JOIN kartu_keluarga kk ON kk.id = p.kk_id LEFT JOIN penduduk pend ON pend.id = u.penduduk_id WHERE p.id = :id',
            ['id' => $applicationId]
        );
    } catch (\Throwable) {
        $application = null;
    }
    if (!$application) {
        return $body . '<section class="data-panel interface-panel"><div class="empty-state"><b>Data pendaftar tidak ditemukan.</b><p>Periksa kembali daftar pengajuan bansos.</p></div></section>';
    }

    $formData = json_decode((string) $application['data_form'], true);
    $formData = is_array($formData) ? $formData : [];
    $displayRows = [
        'Tiket' => $application['nomor_tiket'],
        'Program' => $application['program'],
        'Status' => ucfirst(str_replace('_', ' ', (string) $application['status'])),
        'Nama pemohon' => $application['nama_pemohon'],
        'Nama pada data kependudukan' => $application['nama_penduduk'] ?? 'Belum terhubung',
        'NIK' => is_string($application['nik'] ?? null) && $application['nik'] !== '' ? substr($application['nik'], 0, 4) . '********' . substr($application['nik'], -4) : 'Tidak tersedia',
        'Nomor KK' => substr((string) $application['no_kk'], 0, 4) . '********' . substr((string) $application['no_kk'], -4),
        'Alamat KK' => $application['alamat'],
        'Tanggal lahir' => $application['tanggal_lahir'] ?? 'Tidak tersedia',
        'Telepon' => $application['telepon'] ?? 'Tidak tersedia',
        'Diajukan' => $application['diajukan_at'] ?? $application['created_at'],
    ];
    foreach ([
        'jumlah_tanggungan' => 'Jumlah tanggungan',
        'penghasilan' => 'Penghasilan per bulan',
        'kondisi_rumah' => 'Kondisi rumah',
        'alasan' => 'Alasan pengajuan',
    ] as $key => $label) {
        if (array_key_exists($key, $formData)) $displayRows[$label] = (string) $formData[$key];
    }

    $detail = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">DETAIL PENGAJUAN</span><h3>' . e((string) $application['nomor_tiket']) . '</h3></div><a class="text-link" href="' . e(url('pengelola/pendaftar/verifikasi')) . '">Tutup detail</a></div><div class="table-scroll"><table class="data-table"><tbody>';
    foreach ($displayRows as $label => $value) {
        $detail .= '<tr><th>' . e($label) . '</th><td>' . e((string) $value) . '</td></tr>';
    }
    $detail .= '</tbody></table></div>';
    try {
        $files = \App\Core\Database::fetchAll(
            'SELECT b.id, b.nama_asli, b.mime, b.ukuran_bytes, b.status_verifikasi, b.created_at, pb.nama AS persyaratan, pb.wajib FROM berkas_bansos b LEFT JOIN persyaratan_bansos pb ON pb.id = b.persyaratan_id WHERE b.pendaftaran_id = :id ORDER BY b.created_at, b.id',
            ['id' => $applicationId]
        );
        $requirements = \App\Core\Database::fetchAll(
            'SELECT pb.nama, pb.wajib, (SELECT COUNT(*) FROM berkas_bansos b WHERE b.pendaftaran_id = :id AND b.persyaratan_id = pb.id) AS jumlah_berkas FROM persyaratan_bansos pb WHERE pb.program_id = (SELECT program_id FROM pendaftaran_bansos WHERE id = :application_id) ORDER BY pb.urutan, pb.id',
            ['id' => $applicationId, 'application_id' => $applicationId]
        );
    } catch (\Throwable) {
        $files = [];
        $requirements = [];
    }
    $detail .= '<div class="panel-heading"><div><span class="eyebrow">LAMPIRAN</span><h3>Berkas persyaratan</h3></div><span class="record-count">' . count($files) . ' berkas</span></div>';
    if ($files === []) {
        $detail .= '<div class="empty-state"><b>Belum ada berkas yang diunggah.</b><p>Periksa kelengkapan dokumen sebelum memproses pendaftaran.</p></div>';
    } else {
        $detail .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Persyaratan</th><th>Nama file</th><th>Ukuran</th><th>Status</th><th>Aksi</th></tr></thead><tbody>';
        foreach ($files as $file) {
            $detail .= '<tr><td>' . e((string) ($file['persyaratan'] ?? 'Lampiran tambahan')) . (!empty($file['wajib']) ? ' (wajib)' : '') . '</td><td>' . e((string) $file['nama_asli']) . '</td><td>' . e(number_format(((int) $file['ukuran_bytes']) / 1024, 0, ',', '.')) . ' KB</td><td>' . e(ucfirst(str_replace('_', ' ', (string) $file['status_verifikasi']))) . '</td><td><a class="text-link" target="_blank" rel="noopener" href="' . e(url('pengelola/pendaftar/verifikasi?berkas=' . (int) $file['id'])) . '">Buka berkas</a></td></tr>';
        }
        $detail .= '</tbody></table></div>';
    }
    if ($requirements !== []) {
        $missing = array_filter($requirements, static fn (array $requirement): bool => !empty($requirement['wajib']) && (int) $requirement['jumlah_berkas'] === 0);
        if ($missing !== []) {
            $detail .= '<div class="alert alert--error" role="status">Berkas wajib belum lengkap: ' . e(implode(', ', array_column($missing, 'nama'))) . '.</div>';
        }
    }
    $criteria = [];
    try {
        $criteria = \App\Core\Database::fetchAll(
            'SELECT k.id, k.nama, k.bobot, k.urutan FROM kriteria_bansos k WHERE k.program_id = (SELECT program_id FROM pendaftaran_bansos WHERE id = :id) ORDER BY k.urutan, k.id',
            ['id' => $applicationId]
        );
        foreach ($criteria as &$criterion) {
            $criterion['opsi'] = \App\Core\Database::fetchAll('SELECT id, label, skor FROM opsi_kriteria_bansos WHERE kriteria_id = :id ORDER BY urutan, id', ['id' => (int) $criterion['id']]);
        }
        unset($criterion);
    } catch (\Throwable) { $criteria = []; }

    $detail .= '<div class="panel-heading"><div><span class="eyebrow">SATU KEPUTUSAN TERPADU</span><h3>Verifikasi, Survey, Penilaian & Jadwal</h3></div></div>';
    $detail .= '<form class="interface-form" method="post" action="' . e(url('pengelola/pendaftar/verifikasi?id=' . $applicationId)) . '">' . csrf_field() . '<input type="hidden" name="pendaftaran_id" value="' . $applicationId . '"><label class="field"><span>Keputusan verifikasi</span><select name="keputusan" required><option value="">Pilih keputusan</option><option value="setujui">Verifikasi, jadwalkan, nilai & kirim ke Kepala Desa</option><option value="revisi">Minta revisi berkas</option><option value="tolak">Tolak pendaftaran</option></select></label><label class="field"><span>Catatan / hasil keputusan</span><textarea name="catatan" rows="4" required></textarea></label>';
    $detail .= '<div class="panel-heading"><div><span class="eyebrow">SURVEY LAPANGAN</span><h3>Jadwal & hasil kunjungan</h3></div></div><label class="field"><span>Jadwal survey</span><input type="datetime-local" name="jadwal_at"></label><label class="field"><span>Kondisi rumah</span><select name="kondisi_rumah"><option value="">Pilih kondisi</option><option value="permanen">Permanen</option><option value="semi_permanen">Semi permanen</option><option value="tidak_permanen">Tidak permanen</option></select></label><label class="field"><span>Hasil kunjungan</span><textarea name="hasil_survey" rows="4"></textarea></label><label class="field"><span>Rekomendasi survey</span><select name="rekomendasi"><option value="">Pilih rekomendasi</option><option value="layak">Layak</option><option value="tidak_layak">Tidak layak</option><option value="perlu_kaji_ulang">Perlu kaji ulang</option></select></label>';
    if ($criteria !== []) {
        $detail .= '<div class="panel-heading"><div><span class="eyebrow">SCORING</span><h3>Matriks penilaian kriteria</h3></div></div>';
        foreach ($criteria as $criterion) {
            $detail .= '<label class="field"><span>' . e((string) $criterion['nama']) . ' · bobot ' . e((string) $criterion['bobot']) . '%</span><select name="opsi_' . (int) $criterion['id'] . '"><option value="">Pilih skor</option>';
            foreach (($criterion['opsi'] ?? []) as $option) $detail .= '<option value="' . (int) $option['id'] . '">' . e((string) $option['label']) . ' (' . e((string) $option['skor']) . ')</option>';
            $detail .= '</select></label>';
        }
    }
    $detail .= '<label class="field"><span>Passphrase tanda tangan Pengelola Bansos</span><input type="password" name="passphrase_pengelola" autocomplete="current-password"></label><p class="form-note">Untuk keputusan setujui, jadwal dan hasil survey akan ditandatangani pengelola lalu diteruskan ke Kepala Desa.</p><button class="button button--primary" type="submit">Simpan keputusan terintegrasi</button></form>';
    return $body . $detail . '</section>';
}