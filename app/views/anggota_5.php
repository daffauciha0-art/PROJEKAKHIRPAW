<?php
// Anggota 5 mengerjakan interface A5.1 sampai A5.10.
// Renderer ini menyusun keputusan Kepala Desa, persetujuan surat/SK, tanda tangan, dan ringkasan eksekutif.
declare(strict_types=1);

return static function (array $interface, array $catalog, ?array $user): string {
    $id = (string) $interface['id'];
    $query = trim((string) \App\Core\Request::query('q', ''));
    $body = match ($id) {
        'A5.1' => interface_view_dashboard($interface, $catalog, head_letter_metrics()),
        'A5.2' => head_letter_queue($interface, $query),
        'A5.3' => head_letter_review($interface),
        'A5.4' => head_benefit_queue($interface, $query),
        'A5.5' => head_benefit_review($interface),
        'A5.6' => head_signed_letters($interface),
        'A5.7' => public_letter_verification(),
        'A5.8' => interface_view_table($interface, interface_rows($id, $query), $query, 'Data analitik belum tersedia.'),
        'A5.9' => interface_view_table($interface, interface_rows($id, $query), $query, 'Data sebaran penerima belum tersedia.'),
        'A5.10' => interface_view_table($interface, interface_rows($id, $query), $query, 'Laporan belum dibuat untuk periode ini.'),
        default => throw new RuntimeException('Interface bukan milik Anggota 5.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};

function head_letter_metrics(): array
{
    try {
        $pending = count(\App\Services\CitizenRequestService::headLetterRows());
        $signed = (int) (\App\Core\Database::fetch("SELECT COUNT(*) AS jumlah FROM tanda_tangan_digital WHERE status = 'valid' AND dokumen_surat_id IS NOT NULL")['jumlah'] ?? 0);
        $completed = (int) (\App\Core\Database::fetch("SELECT COUNT(*) AS jumlah FROM pengajuan_surat WHERE status = 'selesai'")['jumlah'] ?? 0);
        return [['Surat menunggu TTD', (string) $pending, 'Periksa draft dari operator'], ['SK bantuan', '0', 'Menunggu keputusan'], ['Ditandatangani', (string) $signed, 'Tanda tangan digital valid'], ['Layanan selesai', (string) $completed, 'Ringkasan layanan surat']];
    } catch (\Throwable) {
        return [['Surat menunggu TTD', '—', 'Data belum dapat dimuat'], ['SK bantuan', '—', 'Data belum dapat dimuat'], ['Ditandatangani', '—', 'Data belum dapat dimuat'], ['Layanan selesai', '—', 'Data belum dapat dimuat']];
    }
}

function head_letter_queue(array $interface, string $query): string
{
    try { $rows = \App\Services\CitizenRequestService::headLetterRows($query); } catch (\Throwable) { $rows = []; }
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">ANTREAN TANDA TANGAN</span><h3>Draft menunggu Kepala Desa</h3></div><span class="record-count">' . count($rows) . ' draft</span></div><form class="table-toolbar" method="get" action="' . e(url('kades/surat')) . '"><label class="field"><span class="sr-only">Cari draft</span><input name="q" value="' . e($query) . '" placeholder="Cari kode surat, pemohon, atau jenis"></label><button class="button button--secondary" type="submit">Cari</button></form>';
    if ($rows === []) return $body . '<div class="empty-state"><b>Tidak ada surat yang menunggu tanda tangan.</b><p>Draft masuk setelah operator memeriksa dan meneruskannya.</p></div></section>';
    $body .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Kode pengajuan</th><th>Pemohon</th><th>Jenis surat</th><th>Versi draft</th><th>Diteruskan</th><th></th></tr></thead><tbody>';
    foreach ($rows as $row) $body .= '<tr><td>' . e((string) $row['nomor_tiket']) . '</td><td>' . e((string) $row['nama_pemohon']) . '</td><td>' . e((string) $row['jenis_surat']) . '</td><td>' . (int) $row['versi'] . '</td><td>' . e((string) $row['created_at']) . '</td><td><a class="text-link" href="' . e(url('kades/surat/detail?id=' . (int) $row['id'])) . '">Tinjau</a></td></tr>';
    return $body . '</tbody></table></div></section>';
}

function head_letter_review(array $interface): string
{
    $requestId = filter_var(\App\Core\Request::query('id', 0), FILTER_VALIDATE_INT) ?: 0;
    try { $draft = $requestId > 0 ? \App\Services\CitizenRequestService::headLetterDetail($requestId) : null; } catch (\Throwable) { $draft = null; }
    $body = '<section class="data-panel interface-panel">';
    $error = flash('error');
    $success = flash('success');
    if ($error) $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>';
    if ($success) $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    if (!$draft) return $body . '<div class="empty-state"><b>Draft menunggu tanda tangan tidak ditemukan.</b><a class="text-link" href="' . e(url('kades/surat')) . '">Kembali ke antrean</a></div></section>';
    $body .= '<div class="panel-heading"><div><span class="eyebrow">PEMERIKSAAN FINAL</span><h3>' . e((string) $draft['nomor_tiket']) . ' · ' . e((string) $draft['nama_pemohon']) . '</h3></div><button class="button button--secondary" type="button" data-print>Buka / Simpan PDF</button></div><p>' . e((string) $draft['jenis_surat']) . ' · versi ' . (int) $draft['versi'] . '</p><article class="letter-paper">' . (string) $draft['konten_html'] . '</article><form class="interface-form" method="post" action="' . e(url('kades/surat/detail?id=' . $requestId)) . '">' . csrf_field() . '<input type="hidden" name="pengajuan_id" value="' . $requestId . '"><label class="field"><span>Passphrase tanda tangan Kepala Desa</span><input type="password" name="passphrase" autocomplete="current-password" required></label><p class="form-note">Tanda tangan mengunci hash dokumen, memberikan nomor surat resmi, dan membuat token verifikasi publik.</p><button class="button button--primary" type="submit">Tandatangani dan terbitkan</button></form></section>';
    return $body;
}

function head_signed_letters(array $interface): string
{
    $rows = [];
    try {
        $letterRows = \App\Core\Database::fetchAll("SELECT p.id, p.nomor_tiket, d.nomor_surat, u.nama AS nama_pemohon, js.nama AS jenis_surat, t.verify_token, t.ditandatangani_at FROM tanda_tangan_digital t JOIN dokumen_surat d ON d.id = t.dokumen_surat_id JOIN pengajuan_surat p ON p.id = d.pengajuan_id JOIN users u ON u.id = p.pemohon_user_id JOIN jenis_surat js ON js.id = p.jenis_surat_id WHERE t.status = 'valid' AND d.status = 'final' ORDER BY t.ditandatangani_at DESC LIMIT 100");
        foreach ($letterRows as $row) {
            $rows[] = [
                'nomor_surat' => $row['nomor_surat'],
                'nama_pemohon' => $row['nama_pemohon'],
                'jenis_surat' => $row['jenis_surat'],
                'ditandatangani_at' => $row['ditandatangani_at'],
                'verify_token' => $row['verify_token'],
            ];
        }
        $benefitRows = \App\Core\Database::fetchAll("SELECT sk.nomor_sk, u.nama AS nama_pemohon, pr.nama AS jenis_surat, t.verify_token, t.ditandatangani_at FROM sk_bansos sk JOIN sk_bansos_penerima sp ON sp.sk_id = sk.id JOIN pendaftaran_bansos p ON p.id = sp.pendaftaran_id JOIN users u ON u.id = p.pemohon_user_id JOIN program_bansos pr ON pr.id = sk.program_id JOIN tanda_tangan_digital t ON t.sk_bansos_id = sk.id AND t.status = 'valid' JOIN users head_user ON head_user.id = t.penandatangan_user_id JOIN roles head_role ON head_role.id = head_user.role_id WHERE sk.status = 'disetujui' AND head_role.kode = 'kepala_desa' ORDER BY t.ditandatangani_at DESC LIMIT 100");
        foreach ($benefitRows as $row) {
            $rows[] = [
                'nomor_surat' => $row['nomor_sk'],
                'nama_pemohon' => $row['nama_pemohon'],
                'jenis_surat' => 'SK Bansos · ' . $row['jenis_surat'],
                'ditandatangani_at' => $row['ditandatangani_at'],
                'verify_token' => $row['verify_token'],
            ];
        }
        usort($rows, static fn(array $a, array $b): int => strcmp((string) $b['ditandatangani_at'], (string) $a['ditandatangani_at']));
    } catch (\Throwable) { $rows = []; }
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">ARSIP TANDA TANGAN</span><h3>Surat terbit</h3></div><span class="record-count">' . count($rows) . ' surat</span></div>';
    if ($rows === []) return $body . '<div class="empty-state"><b>Belum ada surat bertanda tangan.</b></div></section>';
    $body .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Nomor surat</th><th>Pemohon</th><th>Jenis surat</th><th>Ditandatangani</th><th>Verifikasi</th></tr></thead><tbody>';
    foreach ($rows as $row) $body .= '<tr><td>' . e((string) $row['nomor_surat']) . '</td><td>' . e((string) $row['nama_pemohon']) . '</td><td>' . e((string) $row['jenis_surat']) . '</td><td>' . e((string) $row['ditandatangani_at']) . '</td><td><a class="text-link" href="' . e(url('verifikasi?token=' . rawurlencode((string) $row['verify_token']))) . '">Periksa keaslian</a></td></tr>';
    return $body . '</tbody></table></div></section>';
}

function public_letter_verification(): string
{
    $token = trim((string) \App\Core\Request::query('token', ''));
    $record = null;
    if ($token !== '') {
        try {
            $record = \App\Services\CitizenRequestService::verifyLetter($token);
            if (!$record) $record = \App\Services\CitizenRequestService::verifyBenefitSk($token);
        } catch (\Throwable) { $record = null; }
    }
    if ($token === '') {
        return '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">VERIFIKASI PUBLIK</span><h3>Periksa surat digital</h3></div></div><form class="interface-form" method="get" action="' . e(url('verifikasi')) . '"><label class="field"><span>Token verifikasi</span><input name="token" minlength="32" maxlength="32" required></label><button class="button button--primary" type="submit">Verifikasi surat</button></form></section>';
    }
    if (!$record) return '<section class="data-panel interface-panel"><div class="alert alert--error" role="status"><b>Surat tidak ditemukan.</b><p>Token verifikasi tidak terdaftar atau tidak valid.</p></div></section>';
    $valid = !empty($record['valid']);
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">HASIL VERIFIKASI</span><h3>' . ($valid ? 'Tanda tangan valid' : 'Tanda tangan tidak valid') . '</h3></div></div><div class="alert alert--' . ($valid ? 'success' : 'error') . '" role="status">' . ($valid ? 'Hash dokumen cocok dengan tanda tangan digital yang tersimpan.' : 'Hash atau tanda tangan tidak cocok; jangan gunakan dokumen ini sebagai surat resmi.') . '</div><div class="table-scroll"><table class="data-table"><tbody>';
    foreach (['Nomor surat' => $record['nomor_surat'], 'Kode pengajuan' => $record['nomor_tiket'], 'Pemohon' => $record['nama_pemohon'], 'Jenis surat' => $record['jenis_surat'], 'Waktu tanda tangan' => $record['ditandatangani_at']] as $label => $value) $body .= '<tr><th>' . e($label) . '</th><td>' . e((string) $value) . '</td></tr>';
    return $body . '</tbody></table></div></section>';
}

function head_benefit_queue(array $interface, string $query): string
{
    try { $rows = \App\Services\CitizenRequestService::headBenefitRows($query); } catch (\Throwable) { $rows = []; }
    $body = '<section class="data-panel interface-panel"><div class="panel-heading"><div><span class="eyebrow">ANTREAN APPROVAL BANSOS</span><h3>Jadwal & hasil survey menunggu Kepala Desa</h3></div><span class="record-count">' . count($rows) . ' dokumen</span></div><form class="table-toolbar" method="get" action="' . e(url('kades/bansos')) . '"><label class="field"><span class="sr-only">Cari dokumen</span><input name="q" value="' . e($query) . '" placeholder="Cari judul, program, atau pengelola"></label><button class="button button--secondary" type="submit">Cari</button></form>';
    if ($rows === []) return $body . '<div class="empty-state"><span class="empty-state__icon">⌕</span><b>Tidak ada dokumen bansos yang menunggu approval.</b><p>Dokumen akan muncul setelah Pengelola Bansos menyelesaikan verifikasi dan survey.</p></div></section>';
    $body .= '<div class="table-scroll"><table class="data-table"><thead><tr><th>Judul</th><th>Program</th><th>Diajukan oleh</th><th>Diteruskan</th><th>Aksi</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $body .= '<tr><td>' . e((string) $row['judul']) . '</td><td>' . e((string) $row['program']) . '</td><td>' . e((string) $row['diajukan_oleh']) . '</td><td>' . e((string) $row['created_at']) . '</td><td><a class="text-link" href="' . e(url('kades/bansos/detail?id=' . (int) $row['id'])) . '">Tinjau & tanda tangani</a></td></tr>';
    }
    return $body . '</tbody></table></div></section>';
}

function head_benefit_review(array $interface): string
{
    $skId = filter_var(\App\Core\Request::query('id', 0), FILTER_VALIDATE_INT) ?: 0;
    try { $sk = $skId > 0 ? \App\Services\CitizenRequestService::headBenefitDetail($skId) : null; } catch (\Throwable) { $sk = null; }
    $body = '<section class="data-panel interface-panel">';
    $error = flash('error');
    $success = flash('success');
    if ($error) $body .= '<div class="alert alert--error" role="alert">' . e($error) . '</div>';
    if ($success) $body .= '<div class="alert alert--success" role="status">' . e($success) . '</div>';
    if (!$sk) {
        return $body . '<div class="empty-state"><b>Dokumen bansos tidak ditemukan atau sudah diproses.</b><a class="text-link" href="' . e(url('kades/bansos')) . '">Kembali ke antrean</a></div></section>';
    }
    $body .= '<div class="panel-heading"><div><span class="eyebrow">REVIEW & APPROVAL SK SURVEY</span><h3>' . e((string) $sk['judul']) . '</h3></div><button class="button button--secondary" type="button" data-print>Buka / Simpan PDF</button></div><p>' . e((string) $sk['program']) . ' · diajukan oleh ' . e((string) $sk['diajukan_oleh']) . '</p><article class="letter-paper">' . (string) $sk['konten_html'] . '</article><form class="interface-form" method="post" action="' . e(url('kades/bansos/detail?id=' . $skId)) . '">' . csrf_field() . '<input type="hidden" name="sk_id" value="' . $skId . '"><label class="field"><span>Passphrase tanda tangan Kepala Desa</span><input type="password" name="passphrase" autocomplete="current-password" required></label><p class="form-note">Dengan persetujuan ini, jadwal dan hasil survey menjadi dokumen final dengan tanda tangan Pengelola dan Kepala Desa.</p><button class="button button--primary" type="submit">Setujui & tandatangani</button></form></section>';
    return $body;
}