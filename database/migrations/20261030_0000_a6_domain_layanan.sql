-- Migrasi milik Anggota 6 — bagian administratif A6.1-A6.10 dan data pendukung lintas modul.
-- Berkas ini menambah atau menyesuaikan domain data layanan portal secara inkremental.

CREATE TABLE IF NOT EXISTS permissions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode VARCHAR(60) NOT NULL,
  grup VARCHAR(40) NOT NULL,
  deskripsi VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_permissions_kode (kode),
  KEY idx_permissions_grup (grup)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jenis_surat (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode VARCHAR(30) NOT NULL,
  nama VARCHAR(150) NOT NULL,
  kategori ENUM('umum','nikah','pindah') NOT NULL DEFAULT 'umum',
  deskripsi TEXT NULL,
  ikon VARCHAR(40) NOT NULL DEFAULT 'document',
  kode_klasifikasi VARCHAR(30) NOT NULL DEFAULT '470',
  format_nomor VARCHAR(100) NOT NULL DEFAULT '{URUT}/{KLASIFIKASI}/{KODE}/{BULAN_ROMAWI}/{TAHUN}',
  sla_hari TINYINT UNSIGNED NOT NULL DEFAULT 3,
  perlu_ttd_kades TINYINT(1) NOT NULL DEFAULT 1,
  skema_form JSON NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  urutan SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jenis_surat_kode (kode),
  KEY idx_jenis_surat_aktif_urutan (aktif, urutan),
  KEY idx_jenis_surat_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS persyaratan_surat (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  jenis_surat_id BIGINT UNSIGNED NOT NULL,
  nama VARCHAR(150) NOT NULL,
  deskripsi VARCHAR(255) NULL,
  wajib TINYINT(1) NOT NULL DEFAULT 1,
  tipe_berkas SET('pdf','jpg','png') NOT NULL DEFAULT 'pdf,jpg,png',
  maks_ukuran_kb INT UNSIGNED NOT NULL DEFAULT 2048,
  urutan SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_persyaratan_surat_jenis (jenis_surat_id, urutan),
  CONSTRAINT fk_persyaratan_surat_jenis FOREIGN KEY (jenis_surat_id) REFERENCES jenis_surat(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS template_surat (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  jenis_surat_id BIGINT UNSIGNED NOT NULL,
  versi INT UNSIGNED NOT NULL,
  judul VARCHAR(180) NOT NULL,
  konten_html MEDIUMTEXT NOT NULL,
  css_tambahan TEXT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_oleh BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_template_surat_jenis_versi (jenis_surat_id, versi),
  KEY idx_template_surat_aktif (jenis_surat_id, aktif),
  CONSTRAINT fk_template_surat_jenis FOREIGN KEY (jenis_surat_id) REFERENCES jenis_surat(id) ON DELETE RESTRICT,
  CONSTRAINT fk_template_surat_pembuat FOREIGN KEY (dibuat_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS template_variabel (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  template_id BIGINT UNSIGNED NOT NULL,
  token VARCHAR(50) NOT NULL,
  label VARCHAR(100) NOT NULL,
  sumber VARCHAR(80) NOT NULL,
  format VARCHAR(30) NULL,
  default_value VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_template_variabel_token (template_id, token),
  CONSTRAINT fk_template_variabel_template FOREIGN KEY (template_id) REFERENCES template_surat(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pengajuan_surat (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nomor_tiket VARCHAR(30) NOT NULL,
  pemohon_user_id BIGINT UNSIGNED NOT NULL,
  subjek_penduduk_id BIGINT UNSIGNED NOT NULL,
  jenis_surat_id BIGINT UNSIGNED NOT NULL,
  status ENUM('draft','diajukan','verifikasi','perlu_revisi','ditolak','draft_surat','menunggu_ttd','dikembalikan','ditandatangani','selesai','dibatalkan') NOT NULL DEFAULT 'draft',
  data_form JSON NOT NULL,
  catatan_pemohon TEXT NULL,
  catatan_petugas TEXT NULL,
  ditangani_oleh BIGINT UNSIGNED NULL,
  sla_due_at DATETIME NULL,
  diajukan_at DATETIME NULL,
  selesai_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pengajuan_surat_tiket (nomor_tiket),
  KEY idx_pengajuan_surat_status (status, diajukan_at),
  KEY idx_pengajuan_surat_pemohon (pemohon_user_id, created_at),
  KEY idx_pengajuan_surat_subjek (subjek_penduduk_id),
  KEY idx_pengajuan_surat_jenis (jenis_surat_id),
  KEY idx_pengajuan_surat_petugas (ditangani_oleh),
  CONSTRAINT fk_pengajuan_surat_pemohon FOREIGN KEY (pemohon_user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_pengajuan_surat_subjek FOREIGN KEY (subjek_penduduk_id) REFERENCES penduduk(id) ON DELETE RESTRICT,
  CONSTRAINT fk_pengajuan_surat_jenis FOREIGN KEY (jenis_surat_id) REFERENCES jenis_surat(id) ON DELETE RESTRICT,
  CONSTRAINT fk_pengajuan_surat_petugas FOREIGN KEY (ditangani_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS berkas_surat (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pengajuan_id BIGINT UNSIGNED NOT NULL,
  persyaratan_id BIGINT UNSIGNED NULL,
  nama_asli VARCHAR(255) NOT NULL,
  path VARCHAR(255) NOT NULL,
  mime VARCHAR(80) NOT NULL,
  ukuran_bytes INT UNSIGNED NOT NULL,
  sha256 CHAR(64) NOT NULL,
  status_verifikasi ENUM('menunggu','valid','tidak_valid') NOT NULL DEFAULT 'menunggu',
  catatan TEXT NULL,
  diunggah_oleh BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_berkas_surat_pengajuan (pengajuan_id),
  KEY idx_berkas_surat_persyaratan (persyaratan_id),
  CONSTRAINT fk_berkas_surat_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_surat(id) ON DELETE CASCADE,
  CONSTRAINT fk_berkas_surat_persyaratan FOREIGN KEY (persyaratan_id) REFERENCES persyaratan_surat(id) ON DELETE RESTRICT,
  CONSTRAINT fk_berkas_surat_pengunggah FOREIGN KEY (diunggah_oleh) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS riwayat_status_surat (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pengajuan_id BIGINT UNSIGNED NOT NULL,
  dari_status VARCHAR(30) NULL,
  ke_status VARCHAR(30) NOT NULL,
  oleh_user_id BIGINT UNSIGNED NULL,
  catatan TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_riwayat_status_surat_pengajuan (pengajuan_id, created_at),
  KEY idx_riwayat_status_surat_user (oleh_user_id),
  CONSTRAINT fk_riwayat_status_surat_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_surat(id) ON DELETE CASCADE,
  CONSTRAINT fk_riwayat_status_surat_user FOREIGN KEY (oleh_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dokumen_surat (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pengajuan_id BIGINT UNSIGNED NOT NULL,
  versi INT UNSIGNED NOT NULL,
  template_id BIGINT UNSIGNED NOT NULL,
  nomor_surat VARCHAR(80) NULL,
  konten_html MEDIUMTEXT NOT NULL,
  hash_sha256 CHAR(64) NOT NULL,
  status ENUM('draft','menunggu_ttd','final','dicabut') NOT NULL DEFAULT 'draft',
  dibuat_oleh BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dokumen_surat_pengajuan_versi (pengajuan_id, versi),
  UNIQUE KEY uq_dokumen_surat_nomor (nomor_surat),
  KEY idx_dokumen_surat_status (status),
  CONSTRAINT fk_dokumen_surat_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_surat(id) ON DELETE RESTRICT,
  CONSTRAINT fk_dokumen_surat_template FOREIGN KEY (template_id) REFERENCES template_surat(id) ON DELETE RESTRICT,
  CONSTRAINT fk_dokumen_surat_pembuat FOREIGN KEY (dibuat_oleh) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agenda_surat_keluar (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  dokumen_surat_id BIGINT UNSIGNED NOT NULL,
  no_agenda INT UNSIGNED NOT NULL,
  tahun SMALLINT UNSIGNED NOT NULL,
  tanggal_surat DATE NOT NULL,
  tujuan VARCHAR(200) NOT NULL,
  perihal VARCHAR(255) NOT NULL,
  keterangan TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_agenda_surat_dokumen (dokumen_surat_id),
  UNIQUE KEY uq_agenda_surat_tahun_nomor (tahun, no_agenda),
  CONSTRAINT fk_agenda_surat_dokumen FOREIGN KEY (dokumen_surat_id) REFERENCES dokumen_surat(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS program_bansos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode VARCHAR(30) NOT NULL,
  nama VARCHAR(150) NOT NULL,
  penyelenggara VARCHAR(100) NOT NULL DEFAULT 'Pemerintah Desa Sukamaju',
  deskripsi TEXT NULL,
  jenis_bantuan ENUM('tunai','barang','jasa') NOT NULL DEFAULT 'tunai',
  nilai_per_penerima DECIMAL(14,2) NULL,
  periode_nama VARCHAR(50) NOT NULL,
  tahun SMALLINT UNSIGNED NOT NULL,
  kuota INT UNSIGNED NOT NULL DEFAULT 0,
  buka_at DATETIME NOT NULL,
  tutup_at DATETIME NOT NULL,
  ambang_kelayakan DECIMAL(5,2) NOT NULL DEFAULT 60.00,
  status ENUM('draft','dibuka','ditutup','verifikasi','ditetapkan','disalurkan','selesai') NOT NULL DEFAULT 'draft',
  ikon VARCHAR(40) NOT NULL DEFAULT 'heart-handshake',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_program_bansos_kode (kode),
  KEY idx_program_bansos_status_periode (status, buka_at, tutup_at),
  KEY idx_program_bansos_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS persyaratan_bansos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  program_id BIGINT UNSIGNED NOT NULL,
  nama VARCHAR(150) NOT NULL,
  deskripsi VARCHAR(255) NULL,
  wajib TINYINT(1) NOT NULL DEFAULT 1,
  tipe_berkas SET('pdf','jpg','png') NOT NULL DEFAULT 'pdf,jpg,png',
  maks_ukuran_kb INT UNSIGNED NOT NULL DEFAULT 2048,
  urutan SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_persyaratan_bansos_program (program_id, urutan),
  CONSTRAINT fk_persyaratan_bansos_program FOREIGN KEY (program_id) REFERENCES program_bansos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kriteria_bansos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  program_id BIGINT UNSIGNED NOT NULL,
  kode VARCHAR(30) NOT NULL,
  nama VARCHAR(150) NOT NULL,
  bobot DECIMAL(5,2) NOT NULL,
  jenis_input ENUM('pilihan','angka') NOT NULL DEFAULT 'pilihan',
  urutan SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kriteria_bansos_program_kode (program_id, kode),
  KEY idx_kriteria_bansos_program (program_id, urutan),
  CONSTRAINT fk_kriteria_bansos_program FOREIGN KEY (program_id) REFERENCES program_bansos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS opsi_kriteria_bansos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kriteria_id BIGINT UNSIGNED NOT NULL,
  label VARCHAR(150) NOT NULL,
  skor DECIMAL(5,2) NOT NULL,
  urutan SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_opsi_kriteria_bansos_kriteria (kriteria_id, urutan),
  CONSTRAINT fk_opsi_kriteria_bansos_kriteria FOREIGN KEY (kriteria_id) REFERENCES kriteria_bansos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pendaftaran_bansos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nomor_tiket VARCHAR(30) NOT NULL,
  program_id BIGINT UNSIGNED NOT NULL,
  kk_id BIGINT UNSIGNED NOT NULL,
  pemohon_user_id BIGINT UNSIGNED NOT NULL,
  status ENUM('draft','diajukan','verifikasi_berkas','perlu_revisi','ditolak','survey','penilaian','menunggu_penetapan','layak_ditetapkan','tidak_layak','ditetapkan','disalurkan','selesai','dibatalkan') NOT NULL DEFAULT 'draft',
  data_form JSON NOT NULL,
  catatan_petugas TEXT NULL,
  diajukan_at DATETIME NULL,
  selesai_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pendaftaran_bansos_tiket (nomor_tiket),
  UNIQUE KEY uq_pendaftaran_bansos_program_kk (program_id, kk_id),
  KEY idx_pendaftaran_bansos_status (status, diajukan_at),
  KEY idx_pendaftaran_bansos_pemohon (pemohon_user_id, created_at),
  CONSTRAINT fk_pendaftaran_bansos_program FOREIGN KEY (program_id) REFERENCES program_bansos(id) ON DELETE RESTRICT,
  CONSTRAINT fk_pendaftaran_bansos_kk FOREIGN KEY (kk_id) REFERENCES kartu_keluarga(id) ON DELETE RESTRICT,
  CONSTRAINT fk_pendaftaran_bansos_pemohon FOREIGN KEY (pemohon_user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS berkas_bansos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pendaftaran_id BIGINT UNSIGNED NOT NULL,
  persyaratan_id BIGINT UNSIGNED NULL,
  jenis_berkas ENUM('persyaratan','survey') NOT NULL DEFAULT 'persyaratan',
  nama_asli VARCHAR(255) NOT NULL,
  path VARCHAR(255) NOT NULL,
  mime VARCHAR(80) NOT NULL,
  ukuran_bytes INT UNSIGNED NOT NULL,
  sha256 CHAR(64) NOT NULL,
  status_verifikasi ENUM('menunggu','valid','tidak_valid') NOT NULL DEFAULT 'menunggu',
  catatan TEXT NULL,
  diunggah_oleh BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_berkas_bansos_pendaftaran (pendaftaran_id),
  KEY idx_berkas_bansos_persyaratan (persyaratan_id),
  CONSTRAINT fk_berkas_bansos_pendaftaran FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran_bansos(id) ON DELETE CASCADE,
  CONSTRAINT fk_berkas_bansos_persyaratan FOREIGN KEY (persyaratan_id) REFERENCES persyaratan_bansos(id) ON DELETE RESTRICT,
  CONSTRAINT fk_berkas_bansos_pengunggah FOREIGN KEY (diunggah_oleh) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS riwayat_status_bansos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pendaftaran_id BIGINT UNSIGNED NOT NULL,
  dari_status VARCHAR(30) NULL,
  ke_status VARCHAR(30) NOT NULL,
  oleh_user_id BIGINT UNSIGNED NULL,
  catatan TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_riwayat_status_bansos_pendaftaran (pendaftaran_id, created_at),
  CONSTRAINT fk_riwayat_status_bansos_pendaftaran FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran_bansos(id) ON DELETE CASCADE,
  CONSTRAINT fk_riwayat_status_bansos_user FOREIGN KEY (oleh_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS survey_bansos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pendaftaran_id BIGINT UNSIGNED NOT NULL,
  petugas_user_id BIGINT UNSIGNED NOT NULL,
  jadwal_at DATETIME NOT NULL,
  status ENUM('terjadwal','selesai','batal') NOT NULL DEFAULT 'terjadwal',
  hasil_ringkasan TEXT NULL,
  kondisi_rumah ENUM('permanen','semi_permanen','tidak_permanen') NULL,
  rekomendasi ENUM('layak','tidak_layak','perlu_kaji_ulang') NULL,
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL,
  selesai_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_survey_bansos_pendaftaran (pendaftaran_id, jadwal_at),
  KEY idx_survey_bansos_petugas (petugas_user_id, jadwal_at),
  CONSTRAINT fk_survey_bansos_pendaftaran FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran_bansos(id) ON DELETE CASCADE,
  CONSTRAINT fk_survey_bansos_petugas FOREIGN KEY (petugas_user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS penilaian_bansos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pendaftaran_id BIGINT UNSIGNED NOT NULL,
  penilai_user_id BIGINT UNSIGNED NOT NULL,
  total_skor DECIMAL(6,2) NOT NULL DEFAULT 0,
  hasil ENUM('layak','tidak_layak') NOT NULL DEFAULT 'tidak_layak',
  catatan TEXT NULL,
  status ENUM('draft','final') NOT NULL DEFAULT 'draft',
  final_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_penilaian_bansos_pendaftaran (pendaftaran_id),
  KEY idx_penilaian_bansos_penilai (penilai_user_id),
  CONSTRAINT fk_penilaian_bansos_pendaftaran FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran_bansos(id) ON DELETE CASCADE,
  CONSTRAINT fk_penilaian_bansos_penilai FOREIGN KEY (penilai_user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS penilaian_bansos_detail (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  penilaian_id BIGINT UNSIGNED NOT NULL,
  kriteria_id BIGINT UNSIGNED NOT NULL,
  opsi_id BIGINT UNSIGNED NULL,
  skor DECIMAL(5,2) NOT NULL,
  nilai_terbobot DECIMAL(6,2) NOT NULL,
  catatan VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_penilaian_bansos_detail_kriteria (penilaian_id, kriteria_id),
  KEY idx_penilaian_bansos_detail_opsi (opsi_id),
  CONSTRAINT fk_penilaian_bansos_detail_penilaian FOREIGN KEY (penilaian_id) REFERENCES penilaian_bansos(id) ON DELETE CASCADE,
  CONSTRAINT fk_penilaian_bansos_detail_kriteria FOREIGN KEY (kriteria_id) REFERENCES kriteria_bansos(id) ON DELETE RESTRICT,
  CONSTRAINT fk_penilaian_bansos_detail_opsi FOREIGN KEY (opsi_id) REFERENCES opsi_kriteria_bansos(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sk_bansos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  program_id BIGINT UNSIGNED NOT NULL,
  nomor_sk VARCHAR(80) NULL,
  judul VARCHAR(180) NOT NULL,
  tanggal_sk DATE NULL,
  status ENUM('draft','menunggu_approval','disetujui','dikembalikan','ditolak') NOT NULL DEFAULT 'draft',
  diajukan_oleh BIGINT UNSIGNED NOT NULL,
  catatan_kades TEXT NULL,
  hash_sha256 CHAR(64) NULL,
  konten_html MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sk_bansos_nomor (nomor_sk),
  KEY idx_sk_bansos_program_status (program_id, status),
  CONSTRAINT fk_sk_bansos_program FOREIGN KEY (program_id) REFERENCES program_bansos(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sk_bansos_pembuat FOREIGN KEY (diajukan_oleh) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sk_bansos_penerima (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sk_id BIGINT UNSIGNED NOT NULL,
  pendaftaran_id BIGINT UNSIGNED NOT NULL,
  peringkat INT UNSIGNED NOT NULL,
  total_skor DECIMAL(6,2) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sk_bansos_penerima_pendaftaran (pendaftaran_id),
  KEY idx_sk_bansos_penerima_sk_peringkat (sk_id, peringkat),
  CONSTRAINT fk_sk_bansos_penerima_sk FOREIGN KEY (sk_id) REFERENCES sk_bansos(id) ON DELETE CASCADE,
  CONSTRAINT fk_sk_bansos_penerima_pendaftaran FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran_bansos(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sanggah_bansos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pendaftaran_id BIGINT UNSIGNED NOT NULL,
  pengaju_user_id BIGINT UNSIGNED NOT NULL,
  alasan TEXT NOT NULL,
  status ENUM('diajukan','diproses','diterima','ditolak') NOT NULL DEFAULT 'diajukan',
  tanggapan TEXT NULL,
  diputus_oleh BIGINT UNSIGNED NULL,
  diputus_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sanggah_bansos_pendaftaran (pendaftaran_id, status),
  KEY idx_sanggah_bansos_pengaju (pengaju_user_id),
  CONSTRAINT fk_sanggah_bansos_pendaftaran FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran_bansos(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sanggah_bansos_pengaju FOREIGN KEY (pengaju_user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sanggah_bansos_pemutus FOREIGN KEY (diputus_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS penyaluran_bansos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sk_penerima_id BIGINT UNSIGNED NOT NULL,
  tahap TINYINT UNSIGNED NOT NULL DEFAULT 1,
  tanggal_salur DATE NOT NULL,
  nominal DECIMAL(14,2) NULL,
  bentuk VARCHAR(100) NULL,
  status ENUM('terjadwal','tersalur','gagal') NOT NULL DEFAULT 'terjadwal',
  penerima_nama VARCHAR(150) NULL,
  bukti_path VARCHAR(255) NULL,
  catatan TEXT NULL,
  disalurkan_oleh BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_penyaluran_bansos_penerima_tahap (sk_penerima_id, tahap),
  KEY idx_penyaluran_bansos_tanggal_status (tanggal_salur, status),
  CONSTRAINT fk_penyaluran_bansos_penerima FOREIGN KEY (sk_penerima_id) REFERENCES sk_bansos_penerima(id) ON DELETE RESTRICT,
  CONSTRAINT fk_penyaluran_bansos_user FOREIGN KEY (disalurkan_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tanda_tangan_digital (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  dokumen_surat_id BIGINT UNSIGNED NULL,
  sk_bansos_id BIGINT UNSIGNED NULL,
  penandatangan_user_id BIGINT UNSIGNED NOT NULL,
  hash_dokumen CHAR(64) NOT NULL,
  signature CHAR(64) NOT NULL,
  verify_token CHAR(32) NOT NULL,
  status ENUM('valid','dicabut') NOT NULL DEFAULT 'valid',
  ditandatangani_at DATETIME NOT NULL,
  dicabut_at DATETIME NULL,
  alasan_cabut TEXT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tanda_tangan_verify_token (verify_token),
  KEY idx_tanda_tangan_dokumen (dokumen_surat_id),
  KEY idx_tanda_tangan_sk (sk_bansos_id),
  KEY idx_tanda_tangan_penandatangan (penandatangan_user_id),
  CONSTRAINT fk_tanda_tangan_dokumen FOREIGN KEY (dokumen_surat_id) REFERENCES dokumen_surat(id) ON DELETE RESTRICT,
  CONSTRAINT fk_tanda_tangan_sk FOREIGN KEY (sk_bansos_id) REFERENCES sk_bansos(id) ON DELETE RESTRICT,
  CONSTRAINT fk_tanda_tangan_user FOREIGN KEY (penandatangan_user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS penomoran (
  kunci VARCHAR(80) NOT NULL,
  nilai BIGINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (kunci)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lpj (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  periode_awal DATE NOT NULL,
  periode_akhir DATE NOT NULL,
  jenis ENUM('pelayanan','bansos','gabungan') NOT NULL,
  judul VARCHAR(180) NOT NULL,
  ringkasan_html MEDIUMTEXT NOT NULL,
  data_json JSON NOT NULL,
  status ENUM('draft','final') NOT NULL DEFAULT 'draft',
  dibuat_oleh BIGINT UNSIGNED NOT NULL,
  final_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_lpj_periode_jenis (periode_awal, periode_akhir, jenis),
  KEY idx_lpj_status (status),
  CONSTRAINT fk_lpj_pembuat FOREIGN KEY (dibuat_oleh) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS backup_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_file VARCHAR(255) NOT NULL,
  ukuran_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  jenis ENUM('manual','terjadwal') NOT NULL DEFAULT 'manual',
  status ENUM('berhasil','gagal') NOT NULL,
  dibuat_oleh BIGINT UNSIGNED NULL,
  catatan TEXT NULL,
  sha256 CHAR(64) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_backup_log_created (created_at),
  KEY idx_backup_log_status (status),
  CONSTRAINT fk_backup_log_user FOREIGN KEY (dibuat_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faq (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kategori VARCHAR(60) NOT NULL,
  pertanyaan VARCHAR(255) NOT NULL,
  jawaban TEXT NOT NULL,
  urutan SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_faq_aktif_kategori_urutan (aktif, kategori, urutan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS halaman_statis (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(60) NOT NULL,
  judul VARCHAR(180) NOT NULL,
  konten_html MEDIUMTEXT NOT NULL,
  versi INT UNSIGNED NOT NULL DEFAULT 1,
  diperbarui_oleh BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_halaman_statis_slug (slug),
  CONSTRAINT fk_halaman_statis_user FOREIGN KEY (diperbarui_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;