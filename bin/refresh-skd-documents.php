<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/core/Env.php';
require dirname(__DIR__) . '/app/core/Database.php';

use App\Core\Database;
use App\Core\Env;

Env::load(dirname(__DIR__) . '/.env');
$secret = base64_decode((string) Env::get('APP_KEY', ''), true);
if (!is_string($secret) || strlen($secret) !== 32) {
    fwrite(STDERR, "APP_KEY belum valid. Jalankan bin/generate-key.php.\n");
    exit(1);
}

$template = Database::fetch("SELECT ts.konten_html FROM template_surat ts JOIN jenis_surat js ON js.id=ts.jenis_surat_id WHERE js.kode='SKD' AND ts.aktif=1 ORDER BY ts.versi DESC LIMIT 1");
if (!$template) {
    fwrite(STDERR, "Template SKD aktif tidak ditemukan.\n");
    exit(1);
}

$documents = Database::fetchAll("SELECT d.id,d.nomor_surat,d.konten_html,p.id AS pengajuan_id,p.nomor_tiket,p.data_form,p.catatan_pemohon,u.nama AS nama_pemohon,COALESCE(pend.nik,u.nik,'') AS nik,COALESCE(pend.nama,u.nama) AS nama,pend.tempat_lahir,pend.tanggal_lahir,pend.jenis_kelamin,pend.agama,pend.pekerjaan,kk.alamat,(SELECT kepala.nama FROM users kepala JOIN roles peran ON peran.id=kepala.role_id WHERE peran.kode='kepala_desa' LIMIT 1) AS nama_kepala_desa,t.id AS signature_id,t.verify_token,t.ditandatangani_at FROM dokumen_surat d JOIN pengajuan_surat p ON p.id=d.pengajuan_id JOIN jenis_surat js ON js.id=p.jenis_surat_id JOIN users u ON u.id=p.pemohon_user_id LEFT JOIN penduduk pend ON pend.id=p.subjek_penduduk_id LEFT JOIN kartu_keluarga kk ON kk.id=pend.kk_id LEFT JOIN tanda_tangan_digital t ON t.dokumen_surat_id=d.id AND t.status='valid' WHERE js.kode='SKD' AND d.status='final'");

$months = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
$updated = 0;
foreach ($documents as $row) {
    $form = json_decode((string) $row['data_form'], true);
    $form = is_array($form) ? $form : [];
    $escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $signatureDate = (string) ($row['ditandatangani_at'] ?? date('Y-m-d H:i:s'));
    $date = date('d', strtotime($signatureDate));
    $monthKey = date('m', strtotime($signatureDate));
    $year = date('Y', strtotime($signatureDate));
    $values = [
        '{{jenis_surat}}' => $escape('Surat Keterangan Domisili'),
        '{{kode_surat}}' => $escape($row['nomor_surat']),
        '{{nama}}' => $escape($row['nama']),
        '{{nik}}' => $escape($row['nik']),
        '{{tempat_lahir}}' => $escape($row['tempat_lahir'] ?? ''),
        '{{tanggal_lahir}}' => $escape($row['tanggal_lahir'] ?? ''),
        '{{jenis_kelamin}}' => $escape($row['jenis_kelamin'] ?? ''),
        '{{agama}}' => $escape($row['agama'] ?? ''),
        '{{pekerjaan}}' => $escape($form['pekerjaan'] ?? $row['pekerjaan'] ?? ''),
        '{{alamat}}' => $escape($row['alamat'] ?? ''),
        '{{nama_kepala_desa}}' => $escape($row['nama_kepala_desa'] ?? 'Sutrisno Wibawa'),
        '{{keperluan}}' => $escape($form['keperluan'] ?? $row['catatan_pemohon'] ?? ''),
        '{{tanggal_surat}}' => $escape('Sukamaju, ' . $date . ' ' . ($months[$monthKey] ?? $monthKey) . ' ' . $year),
        '{{logo_desa}}' => '/img/logo.svg',
    ];
    $content = strtr((string) $template['konten_html'], $values);
    $content = preg_replace_callback('/\{\{field:([a-z0-9_]+)\}\}/', static fn(array $match): string => $escape($form[$match[1]] ?? ''), $content) ?? $content;

    if (!empty($row['signature_id']) && is_string($row['verify_token'])) {
        $content .= '<div class="digital-signature"><p>Ditandatangani secara digital oleh ' . $escape($row['nama_kepala_desa'] ?? 'Sutrisno Wibawa') . '.</p><p>Kode verifikasi: ' . $escape((string) $row['verify_token']) . '</p></div>';
    }

    $hash = hash('sha256', $content);
    Database::query('UPDATE dokumen_surat SET konten_html=:content,hash_sha256=:hash WHERE id=:id', ['content'=>$content,'hash'=>$hash,'id'=>(int)$row['id']]);
    if (!empty($row['signature_id'])) {
        $signature = hash_hmac('sha256', $hash, $secret);
        Database::query('UPDATE tanda_tangan_digital SET hash_dokumen=:hash,signature=:signature,status=\'valid\' WHERE id=:id', ['hash'=>$hash,'signature'=>$signature,'id'=>(int)$row['signature_id']]);
    }
    $updated++;
}

echo "{$updated} dokumen SKD diperbarui ke format resmi.\n";
