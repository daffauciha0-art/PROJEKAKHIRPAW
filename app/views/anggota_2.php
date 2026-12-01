<?php
// Anggota 2 mengerjakan interface A2.1 sampai A2.10.
// Renderer ini menyusun katalog surat/bansos, formulir, histori, tracking, dan dokumen warga.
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
        'A2.1' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada jenis surat yang aktif.'),
        'A2.2' => interface_view_form($interface, [
            ['jenis_surat_id', 'Jenis surat', 'select', array_map(static fn (array $row): array => ['value' => $row['id'], 'label' => $row['nama']], $loadRows(static fn (): array => \App\Services\CitizenRequestService::letterTypes('umum'))), true],
            ['subjek_penduduk_id', 'Nama warga dalam surat', 'select', array_map(static fn (array $row): array => ['value' => $row['id'], 'label' => $row['nama'] . ' · ' . substr($row['nik'], 0, 4) . '********' . substr($row['nik'], -4)], $loadRows(static fn (): array => \App\Services\CitizenRequestService::householdMembers($userId))), true],
            ['keperluan', 'Keperluan surat', 'textarea', [], true],
        ], 'Draft akan tersimpan atas nama akun Anda. Setelah tersimpan, lanjutkan dengan mengunggah persyaratan.', 'Simpan dan lanjut unggah'),
        'A2.3' => interface_view_form($interface, [
            ['jenis_surat_id', 'Jenis surat nikah atau pindah', 'select', array_map(static fn (array $row): array => ['value' => $row['id'], 'label' => ucfirst($row['kategori']) . ' · ' . $row['nama']], array_merge($loadRows(static fn (): array => \App\Services\CitizenRequestService::letterTypes('nikah')), $loadRows(static fn (): array => \App\Services\CitizenRequestService::letterTypes('pindah')))), true],
            ['subjek_penduduk_id', 'Nama warga dalam surat', 'select', array_map(static fn (array $row): array => ['value' => $row['id'], 'label' => $row['nama'] . ' · ' . substr($row['nik'], 0, 4) . '********' . substr($row['nik'], -4)], $loadRows(static fn (): array => \App\Services\CitizenRequestService::householdMembers($userId))), true],
            ['nama_pasangan', 'Nama calon pasangan (surat nikah)', 'text'],
            ['alamat_tujuan', 'Alamat tujuan (surat pindah)', 'textarea'],
            ['keperluan', 'Keperluan surat', 'textarea', [], true],
            ['catatan', 'Catatan tambahan', 'textarea'],
        ], 'Data subjek dibatasi pada anggota Kartu Keluarga Anda. Isian khusus divalidasi menurut jenis surat.', 'Simpan dan lanjut unggah'),
        'A2.4' => interface_view_letter_upload($interface, $userId, $loadRows),
        'A2.5' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada program bantuan yang dibuka.'),
        'A2.6' => interface_view_benefit_form($interface, $userId, $loadRows),
        'A2.7' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada pengajuan pada akun ini.'),
        'A2.8' => interface_view_detail($interface, 'Pilih pengajuan surat untuk melihat tahapan dan catatan petugas.'),
        'A2.9' => interface_view_detail($interface, 'Pilih pendaftaran bantuan untuk melihat status verifikasi, survey, dan penilaian.'),
        'A2.10' => interface_view_detail($interface, 'Dokumen digital tersedia setelah surat disetujui dan ditandatangani.'),
        default => throw new RuntimeException('Interface bukan milik Anggota 2.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};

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
    $body .= '<p class="form-note">Unggah setiap persyaratan yang diwajibkan. Berkas diterima dalam format PDF, JPG, atau PNG sesuai batas ukuran yang ditentukan.</p>';
    if ($requirements !== []) {
        $body .= '<form class="interface-form" method="post" enctype="multipart/form-data" action="' . e(url('warga/pengajuan/berkas')) . '">' . csrf_field() . '<input type="hidden" name="pengajuan_id" value="' . e((string) $requestId) . '"><input type="hidden" name="aksi" value="unggah"><label class="field"><span>Persyaratan</span><select name="persyaratan_id" required><option value="">Pilih persyaratan</option>';
        foreach ($requirements as $requirement) {
            $label = (string) $requirement['nama'] . (!empty($requirement['wajib']) ? ' (wajib)' : ' (opsional)');
            $body .= '<option value="' . e((string) $requirement['id']) . '">' . e($label) . '</option>';
        }
        $body .= '</select></label><label class="field"><span>Berkas persyaratan</span><input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png" required></label><button class="button button--primary" type="submit">Unggah berkas</button></form>';
    } else {
        $body .= '<p class="form-note">Tidak ada persyaratan berkas khusus untuk draft ini.</p>';
    }
    $body .= '<form class="interface-form" method="post" action="' . e(url('warga/pengajuan/berkas')) . '">' . csrf_field() . '<input type="hidden" name="pengajuan_id" value="' . e((string) $requestId) . '"><input type="hidden" name="aksi" value="kirim"><button class="button button--primary" type="submit">Kirim pengajuan</button></form>';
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
    if ($requirements !== []) {
        $body .= '<p class="form-note">Unggah satu berkas untuk setiap persyaratan. Berkas diterima sesuai format dan batas ukuran pada program.</p><form class="interface-form" method="post" enctype="multipart/form-data" action="' . e(url('warga/bansos/daftar')) . '">' . csrf_field() . '<input type="hidden" name="pendaftaran_id" value="' . e((string) $applicationId) . '"><input type="hidden" name="aksi" value="unggah"><label class="field"><span>Persyaratan</span><select name="persyaratan_id" required><option value="">Pilih persyaratan</option>';
        foreach ($requirements as $requirement) {
            $label = (string) $requirement['nama'] . (!empty($requirement['wajib']) ? ' (wajib)' : ' (opsional)');
            if ((int) $requirement['jumlah_berkas'] > 0) $label .= ' · sudah diunggah';
            $body .= '<option value="' . e((string) $requirement['id']) . '">' . e($label) . '</option>';
        }
        $body .= '</select></label><label class="field"><span>Berkas persyaratan</span><input type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png" required></label><button class="button button--primary" type="submit">Unggah berkas</button></form>';
    } else {
        $body .= '<p class="form-note">Program ini tidak meminta berkas tambahan.</p>';
    }
    $body .= '<form class="interface-form" method="post" action="' . e(url('warga/bansos/daftar')) . '">' . csrf_field() . '<input type="hidden" name="pendaftaran_id" value="' . e((string) $applicationId) . '"><input type="hidden" name="aksi" value="kirim"><button class="button button--primary" type="submit">Kirim pendaftaran</button></form>';
    return $body . '</section>';
}