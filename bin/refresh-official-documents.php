<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/core/Env.php';
require dirname(__DIR__) . '/app/core/Database.php';
use App\Core\Database;
use App\Core\Env;

Env::load(dirname(__DIR__) . '/.env');
$months = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$secret = base64_decode((string) Env::get('APP_KEY', ''), true);

$documents = Database::fetchAll("SELECT d.id,d.nomor_surat,d.status,p.id AS pengajuan_id,p.nomor_tiket,p.data_form,p.catatan_pemohon,u.nama AS nama_pemohon,COALESCE(pend.nik,u.nik,'') AS nik,COALESCE(pend.nama,u.nama) AS nama,pend.tempat_lahir,pend.tanggal_lahir,pend.jenis_kelamin,pend.agama,pend.pekerjaan,kk.alamat,js.kode,js.nama AS jenis_surat,t.id AS signature_id,(SELECT kepala.nama FROM users kepala JOIN roles peran ON peran.id=kepala.role_id WHERE peran.kode='kepala_desa' LIMIT 1) AS nama_kepala_desa,t.verify_token,t.ditandatangani_at FROM dokumen_surat d JOIN pengajuan_surat p ON p.id=d.pengajuan_id JOIN users u ON u.id=p.pemohon_user_id JOIN jenis_surat js ON js.id=p.jenis_surat_id LEFT JOIN penduduk pend ON pend.id=p.subjek_penduduk_id LEFT JOIN kartu_keluarga kk ON kk.id=pend.kk_id LEFT JOIN tanda_tangan_digital t ON t.dokumen_surat_id=d.id AND t.status='valid' WHERE d.status='final'");

$updatedLetters = 0;
foreach ($documents as $row) {
    $template = Database::fetch('SELECT konten_html FROM template_surat ts JOIN jenis_surat js ON js.id=ts.jenis_surat_id WHERE js.kode=:kode AND ts.aktif=1 ORDER BY ts.versi DESC LIMIT 1', ['kode'=>$row['kode']]);
    if (!$template) continue;
    $form = json_decode((string) $row['data_form'], true);
    $form = is_array($form) ? $form : [];
    $signDate = (string) ($row['ditandatangani_at'] ?? date('Y-m-d H:i:s'));
    $month = $months[date('m', strtotime($signDate))] ?? date('m', strtotime($signDate));
    $values = [
        '{{jenis_surat}}'=>$escape($row['jenis_surat']), '{{kode_surat}}'=>$escape($row['nomor_surat']),
        '{{nama}}'=>$escape($row['nama']), '{{nik}}'=>$escape($row['nik']),
        '{{tempat_lahir}}'=>$escape($row['tempat_lahir'] ?? ''), '{{tanggal_lahir}}'=>$escape($row['tanggal_lahir'] ?? ''),
        '{{jenis_kelamin}}'=>$escape($row['jenis_kelamin'] ?? ''), '{{agama}}'=>$escape($row['agama'] ?? ''),
        '{{pekerjaan}}'=>$escape($form['pekerjaan'] ?? $row['pekerjaan'] ?? ''), '{{alamat}}'=>$escape($row['alamat'] ?? ''),
        '{{nama_kepala_desa}}'=>$escape($row['nama_kepala_desa'] ?? 'Sutrisno Wibawa'),
        '{{keperluan}}'=>$escape($form['keperluan'] ?? $row['catatan_pemohon'] ?? ''),
        '{{tanggal_surat}}'=>$escape('Sukamaju, '.date('d',strtotime($signDate)).' '.$month.' '.date('Y',strtotime($signDate))),
        '{{logo_desa}}'=>'/img/logo.svg',
    ];
    $content = strtr((string) $template['konten_html'], $values);
    $content = preg_replace_callback('/\{\{field:([a-z0-9_]+)\}\}/', static fn(array $m): string => $escape($form[$m[1]] ?? ''), $content) ?? $content;
    if (!empty($row['verify_token'])) $content .= '<div class="digital-signature"><p>Ditandatangani secara digital oleh '.$escape($row['nama_kepala_desa'] ?? 'Sutrisno Wibawa').'.</p><p>Kode verifikasi: '.$escape((string)$row['verify_token']).'</p></div>';
    $hash = hash('sha256',$content);
    Database::query('UPDATE dokumen_surat SET konten_html=:content,hash_sha256=:hash WHERE id=:id',['content'=>$content,'hash'=>$hash,'id'=>(int)$row['id']]);
    if (!empty($row['signature_id']) && is_string($secret) && strlen($secret) === 32) {
        $signature = hash_hmac('sha256', $hash, $secret);
        Database::query('UPDATE tanda_tangan_digital SET hash_dokumen=:hash,signature=:signature WHERE id=:id',['hash'=>$hash,'signature'=>$signature,'id'=>(int)$row['signature_id']]);
    }
}

$benefits = Database::fetchAll(str_replace('t.verify_token,t.ditandatangani_at FROM sk_bansos', 't.id AS signature_id,t.verify_token,t.ditandatangani_at FROM sk_bansos', "SELECT sk.id,sk.nomor_sk,sk.tanggal_sk,sk.konten_html,p.nomor_tiket,u.nama AS pemohon,pr.nama AS program,s.jadwal_at,s.hasil_ringkasan,s.kondisi_rumah,s.rekomendasi,a.total_skor,a.hasil,(SELECT kepala.nama FROM users kepala JOIN roles peran ON peran.id=kepala.role_id WHERE peran.kode='kepala_desa' LIMIT 1) AS nama_kepala,t.verify_token,t.ditandatangani_at FROM sk_bansos sk JOIN sk_bansos_penerima sp ON sp.sk_id=sk.id JOIN pendaftaran_bansos p ON p.id=sp.pendaftaran_id JOIN users u ON u.id=p.pemohon_user_id JOIN program_bansos pr ON pr.id=sk.program_id LEFT JOIN survey_bansos s ON s.pendaftaran_id=p.id LEFT JOIN penilaian_bansos a ON a.pendaftaran_id=p.id LEFT JOIN tanda_tangan_digital t ON t.sk_bansos_id=sk.id AND t.status='valid' JOIN users hu ON hu.id=t.penandatangan_user_id JOIN roles hr ON hr.id=hu.role_id WHERE sk.status='disetujui' AND hr.kode='kepala_desa'"));
$updatedBenefits = 0;
foreach ($benefits as $row) {
    $signDate = (string) ($row['ditandatangani_at'] ?? date('Y-m-d H:i:s'));
    $month = $months[date('m', strtotime($signDate))] ?? date('m', strtotime($signDate));
    $content = '<article class="official-letter"><header class="letter-kop"><img src="/img/logo.svg" alt="Lambang Desa Sukamaju"><div><p><b>PEMERINTAH KABUPATEN BANDUNG</b></p><p><b>KECAMATAN MAJALAYA</b></p><p><b>DESA SUKAMAJU</b></p><small>Alamat: Jl. Raya Sukamaju</small></div></header><div class="letter-rule"></div><h1>SURAT KEPUTUSAN BANTUAN SOSIAL</h1><p class="letter-number">Nomor: '.$escape((string)$row['nomor_sk']).'</p><table class="letter-identity"><tbody><tr><th>Nomor Tiket</th><td>:</td><td>'.$escape((string)$row['nomor_tiket']).'</td></tr><tr><th>Pemohon</th><td>:</td><td>'.$escape((string)$row['pemohon']).'</td></tr><tr><th>Program</th><td>:</td><td>'.$escape((string)$row['program']).'</td></tr><tr><th>Jadwal Survey</th><td>:</td><td>'.$escape((string)($row['jadwal_at'] ?? '')).'</td></tr><tr><th>Kondisi Rumah</th><td>:</td><td>'.$escape((string)($row['kondisi_rumah'] ?? '')).'</td></tr><tr><th>Rekomendasi</th><td>:</td><td>'.$escape((string)($row['rekomendasi'] ?? '')).'</td></tr><tr><th>Skor Akhir</th><td>:</td><td>'.number_format((float)($row['total_skor'] ?? 0),2,',','.').' ('. $escape((string)($row['hasil'] ?? '')).')</td></tr></tbody></table><p><b>Hasil Survey:</b><br>'.nl2br($escape((string)($row['hasil_ringkasan'] ?? '-'))).'</p><p>Dokumen ini ditetapkan berdasarkan hasil verifikasi, survey lapangan, dan penilaian program bantuan sosial.</p><div class="letter-signature"><p>Sukamaju, '.date('d',strtotime($signDate)).' '.$month.' '.date('Y',strtotime($signDate)).'</p><p>Kepala Desa Sukamaju</p><div class="signature-space"></div><p><b>'.$escape((string)($row['nama_kepala'] ?? 'Sutrisno Wibawa')).'</b></p></div><div class="digital-signature"><p>Ditandatangani secara digital oleh '.$escape((string)($row['nama_kepala'] ?? 'Sutrisno Wibawa')).'.</p><p>Kode verifikasi: '.$escape((string)$row['verify_token']).'</p></div></article>';
    $hash=hash('sha256',$content);
    Database::query('UPDATE sk_bansos SET konten_html=:content,hash_sha256=:hash WHERE id=:id',['content'=>$content,'hash'=>$hash,'id'=>(int)$row['id']]);
    if (!empty($row['signature_id']) && is_string($secret) && strlen($secret) === 32) {
        $signature = hash_hmac('sha256', $hash, $secret);
        Database::query('UPDATE tanda_tangan_digital SET hash_dokumen=:hash,signature=:signature WHERE id=:id',['hash'=>$hash,'signature'=>$signature,'id'=>(int)$row['signature_id']]);
    }
    $updatedBenefits++;
}

echo "{$updatedLetters} surat dan {$updatedBenefits} SK bansos diperbarui ke format resmi.\n";
