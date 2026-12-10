UPDATE jenis_surat
SET skema_form = CASE kode
  WHEN 'SKD' THEN JSON_OBJECT('fields', JSON_ARRAY(JSON_OBJECT('name', 'tujuan_penggunaan', 'label', 'Tujuan penggunaan surat', 'type', 'textarea', 'required', TRUE)))
  WHEN 'SKU' THEN JSON_OBJECT('fields', JSON_ARRAY(JSON_OBJECT('name', 'nama_usaha', 'label', 'Nama usaha', 'type', 'text', 'required', TRUE), JSON_OBJECT('name', 'alamat_usaha', 'label', 'Alamat usaha', 'type', 'textarea', 'required', TRUE), JSON_OBJECT('name', 'bidang_usaha', 'label', 'Bidang usaha', 'type', 'text', 'required', TRUE)))
  WHEN 'SKTM' THEN JSON_OBJECT('fields', JSON_ARRAY(JSON_OBJECT('name', 'penghasilan', 'label', 'Penghasilan keluarga per bulan (rupiah)', 'type', 'number', 'required', TRUE), JSON_OBJECT('name', 'jumlah_tanggungan', 'label', 'Jumlah tanggungan', 'type', 'number', 'required', TRUE), JSON_OBJECT('name', 'keperluan_bantuan', 'label', 'Keperluan surat keterangan tidak mampu', 'type', 'textarea', 'required', TRUE)))
  WHEN 'NIKAH' THEN JSON_OBJECT('fields', JSON_ARRAY(JSON_OBJECT('name', 'nama_pasangan', 'label', 'Nama calon pasangan', 'type', 'text', 'required', TRUE), JSON_OBJECT('name', 'nik_pasangan', 'label', 'NIK calon pasangan', 'type', 'text', 'required', TRUE), JSON_OBJECT('name', 'tanggal_lahir_pasangan', 'label', 'Tanggal lahir calon pasangan', 'type', 'date', 'required', TRUE), JSON_OBJECT('name', 'alamat_pasangan', 'label', 'Alamat calon pasangan', 'type', 'textarea', 'required', TRUE)))
  WHEN 'PINDAH' THEN JSON_OBJECT('fields', JSON_ARRAY(JSON_OBJECT('name', 'alamat_tujuan', 'label', 'Alamat tujuan pindah', 'type', 'textarea', 'required', TRUE), JSON_OBJECT('name', 'alasan_pindah', 'label', 'Alasan pindah', 'type', 'textarea', 'required', TRUE), JSON_OBJECT('name', 'anggota_pindah', 'label', 'Anggota keluarga yang ikut pindah', 'type', 'text', 'required', TRUE)))
  ELSE skema_form
END
WHERE kode IN ('SKD', 'SKU', 'SKTM', 'NIKAH', 'PINDAH');

INSERT INTO template_surat (jenis_surat_id, versi, judul, konten_html, aktif)
SELECT js.id,
       COALESCE((SELECT MAX(ts.versi) + 1 FROM template_surat ts WHERE ts.jenis_surat_id = js.id), 1),
       CASE js.kode
         WHEN 'SKD' THEN 'Surat Keterangan Domisili'
         WHEN 'SKU' THEN 'Surat Keterangan Usaha'
         WHEN 'SKTM' THEN 'Surat Keterangan Tidak Mampu'
         WHEN 'NIKAH' THEN 'Surat Pengantar Nikah'
         WHEN 'PINDAH' THEN 'Surat Keterangan Pindah'
       END,
       CASE js.kode
         WHEN 'SKD' THEN '<article><h1>SURAT KETERANGAN DOMISILI</h1><p>Nomor: {{kode_surat}}</p><p>Yang bertanda tangan menerangkan bahwa:</p><p>Nama: {{nama}}</p><p>NIK: {{nik}}</p><p>Alamat: {{alamat}}</p><p>Keperluan: {{field:tujuan_penggunaan}}</p><p>Demikian surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya.</p><div class="signature"><p>Kepala Desa Sukamaju</p><p class="signature-space"></p><b>________________________</b></div></article>'
         WHEN 'SKU' THEN '<article><h1>SURAT KETERANGAN USAHA</h1><p>Nomor: {{kode_surat}}</p><p>Nama pemilik: {{nama}}</p><p>NIK: {{nik}}</p><p>Alamat pemilik: {{alamat}}</p><p>Nama usaha: {{field:nama_usaha}}</p><p>Alamat usaha: {{field:alamat_usaha}}</p><p>Bidang usaha: {{field:bidang_usaha}}</p><p>Keperluan: {{keperluan}}</p><p>Surat keterangan ini dibuat berdasarkan data pemohon.</p><div class="signature"><p>Kepala Desa Sukamaju</p><p class="signature-space"></p><b>________________________</b></div></article>'
         WHEN 'SKTM' THEN '<article><h1>SURAT KETERANGAN TIDAK MAMPU</h1><p>Nomor: {{kode_surat}}</p><p>Nama: {{nama}}</p><p>NIK: {{nik}}</p><p>Alamat: {{alamat}}</p><p>Penghasilan keluarga per bulan: {{field:penghasilan}}</p><p>Jumlah tanggungan: {{field:jumlah_tanggungan}}</p><p>Keperluan: {{field:keperluan_bantuan}}</p><div class="signature"><p>Kepala Desa Sukamaju</p><p class="signature-space"></p><b>________________________</b></div></article>'
         WHEN 'NIKAH' THEN '<article><h1>SURAT PENGANTAR NIKAH</h1><p>Nomor: {{kode_surat}}</p><p>Nama calon: {{nama}}</p><p>NIK: {{nik}}</p><p>Alamat: {{alamat}}</p><p>Nama pasangan: {{field:nama_pasangan}}</p><p>NIK pasangan: {{field:nik_pasangan}}</p><p>Tanggal lahir pasangan: {{field:tanggal_lahir_pasangan}}</p><p>Alamat pasangan: {{field:alamat_pasangan}}</p><p>Keperluan: {{keperluan}}</p><div class="signature"><p>Kepala Desa Sukamaju</p><p class="signature-space"></p><b>________________________</b></div></article>'
         WHEN 'PINDAH' THEN '<article><h1>SURAT KETERANGAN PINDAH</h1><p>Nomor: {{kode_surat}}</p><p>Nama: {{nama}}</p><p>NIK: {{nik}}</p><p>Alamat asal: {{alamat}}</p><p>Alamat tujuan: {{field:alamat_tujuan}}</p><p>Alasan pindah: {{field:alasan_pindah}}</p><p>Anggota keluarga yang ikut: {{field:anggota_pindah}}</p><p>Keperluan: {{keperluan}}</p><div class="signature"><p>Kepala Desa Sukamaju</p><p class="signature-space"></p><b>________________________</b></div></article>'
       END,
       1
FROM jenis_surat js
WHERE js.kode IN ('SKD', 'SKU', 'SKTM', 'NIKAH', 'PINDAH')
  AND NOT EXISTS (SELECT 1 FROM template_surat active WHERE active.jenis_surat_id = js.id AND active.aktif = 1);