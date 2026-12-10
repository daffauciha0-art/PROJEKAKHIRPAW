UPDATE persyaratan_surat ps
JOIN jenis_surat js ON js.id = ps.jenis_surat_id
SET ps.nama = 'Kartu Keluarga', ps.deskripsi = 'Unggah kartu keluarga dalam PDF, JPG, atau PNG.', ps.urutan = 1
WHERE js.kode = 'SKD' AND ps.nama = 'Identitas pendukung'
;

UPDATE persyaratan_surat ps
JOIN jenis_surat js ON js.id = ps.jenis_surat_id
SET ps.nama = 'Kartu Keluarga', ps.deskripsi = 'Unggah kartu keluarga dalam PDF, JPG, atau PNG.', ps.urutan = 1
WHERE js.kode = 'SKU' AND ps.nama = 'Identitas pendukung'
;

UPDATE persyaratan_surat ps
JOIN jenis_surat js ON js.id = ps.jenis_surat_id
SET ps.nama = 'Kartu Keluarga', ps.deskripsi = 'Unggah kartu keluarga dalam PDF, JPG, atau PNG.', ps.urutan = 1
WHERE js.kode = 'SKTM' AND ps.nama = 'Identitas pendukung'
;

UPDATE persyaratan_surat ps
JOIN jenis_surat js ON js.id = ps.jenis_surat_id
SET ps.nama = 'KTP calon pengantin', ps.deskripsi = 'Unggah KTP calon pengantin dalam PDF, JPG, atau PNG.', ps.urutan = 1
WHERE js.kode = 'NIKAH' AND ps.nama = 'Identitas pendukung'
;

UPDATE persyaratan_surat ps
JOIN jenis_surat js ON js.id = ps.jenis_surat_id
SET ps.nama = 'KTP pemohon', ps.deskripsi = 'Unggah KTP pemohon dalam PDF, JPG, atau PNG.', ps.urutan = 1
WHERE js.kode = 'PINDAH' AND ps.nama = 'Identitas pendukung'
;

INSERT INTO persyaratan_surat (jenis_surat_id, nama, deskripsi, wajib, tipe_berkas, maks_ukuran_kb, urutan)
SELECT js.id, 'KTP pemohon', 'Unggah KTP pemohon dalam PDF, JPG, atau PNG.', 1, 'pdf,jpg,png', 2048, 2
FROM jenis_surat js
WHERE js.kode = 'SKD' AND NOT EXISTS (SELECT 1 FROM persyaratan_surat ps WHERE ps.jenis_surat_id = js.id AND ps.nama = 'KTP pemohon');

INSERT INTO persyaratan_surat (jenis_surat_id, nama, deskripsi, wajib, tipe_berkas, maks_ukuran_kb, urutan)
SELECT js.id, 'KTP pemohon', 'Unggah KTP pemohon dalam PDF, JPG, atau PNG.', 1, 'pdf,jpg,png', 2048, 2
FROM jenis_surat js
WHERE js.kode IN ('SKU', 'SKTM') AND NOT EXISTS (SELECT 1 FROM persyaratan_surat ps WHERE ps.jenis_surat_id = js.id AND ps.nama = 'KTP pemohon');

INSERT INTO persyaratan_surat (jenis_surat_id, nama, deskripsi, wajib, tipe_berkas, maks_ukuran_kb, urutan)
SELECT js.id, 'Kartu Keluarga', 'Unggah kartu keluarga dalam PDF, JPG, atau PNG.', 1, 'pdf,jpg,png', 2048, 2
FROM jenis_surat js
WHERE js.kode IN ('NIKAH', 'PINDAH') AND NOT EXISTS (SELECT 1 FROM persyaratan_surat ps WHERE ps.jenis_surat_id = js.id AND ps.nama = 'Kartu Keluarga');

INSERT INTO persyaratan_surat (jenis_surat_id, nama, deskripsi, wajib, tipe_berkas, maks_ukuran_kb, urutan)
SELECT js.id, 'Surat pengantar RT/RW', 'Unggah surat pengantar RT/RW dalam PDF, JPG, atau PNG.', 1, 'pdf,jpg,png', 2048, 3
FROM jenis_surat js
WHERE js.kode IN ('SKD', 'SKTM', 'NIKAH') AND NOT EXISTS (SELECT 1 FROM persyaratan_surat ps WHERE ps.jenis_surat_id = js.id AND ps.nama = 'Surat pengantar RT/RW');

INSERT INTO persyaratan_surat (jenis_surat_id, nama, deskripsi, wajib, tipe_berkas, maks_ukuran_kb, urutan)
SELECT js.id, 'Foto atau bukti usaha', 'Unggah foto atau bukti usaha dalam PDF, JPG, atau PNG.', 1, 'pdf,jpg,png', 2048, 3
FROM jenis_surat js
WHERE js.kode = 'SKU' AND NOT EXISTS (SELECT 1 FROM persyaratan_surat ps WHERE ps.jenis_surat_id = js.id AND ps.nama = 'Foto atau bukti usaha');

INSERT INTO persyaratan_surat (jenis_surat_id, nama, deskripsi, wajib, tipe_berkas, maks_ukuran_kb, urutan)
SELECT js.id, 'Dokumen alamat tujuan', 'Unggah dokumen alamat tujuan dalam PDF, JPG, atau PNG.', 1, 'pdf,jpg,png', 2048, 3
FROM jenis_surat js
WHERE js.kode = 'PINDAH' AND NOT EXISTS (SELECT 1 FROM persyaratan_surat ps WHERE ps.jenis_surat_id = js.id AND ps.nama = 'Dokumen alamat tujuan');