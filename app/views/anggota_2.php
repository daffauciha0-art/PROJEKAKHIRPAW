<?php
// Anggota 2 mengerjakan interface A2.1 sampai A2.10.
// Renderer ini menyusun katalog surat/bansos, formulir, histori, progres, dan dokumen warga.
declare(strict_types=1);

return static function (array $interface, array $catalog, ?array $user): string {
    $id = (string) $interface['id'];
    $query = trim((string) \App\Core\Request::query('q', ''));
    $userId = (int) ($user['id'] ?? 0);
    $loadRows = static function (callable $loader): array {
        try {
            return $loader();
        } catch (\Throwable) {
            return [];
        }
    };
    $body = match ($id) {
        'A2.1' => citizen_letter_catalog($interface, $loadRows),
        'A2.2' => citizen_letter_application_form($interface, $userId, ['umum']),
        'A2.3' => citizen_letter_application_form($interface, $userId, ['nikah', 'pindah']),
        'A2.4' => interface_view_letter_upload($interface, $userId, $loadRows),
        'A2.5' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada program bantuan yang dibuka.'),
        'A2.6' => interface_view_benefit_form($interface, $userId, $loadRows),
        'A2.7' => citizen_letter_history($interface, $userId, $query),
        'A2.8' => citizen_letter_tracking($interface, $userId),
        'A2.9' => citizen_benefit_tracking($interface, $userId),
        'A2.10' => citizen_issued_documents($interface, $userId),
        default => throw new RuntimeException('Interface bukan milik Anggota 2.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};

function citizen_letter_application_form(array $interface, int $userId, array $categories): string
{
    try {
        $types = array_values(array_filter(\App\Services\CitizenRequestService::letterCatalog(), static fn (array $type): bool => in_array($type['kategori'], $categories, true)));
        $members = \App\Services\CitizenRequestService::householdMembers($userId);
    } catch (\Throwable) { $types = []; $members = []; }
    $error = flash('error');
    $success = flash('success');
    $selectedCode = strtoupper(trim((string) \App\Core\Request::query('kode', '')));
    $action = ltrim((string) $interface['path'], '/');
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">FORMULIR PENGAJUAN</span><h3>' . e((string) $interface['title']) . '</h3></div></div>';
    if ($error) $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>';
    if ($success) $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    $body .= '<form class="interface-form" method="post" enctype="multipart/form-data" action="' . e(url($action)) . '" data-letter-application-form>' . csrf_field() . '<label class="field"><span>Jenis surat</span><select name="jenis_surat_id" required data-letter-type-select><option value="">Pilih jenis surat</option>';
    foreach ($types as $type) $body .= '<option value="' . (int) $type['id'] . '" data-letter-code="' . e((string) $type['kode']) . '"' . ($selectedCode !== '' && hash_equals($selectedCode, (string) $type['kode']) ? ' selected' : '') . '>' . e((string) $type['kode'] . ' · ' . $type['nama']) . '</option>';
    $body .= '</select></label><label class="field"><span>Pilih warga dalam Kartu Keluarga</span><select name="subjek_penduduk_id" required data-resident-select><option value="">Pilih anggota keluarga</option>';
    foreach ($members as $member) {
        $body .= '<option value="' . (int) $member['id'] . '" data-nama="' . e((string) $member['nama']) . '" data-nik="' . e((string) $member['nik']) . '" data-tempat-lahir="' . e((string) ($member['tempat_lahir'] ?? '')) . '" data-tanggal-lahir="' . e((string) ($member['tanggal_lahir'] ?? '')) . '" data-jenis-kelamin="' . e((string) ($member['jenis_kelamin'] ?? '')) . '" data-agama="' . e((string) ($member['agama'] ?? '')) . '" data-pekerjaan="' . e((string) ($member['pekerjaan'] ?? '')) . '" data-alamat="' . e((string) ($member['alamat'] ?? '')) . '">' . e((string) $member['nama'] . ' · ' . substr((string) $member['nik'], 0, 4) . '********' . substr((string) $member['nik'], -4)) . '</option>';
    }
    $body .= '</select></label><fieldset class="resident-details"><legend>Identitas sesuai data kependudukan</legend><div class="resident-details__grid">';
    foreach ([
        'nama' => ['Nama', 'text'],
        'nik' => ['NIK', 'text'],
        'tempat-lahir' => ['Tempat lahir', 'text'],
        'tanggal-lahir' => ['Tanggal lahir', 'date'],
        'jenis-kelamin' => ['Jenis kelamin', 'text'],
        'agama' => ['Agama', 'text'],
    ] as $key => [$label, $fieldType]) {
        $body .= '<label class="field"><span>' . e($label) . '</span><input type="' . e($fieldType) . '" data-resident-value="' . e($key) . '" readonly></label>';
    }
    $body .= '<label class="field resident-details__address"><span>Alamat</span><textarea data-resident-value="alamat" rows="2" readonly></textarea></label></div></fieldset><label class="field"><span>Pekerjaan (isi manual)</span><input type="text" name="pekerjaan" maxlength="150" required></label><label class="field"><span>Keperluan surat</span><textarea name="keperluan" rows="4" required></textarea></label><div class="letter-dynamic-fields">';
    foreach ($types as $type) {
        if ($type['fields'] === []) continue;
        $body .= '<fieldset class="letter-fields" data-letter-fields="' . (int) $type['id'] . '" disabled><legend>Data ' . e((string) $type['nama']) . '</legend>';
        foreach ($type['fields'] as $field) {
            if (!is_array($field) || !isset($field['name'], $field['label'])) continue;
            $fieldName = (string) $field['name'];
            $fieldType = in_array($field['type'] ?? 'text', ['text', 'number', 'date', 'email', 'tel', 'textarea'], true) ? (string) ($field['type'] ?? 'text') : 'text';
            $required = !empty($field['required']) ? ' required' : '';
            $body .= '<label class="field"><span>' . e((string) $field['label']) . ($required !== '' ? ' (wajib)' : '') . '</span>';
            $body .= $fieldType === 'textarea'
                ? '<textarea name="' . e($fieldName) . '" rows="3"' . $required . '></textarea>'
                : '<input type="' . e($fieldType) . '" name="' . e($fieldName) . '"' . ($fieldType === 'number' ? ' min="0" step="any"' : '') . $required . '>';
            $body .= '</label>';
        }
        $body .= '</fieldset>';
    }
    $body .= '</div><fieldset class="letter-requirement-groups"><legend>Persyaratan berkas</legend>';
    foreach ($types as $type) {
        $requirements = \App\Services\CitizenRequestService::letterTypeRequirements((int) $type['id']);
        $body .= '<fieldset class="letter-requirements" data-letter-requirements="' . (int) $type['id'] . '" disabled><legend>' . e((string) $type['nama']) . '</legend>';
        if ($requirements === []) $body .= '<p class="form-note">Tidak ada lampiran tambahan untuk layanan ini.</p>';
        foreach ($requirements as $requirement) {
            $required = !empty($requirement['wajib']);
            $body .= '<label class="field"><span>' . e((string) $requirement['nama']) . ($required ? ' (wajib)' : ' (opsional)') . '</span><input type="file" name="berkas_' . (int) $requirement['id'] . '" accept=".pdf,.jpg,.jpeg,.png"' . ($required ? ' required' : '') . '></label>';
        }
        $body .= '</fieldset>';
    }
    $body .= '</fieldset><p class="form-note">Isian dan persyaratan berubah mengikuti jenis surat. Setelah data lengkap, pengajuan diproses operator dan hasil akhirnya tersedia sebagai PDF setelah ditandatangani Kepala Desa.</p><button class="button button--primary" type="submit">Kirim pengajuan</button></form></section>';
    return $body;
}

function citizen_letter_catalog(array $interface, callable $loadRows): string
{
    $types = $loadRows(static fn (): array => \App\Services\CitizenRequestService::letterCatalog());
    $programs = $loadRows(static fn (): array => \App\Services\CitizenRequestService::openPrograms());
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">KATALOG LAYANAN</span><h3>Jenis surat tersedia</h3></div><span class="record-count">' . count($types) . ' / 6</span></div><p class="form-note">Pengajuan di luar enam layanan katalog dilakukan langsung di kantor desa.</p>';
    $body .= '<div class="interface-links">';
    foreach ($types as $type) {
        $path = in_array($type['kategori'], ['nikah', 'pindah'], true) ? 'warga/surat/ajukan-khusus' : 'warga/surat/ajukan-umum';
        $body .= '<a class="interface-link" href="' . e(url($path . '?kode=' . rawurlencode((string) $type['kode']))) . '"><span class="interface-link__id">' . e((string) $type['kode']) . '</span><span><b>' . e((string) $type['nama']) . '</b><small>' . e(ucfirst((string) $type['kategori'])) . ' · persyaratan mengikuti jenis layanan</small></span><span aria-hidden="true">→</span></a>';
    }
    $body .= '</div><div class="panel-heading"><div><span class="eyebrow">BANTUAN SOSIAL</span><h3>Program bansos yang dibuka</h3></div></div>';
    if ($programs === []) return $body . '<p class="form-note">Belum ada program bansos yang sedang dibuka.</p></section>';
    $body .= '<div class="interface-links">';
    foreach ($programs as $program) $body .= '<a class="interface-link" href="' . e(url('warga/bansos/daftar')) . '"><span class="interface-link__id">BS</span><span><b>' . e((string) $program['nama']) . '</b><small>Program bantuan sosial · daftar sekarang</small></span><span aria-hidden="true">→</span></a>';
    return $body . '</div></section>';
}

function citizen_letter_history(array $interface, int $userId, string $query): string
{
    $period = (string) \App\Core\Request::query('periode', 'semua');
    $status = (string) \App\Core\Request::query('status', '');
    try { $rows = \App\Services\CitizenRequestService::citizenLetterRows($userId, $query, $period, $status); } catch (\Throwable) { $rows = []; }
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">HISTORI LAYANAN</span><h3>Histori Pengajuan Saya</h3></div><span class="record-count">' . count($rows) . ' pengajuan</span></div><p class="form-note">Alur surat dan bansos tersedia pada detail setiap pengajuan.</p><form class="table-toolbar" method="get" action="' . e(url('warga/pengajuan')) . '"><label class="field"><span class="sr-only">Cari pengajuan</span><input name="q" value="' . e($query) . '" placeholder="Cari kode atau jenis layanan"></label><label class="field"><span class="sr-only">Periode</span><select name="periode"><option value="semua"' . ($period === 'semua' ? ' selected' : '') . '>Semua waktu</option><option value="minggu"' . ($period === 'minggu' ? ' selected' : '') . '>7 hari terakhir</option><option value="bulan"' . ($period === 'bulan' ? ' selected' : '') . '>1 bulan terakhir</option></select></label><label class="field"><span class="sr-only">Status</span><select name="status"><option value="">Semua status</option>';
    foreach (['draft','diajukan','verifikasi','verifikasi_berkas','perlu_revisi','ditolak','draft_surat','menunggu_ttd','ditandatangani','selesai','survey','penilaian','menunggu_penetapan','layak_ditetapkan','tidak_layak','ditetapkan','disalurkan','dibatalkan'] as $option) $body .= '<option value="' . e($option) . '"' . ($status === $option ? ' selected' : '') . '>' . e(ucfirst(str_replace('_', ' ', $option))) . '</option>';
    $body .= '</select></label><button class="button button--secondary" type="submit">Terapkan</button></form>';
    if ($rows === []) return $body . '<div class="empty-state"><b>Belum ada pengajuan pada filter ini.</b><p>Ubah periode atau status, atau buat pengajuan layanan baru.</p></div></section>';
    $body .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Kode pengajuan</th><th>Layanan</th><th>Tanggal dibuat</th><th>Status</th><th>Alur / tindakan</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $isBenefit = ($row['jenis_layanan'] ?? '') === 'bansos';
        $trackingUrl = $isBenefit ? 'warga/bansos/tracking?id=' : 'warga/surat/tracking?id=';
        $fixUrl = $isBenefit ? 'warga/bansos/daftar?id=' : 'warga/pengajuan/berkas?id=';
        $body .= '<tr><td>' . e((string) $row['nomor_tiket']) . '</td><td><span class="status status--info">' . e(strtoupper((string) $row['jenis_layanan'])) . '</span><br>' . e((string) $row['jenis_surat']) . '</td><td>' . e((string) $row['created_at']) . '</td><td>' . e(ucfirst(str_replace('_', ' ', (string) $row['status']))) . '</td><td><a class="text-link" href="' . e(url($trackingUrl . (int) $row['id'])) . '">Lihat alur</a>';
        if (in_array($row['status'], ['draft', 'perlu_revisi'], true)) $body .= '<br><a class="text-link" href="' . e(url($fixUrl . (int) $row['id'])) . '">' . ($row['status'] === 'perlu_revisi' ? 'Perbaiki / lengkapi berkas' : 'Lengkapi berkas') . '</a>';
        $body .= '</td></tr>';
    }
    return $body . '</tbody></table></div></section>';
}

function citizen_letter_tracking(array $interface, int $userId): string
{
    $requestId = filter_var(\App\Core\Request::query('id', 0), FILTER_VALIDATE_INT) ?: 0;
    try { $request = $requestId > 0 ? \App\Services\CitizenRequestService::citizenLetterTracking($userId, $requestId) : null; } catch (\Throwable) { $request = null; }
    if (!$request) return '<section class="data-panel interface-panel"><div class="empty-state"><b>Pengajuan tidak ditemukan pada akun Anda.</b><a class="text-link" href="' . e(url('warga/pengajuan')) . '">Kembali ke histori</a></div></section>';
    $stages = [
        'draft' => ['Lengkapi formulir dan berkas', 'Pilih jenis surat, isi keperluan, dan unggah persyaratan yang diminta.'],
        'diajukan' => ['Menunggu pemeriksaan operator', 'Pengajuan terkirim; operator memeriksa identitas dan kelengkapan berkas.'],
        'verifikasi' => ['Pemeriksaan berkas', 'Operator sedang mencocokkan data pemohon dan dokumen.'],
        'perlu_revisi' => ['Perbaiki berkas', 'Baca catatan operator, perbarui dokumen, lalu kirim kembali.'],
        'draft_surat' => ['Draft surat dibuat', 'Sistem menyusun draft berdasarkan data pengajuan untuk diperiksa operator.'],
        'menunggu_ttd' => ['Menunggu tanda tangan kepala desa', 'Draft telah diteruskan untuk proses tanda tangan.'],
        'ditandatangani' => ['Surat ditandatangani', 'Dokumen digital siap diproses sebagai layanan selesai.'],
        'selesai' => ['Layanan selesai', 'Surat tersedia pada menu Dokumen Surat Digital.'],
        'ditolak' => ['Pengajuan ditolak', 'Periksa keterangan petugas untuk mengetahui alasan keputusan.'],
    ];
    $status = (string) $request['status'];
    $active = array_search($status, array_keys($stages), true);
    if ($active === false) $active = 0;
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">PROGRES PENGAJUAN</span><h3>' . e((string) $request['nomor_tiket']) . '</h3></div><span class="record-count">' . e(ucfirst(str_replace('_', ' ', $status))) . '</span></div><p><b>' . e((string) $request['jenis_surat']) . '</b> · ' . e((string) $request['kode']) . '</p><ol class="progress-list">';
    $index = 0;
    foreach ($stages as $stageStatus => [$title, $description]) {
        $state = $stageStatus === $status ? 'is-current' : ($index < $active ? 'is-complete' : '');
        $body .= '<li class="progress-list__item ' . $state . '"><span class="progress-list__marker">' . ($index + 1) . '</span><div><b>' . e($title) . '</b><p>' . e($description) . '</p></div></li>';
        $index++;
    }
    $body .= '</ol>';
    if (!empty($request['catatan_petugas'])) $body .= '<div class="alert alert--' . ($status === 'ditolak' ? 'error' : 'success') . '" role="status"><b>Catatan operator</b><br>' . e((string) $request['catatan_petugas']) . '</div>';
    if ($request['persyaratan'] !== []) {
        $body .= '<div class="panel-heading"><div><span class="eyebrow">BERKAS PERSYARATAN</span><h3>Status kelengkapan</h3></div></div><ul class="requirement-list">';
        foreach ($request['persyaratan'] as $requirement) {
            $uploaded = (int) $requirement['jumlah_berkas'] > 0;
            $body .= '<li><b>' . e((string) $requirement['nama']) . '</b> · ' . e($uploaded ? 'sudah diunggah' : 'belum diunggah') . (!empty($requirement['wajib']) ? ' · wajib' : ' · opsional') . (!empty($requirement['berkas_terakhir']) ? '<br>' . e((string) $requirement['berkas_terakhir']) : '') . '</li>';
        }
        $body .= '</ul>';
    }
    if (!empty($request['survey'])) {
        $survey = $request['survey'];
        $body .= '<div class="panel-heading"><div><span class="eyebrow">JADWAL SURVEY</span><h3>Informasi kunjungan lapangan</h3></div></div><div class="table-scroll"><table class="data-table"><tbody><tr><th>Jadwal</th><td>' . e((string) $survey['jadwal_at']) . '</td></tr><tr><th>Kondisi rumah</th><td>' . e(ucfirst(str_replace('_', ' ', (string) ($survey['kondisi_rumah'] ?? '')))) . '</td></tr><tr><th>Hasil survey</th><td>' . e((string) ($survey['hasil_ringkasan'] ?? '')) . '</td></tr><tr><th>Rekomendasi</th><td>' . e(ucfirst(str_replace('_', ' ', (string) ($survey['rekomendasi'] ?? '')))) . '</td></tr></tbody></table></div>';
    }
    if (!empty($request['penilaian'])) {
        $assessment = $request['penilaian'];
        $body .= '<div class="alert alert--success" role="status"><b>Hasil penilaian: ' . e(ucfirst(str_replace('_', ' ', (string) $assessment['hasil']))) . '</b><br>Skor akhir: ' . e(number_format((float) $assessment['total_skor'], 2, ',', '.')) . '</div>';
    }
    if (!empty($request['dokumen'])) {
        $document = $request['dokumen'];
        $body .= '<section class="draft-preview"><div class="panel-heading"><div><span class="eyebrow">DOKUMEN BANSOS TERTANDATANGAN</span><h3>' . e((string) ($document['nomor_sk'] ?? 'Menunggu nomor surat')) . '</h3></div><button class="button button--primary" type="button" data-print>Unduh / Cetak PDF</button></div><article class="letter-paper">' . (string) $document['konten_html'] . '</article></section>';
    }
    return $body . '<br><a class="text-link" href="' . e(url('warga/pengajuan')) . '">Kembali ke histori</a></section>';
}

function citizen_benefit_tracking(array $interface, int $userId): string
{
    $applicationId = filter_var(\App\Core\Request::query('id', 0), FILTER_VALIDATE_INT) ?: 0;
    try { $application = $applicationId > 0 ? \App\Services\CitizenRequestService::citizenBenefitTracking($userId, $applicationId) : null; } catch (\Throwable) { $application = null; }
    if (!$application) return '<section class="data-panel interface-panel"><div class="empty-state"><b>Pendaftaran bansos tidak ditemukan pada akun Anda.</b><a class="text-link" href="' . e(url('warga/pengajuan')) . '">Kembali ke histori</a></div></section>';
    $stages = [
        'draft' => ['Lengkapi formulir dan berkas', 'Lengkapi data dan persyaratan pada pendaftaran ini.'],
        'diajukan' => ['Menunggu pemeriksaan', 'Pendaftaran dikirim dan menunggu pemeriksaan pengelola bansos.'],
        'verifikasi_berkas' => ['Verifikasi berkas', 'Pengelola sedang memeriksa dokumen persyaratan.'],
        'perlu_revisi' => ['Perbaiki berkas', 'Perbaiki dokumen sesuai catatan pengelola, lalu kirim ulang untuk ditinjau.'],
        'survey' => ['Survey lapangan', 'Pengelola melakukan atau menjadwalkan pemeriksaan lapangan.'],
        'penilaian' => ['Penilaian', 'Data sedang dinilai berdasarkan kriteria program.'],
        'menunggu_penetapan' => ['Menunggu penetapan', 'Hasil penilaian menunggu keputusan.'],
        'layak_ditetapkan' => ['Layak ditetapkan', 'Pendaftaran memenuhi kriteria dan menunggu penetapan final.'],
        'ditetapkan' => ['Ditetapkan', 'Penerima bantuan sudah ditetapkan.'],
        'disalurkan' => ['Bantuan disalurkan', 'Penyaluran bantuan telah dicatat.'],
        'selesai' => ['Proses selesai', 'Siklus bantuan telah selesai.'],
        'ditolak' => ['Pendaftaran ditolak', 'Periksa catatan pengelola untuk alasan keputusan.'],
        'tidak_layak' => ['Tidak memenuhi kriteria', 'Periksa hasil dan catatan pengelola.'],
        'dibatalkan' => ['Pendaftaran dibatalkan', 'Pendaftaran ini tidak lagi diproses.'],
    ];
    $status = (string) $application['status'];
    $active = array_search($status, array_keys($stages), true);
    if ($active === false) $active = 0;
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">PROGRES PENDAFTARAN BANSOS</span><h3>' . e((string) $application['nomor_tiket']) . '</h3></div><span class="record-count">' . e(ucfirst(str_replace('_', ' ', $status))) . '</span></div><p><b>' . e((string) $application['program']) . '</b></p><ol class="progress-list">';
    $index = 0;
    foreach ($stages as $stageStatus => [$title, $description]) {
        $state = $stageStatus === $status ? 'is-current' : ($index < $active ? 'is-complete' : '');
        $body .= '<li class="progress-list__item ' . $state . '"><span class="progress-list__marker">' . ($index + 1) . '</span><div><b>' . e($title) . '</b><p>' . e($description) . '</p></div></li>';
        $index++;
    }
    $body .= '</ol>';
    if (!empty($application['catatan_petugas'])) $body .= '<div class="alert alert--' . (in_array($status, ['ditolak', 'tidak_layak'], true) ? 'error' : 'success') . '" role="status"><b>Catatan pengelola</b><br>' . e((string) $application['catatan_petugas']) . '</div>';
    if ($application['persyaratan'] !== []) {
        $body .= '<div class="panel-heading"><div><span class="eyebrow">BERKAS PERSYARATAN</span><h3>Status kelengkapan</h3></div></div><ul class="requirement-list">';
        foreach ($application['persyaratan'] as $requirement) {
            $uploaded = (int) $requirement['jumlah_berkas'] > 0;
            $body .= '<li><b>' . e((string) $requirement['nama']) . '</b> · ' . e($uploaded ? 'sudah diunggah' : 'belum diunggah') . (!empty($requirement['wajib']) ? ' · wajib' : ' · opsional') . (!empty($requirement['berkas_terakhir']) ? '<br>' . e((string) $requirement['berkas_terakhir']) : '') . '</li>';
        }
        $body .= '</ul>';
    }
    if (!empty($application['survey'])) {
        $survey = $application['survey'];
        $body .= '<div class="panel-heading"><div><span class="eyebrow">JADWAL SURVEY</span><h3>Informasi kunjungan lapangan</h3></div></div><div class="table-scroll"><table class="data-table"><tbody><tr><th>Jadwal</th><td>' . e((string) $survey['jadwal_at']) . '</td></tr><tr><th>Kondisi rumah</th><td>' . e(ucfirst(str_replace('_', ' ', (string) ($survey['kondisi_rumah'] ?? '')))) . '</td></tr><tr><th>Hasil survey</th><td>' . e((string) ($survey['hasil_ringkasan'] ?? '')) . '</td></tr><tr><th>Rekomendasi</th><td>' . e(ucfirst(str_replace('_', ' ', (string) ($survey['rekomendasi'] ?? '')))) . '</td></tr></tbody></table></div>';
    }
    if (!empty($application['penilaian'])) {
        $assessment = $application['penilaian'];
        $body .= '<div class="alert alert--success" role="status"><b>Hasil penilaian: ' . e(ucfirst(str_replace('_', ' ', (string) $assessment['hasil']))) . '</b><br>Skor akhir: ' . e(number_format((float) $assessment['total_skor'], 2, ',', '.')) . '</div>';
    }
    if (!empty($application['dokumen'])) {
        $document = $application['dokumen'];
        $body .= '<section class="draft-preview"><div class="panel-heading"><div><span class="eyebrow">DOKUMEN BANSOS TERTANDATANGAN</span><h3>' . e((string) ($document['nomor_sk'] ?? 'Menunggu nomor surat')) . '</h3></div><button class="button button--primary" type="button" data-print>Unduh / Cetak PDF</button></div><article class="letter-paper">' . (string) $document['konten_html'] . '</article></section>';
    }
    if ($status === 'perlu_revisi' || $status === 'draft') $body .= '<a class="button button--primary" href="' . e(url('warga/bansos/daftar?id=' . (int) $application['id'])) . '">' . ($status === 'perlu_revisi' ? 'Perbaiki / lengkapi berkas' : 'Lengkapi berkas') . '</a>';
    return $body . '<br><a class="text-link" href="' . e(url('warga/pengajuan')) . '">Kembali ke histori</a></section>';
}

function citizen_issued_documents(array $interface, int $userId): string
{
    $requestId = filter_var(\App\Core\Request::query('id', 0), FILTER_VALIDATE_INT) ?: 0;
    $documentType = (string) \App\Core\Request::query('jenis', 'surat');
    if ($requestId > 0) {
        if ($documentType === 'bansos') {
            try { $document = \App\Services\CitizenRequestService::citizenIssuedBenefit($userId, $requestId); } catch (\Throwable) { $document = null; }
        } else {
            try { $document = \App\Services\CitizenRequestService::citizenIssuedLetter($userId, $requestId); } catch (\Throwable) { $document = null; }
        }
        if (!$document) return '<section class="data-panel interface-panel"><div class="empty-state"><b>Dokumen final tidak ditemukan atau belum ditandatangani.</b><a class="text-link" href="' . e(url('warga/surat/dokumen')) . '">Kembali ke daftar dokumen</a></div></section>';
        $eyebrow = $documentType === 'bansos' ? 'SK BANSOS · TERVERIFIKASI' : 'SURAT DIGITAL · TERVERIFIKASI';
        return '<section class="data-panel interface-panel draft-preview"><div class="panel-heading"><div><span class="eyebrow">' . $eyebrow . '</span><h3>' . e((string) $document['nomor_surat']) . '</h3><small>Kode pengajuan ' . e((string) $document['nomor_tiket']) . ' · ' . e((string) $document['ditandatangani_at']) . '</small></div><button class="button button--primary" type="button" data-print>Unduh / Cetak PDF</button></div><article class="letter-paper">' . (string) $document['konten_html'] . '</article><p class="form-note">Pilih “Simpan sebagai PDF” pada dialog cetak. Kode verifikasi: ' . e((string) $document['verify_token']) . '</p></section>';
    }

    $rows = [];
    try {
        foreach (\App\Services\CitizenRequestService::citizenIssuedLetters($userId) as $row) {
            $row['jenis_dokumen'] = 'surat';
            $rows[] = $row;
        }
        foreach (\App\Services\CitizenRequestService::citizenIssuedBenefits($userId) as $row) {
            $row['jenis_dokumen'] = 'bansos';
            $row['nomor_surat'] = $row['nomor_sk'];
            $row['jenis_surat'] = 'SK Bansos · ' . $row['jenis_surat'];
            $rows[] = $row;
        }
        usort($rows, static fn(array $a, array $b): int => strcmp((string) $b['ditandatangani_at'], (string) $a['ditandatangani_at']));
    } catch (\Throwable) { $rows = []; }

    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">DOKUMEN DIGITAL</span><h3>Surat yang telah diterbitkan</h3></div><span class="record-count">' . count($rows) . ' dokumen</span></div>';
    if ($rows === []) return $body . '<div class="empty-state"><b>Belum ada surat atau SK bansos digital.</b><p>Dokumen muncul di sini setelah ditandatangani Kepala Desa.</p></div></section>';
    $body .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Nomor surat</th><th>Kode pengajuan</th><th>Jenis surat</th><th>Ditandatangani</th><th></th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $detailUrl = $row['jenis_dokumen'] === 'bansos'
            ? 'warga/surat/dokumen?jenis=bansos&id=' . (int) $row['id']
            : 'warga/surat/dokumen?id=' . (int) $row['id'];
        $body .= '<tr><td>' . e((string) $row['nomor_surat']) . '</td><td>' . e((string) $row['nomor_tiket']) . '</td><td>' . e((string) $row['jenis_surat']) . '</td><td>' . e((string) $row['ditandatangani_at']) . '</td><td><a class="text-link" href="' . e(url($detailUrl)) . '">Buka surat</a></td></tr>';
    }
    return $body . '</tbody></table></div></section>';
}

function interface_view_letter_upload(array $interface, int $userId, callable $loadRows): string
{
    $requestId = filter_var(\App\Core\Request::query('id', 0), FILTER_VALIDATE_INT) ?: 0;
    $drafts = $loadRows(static fn (): array => \App\Services\CitizenRequestService::letterDrafts($userId));
    $error = flash('error');
    $success = flash('success');
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">PERSYARATAN</span><h3>' . e((string) $interface['title']) . '</h3></div></div>';
    if ($error) $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>';
    if ($success) $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    if ($requestId < 1) {
        $body .= '<p class="form-note">Pilih draft pengajuan milik Anda untuk mengunggah berkas.</p><div class="interface-links">';
        foreach ($drafts as $draft) {
            $body .= '<a class="interface-link" href="' . e(url('warga/pengajuan/berkas?id=' . (int) $draft['id'])) . '"><span class="interface-link__id">' . e((string) $draft['nomor_tiket']) . '</span><span><b>' . e(ucfirst(str_replace('_', ' ', (string) $draft['status']))) . '</b><small>Lanjutkan pengajuan surat</small></span><span aria-hidden="true">→</span></a>';
        }
        if ($drafts === []) $body .= '<div class="empty-state"><b>Belum ada draft surat.</b><p>Buat draft dari Form Pengajuan Surat Umum atau Form Nikah / Pindah.</p></div>';
        return $body . '</div></section>';
    }
    $isEditable = false;
    foreach ($drafts as $draft) {
        if ((int) $draft['id'] === $requestId) {
            $isEditable = true;
            break;
        }
    }
    if (!$isEditable) {
        $body .= '<div class="empty-state"><b>Draft tidak ditemukan atau sudah dikirim.</b><p>Pengajuan yang sudah dikirim tidak dapat diubah dari halaman unggah.</p><a class="text-link" href="' . e(url('warga/pengajuan/berkas')) . '">Kembali ke daftar draft</a></div>';
        return $body . '</section>';
    }
    $requirements = $loadRows(static fn (): array => \App\Services\CitizenRequestService::letterRequirements($userId, $requestId));
    $letter = $loadRows(static fn (): ?array => \App\Services\CitizenRequestService::citizenLetterTracking($userId, $requestId));
    if (($letter['status'] ?? '') === 'perlu_revisi') {
        $body .= '<div class="alert alert--warning" role="status"><b>Perlu perbaikan</b><br>' . e((string) ($letter['catatan_petugas'] ?? 'Perbarui berkas sesuai catatan operator.')) . '</div>';
    }
    $body .= '<p class="form-note">Perbaiki atau lengkapi berkas pada pengajuan yang sama. Setelah dikirim ulang, pengajuan langsung kembali ke antrean operator. Format berkas PDF, JPG, atau PNG.</p>';
    if ($letter && $letter['persyaratan'] !== []) {
        $body .= '<ul class="requirement-list">';
        foreach ($letter['persyaratan'] as $requirement) {
            $uploaded = (int) $requirement['jumlah_berkas'] > 0;
            $body .= '<li><b>' . e((string) $requirement['nama']) . '</b> · ' . e($uploaded ? 'sudah diunggah' : 'belum diunggah') . (!empty($requirement['wajib']) ? ' · wajib' : ' · opsional') . (!empty($requirement['berkas_terakhir']) ? '<br>' . e((string) $requirement['berkas_terakhir']) : '') . '</li>';
        }
        $body .= '</ul>';
    }
    if ($requirements !== []) {
        $body .= '<form class="interface-form" method="post" enctype="multipart/form-data" action="' . e(url('warga/pengajuan/berkas')) . '">' . csrf_field() . '<input type="hidden" name="pengajuan_id" value="' . e((string) $requestId) . '"><input type="hidden" name="aksi" value="unggah"><label class="field"><span>Persyaratan</span><select name="persyaratan_id" required><option value="">Pilih persyaratan</option>';
        foreach ($requirements as $requirement) {
            $uploaded = (int) ($requirement['jumlah_berkas'] ?? 0) > 0;
            $label = (string) $requirement['nama'] . (!empty($requirement['wajib']) ? ' (wajib)' : ' (opsional)') . ($uploaded ? ' · sudah diunggah, unggah ulang untuk memperbaiki' : ' · belum diunggah');
            $body .= '<option value="' . e((string) $requirement['id']) . '">' . e($label) . '</option>';
        }
        $body .= '</select></label><label class="field"><span>Berkas persyaratan</span><input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png" required></label><button class="button button--primary" type="submit">Unggah berkas</button></form>';
    } else {
        $body .= '<p class="form-note">Tidak ada persyaratan berkas khusus untuk draft ini.</p>';
    }
    $submitLabel = ($letter['status'] ?? '') === 'perlu_revisi' ? 'Kirim ulang ke operator untuk ditinjau' : 'Kirim pengajuan';
    $body .= '<form class="interface-form" method="post" action="' . e(url('warga/pengajuan/berkas')) . '">' . csrf_field() . '<input type="hidden" name="pengajuan_id" value="' . e((string) $requestId) . '"><input type="hidden" name="aksi" value="kirim"><button class="button button--primary" type="submit">' . e($submitLabel) . '</button></form>';
    return $body . '</section>';
}

function interface_view_benefit_form(array $interface, int $userId, callable $loadRows): string
{
    $applicationId = filter_var(\App\Core\Request::query('id', 0), FILTER_VALIDATE_INT) ?: 0;
    if ($applicationId < 1) {
        return interface_view_form($interface, [
            ['program_id', 'Program bantuan', 'select', array_map(static fn (array $row): array => ['value' => $row['id'], 'label' => $row['nama']], $loadRows(static fn (): array => \App\Services\CitizenRequestService::openPrograms())), true],
            ['jumlah_tanggungan', 'Jumlah anggota keluarga yang ditanggung', 'number', [], true],
            ['penghasilan', 'Penghasilan keluarga per bulan (rupiah)', 'number', [], true],
            ['kondisi_rumah', 'Kondisi rumah', 'textarea', [], true],
            ['alasan', 'Alasan pengajuan', 'textarea', [], true],
        ], 'Satu Kartu Keluarga hanya dapat mengajukan satu kali untuk setiap program yang sedang dibuka. Setelah disimpan, unggah persyaratan program sebelum mengirim.', 'Simpan dan lanjut persyaratan');
    }
    $drafts = $loadRows(static fn (): array => \App\Services\CitizenRequestService::benefitDrafts($userId));
    $isEditable = false;
    foreach ($drafts as $draft) {
        if ((int) $draft['id'] === $applicationId) {
            $isEditable = true;
            break;
        }
    }
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">PERSYARATAN</span><h3>' . e((string) $interface['title']) . '</h3></div></div>';
    $error = flash('error');
    $success = flash('success');
    if ($error) $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>';
    if ($success) $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    if (!$isEditable) {
        $body .= '<div class="empty-state"><b>Draft tidak ditemukan atau sudah dikirim.</b><p>Pendaftaran yang sudah dikirim tidak dapat diubah dari halaman ini.</p><a class="text-link" href="' . e(url('warga/bansos/daftar')) . '">Buat pendaftaran baru</a></div>';
        return $body . '</section>';
    }
    $requirements = $loadRows(static fn (): array => \App\Services\CitizenRequestService::benefitRequirements($userId, $applicationId));
    $application = $loadRows(static fn (): ?array => \App\Services\CitizenRequestService::citizenBenefitTracking($userId, $applicationId));
    if (($application['status'] ?? '') === 'perlu_revisi') {
        $body .= '<div class="alert alert--warning" role="status"><b>Perlu perbaikan</b><br>' . e((string) ($application['catatan_petugas'] ?? 'Perbarui berkas sesuai catatan pengelola.')) . '</div>';
    }
    if ($requirements !== []) {
        $body .= '<p class="form-note">Perbaiki atau lengkapi berkas pada pendaftaran yang sama. Setelah dikirim ulang, pendaftaran kembali ke antrean pengelola.</p><form class="interface-form" method="post" enctype="multipart/form-data" action="' . e(url('warga/bansos/daftar')) . '">' . csrf_field() . '<input type="hidden" name="pendaftaran_id" value="' . e((string) $applicationId) . '"><input type="hidden" name="aksi" value="unggah"><label class="field"><span>Persyaratan</span><select name="persyaratan_id" required><option value="">Pilih persyaratan</option>';
        foreach ($requirements as $requirement) {
            $label = (string) $requirement['nama'] . (!empty($requirement['wajib']) ? ' (wajib)' : ' (opsional)');
            if ((int) $requirement['jumlah_berkas'] > 0) $label .= ' · sudah diunggah';
            $body .= '<option value="' . e((string) $requirement['id']) . '">' . e($label) . '</option>';
        }
        $body .= '</select></label><label class="field"><span>Berkas persyaratan</span><input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png" required></label><button class="button button--primary" type="submit">Unggah berkas</button></form>';
    } else {
        $body .= '<p class="form-note">Program ini tidak meminta berkas tambahan.</p>';
    }
    $submitLabel = ($application['status'] ?? '') === 'perlu_revisi' ? 'Kirim ulang ke pengelola untuk ditinjau' : 'Kirim pendaftaran';
    $body .= '<form class="interface-form" method="post" action="' . e(url('warga/bansos/daftar')) . '">' . csrf_field() . '<input type="hidden" name="pendaftaran_id" value="' . e((string) $applicationId) . '"><input type="hidden" name="aksi" value="kirim"><button class="button button--primary" type="submit">' . e($submitLabel) . '</button></form>';
    return $body . '</section>';
}