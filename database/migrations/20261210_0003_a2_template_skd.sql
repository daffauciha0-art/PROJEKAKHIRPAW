INSERT INTO template_surat (jenis_surat_id, versi, judul, konten_html, aktif)
SELECT js.id,
       COALESCE((SELECT MAX(ts.versi) + 1 FROM template_surat ts WHERE ts.jenis_surat_id = js.id), 1),
       'Surat Keterangan Domisili',
       '<article><h1>SURAT KETERANGAN DOMISILI</h1><p>Nomor: {{kode_surat}}</p><p>Yang bertanda tangan menerangkan bahwa:</p><p>Nama: {{nama}}</p><p>NIK: {{nik}}</p><p>Alamat: {{alamat}}</p><p>Tujuan penggunaan: {{field:tujuan_penggunaan}}</p><p>Keperluan: {{keperluan}}</p><p>Demikian surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya.</p><div class="signature"><p>Kepala Desa Sukamaju</p><p class="signature-space"></p><b>________________________</b></div></article>',
       1
FROM jenis_surat js
WHERE js.kode = 'SKD'
  AND NOT EXISTS (SELECT 1 FROM template_surat active WHERE active.jenis_surat_id = js.id AND active.aktif = 1);