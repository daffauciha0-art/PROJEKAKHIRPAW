SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

-- Anggota 6 mengerjakan fondasi database dan administrasi sistem A6.1-A6.10.
-- Skema juga menjadi data dasar untuk layanan Anggota 1-A5 beserta seluruh 60 interface.
-- Berkas ini mendefinisikan tabel inti, relasi, indeks, dan batasan data portal.

CREATE TABLE IF NOT EXISTS roles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode VARCHAR(30) NOT NULL,
  nama VARCHAR(80) NOT NULL,
  deskripsi VARCHAR(255) NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_kode (kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wilayah (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  induk_id BIGINT UNSIGNED NULL,
  tingkat ENUM('dusun','rw','rt') NOT NULL,
  kode VARCHAR(20) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  kepala_nama VARCHAR(100) NULL,
  kepala_telepon VARCHAR(20) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wilayah_kode (induk_id, tingkat, kode),
  KEY idx_wilayah_induk (induk_id),
  CONSTRAINT fk_wilayah_induk FOREIGN KEY (induk_id) REFERENCES wilayah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kartu_keluarga (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_kk CHAR(16) NOT NULL,
  kepala_penduduk_id BIGINT UNSIGNED NULL,
  wilayah_id BIGINT UNSIGNED NOT NULL,
  alamat VARCHAR(255) NOT NULL,
  kode_pos VARCHAR(10) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kartu_keluarga_no_kk (no_kk),
  KEY idx_kartu_keluarga_wilayah (wilayah_id),
  CONSTRAINT fk_kartu_keluarga_wilayah FOREIGN KEY (wilayah_id) REFERENCES wilayah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS penduduk (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nik CHAR(16) NOT NULL,
  kk_id BIGINT UNSIGNED NOT NULL,
  nama VARCHAR(150) NOT NULL,
  jenis_kelamin ENUM('L','P') NOT NULL,
  tempat_lahir VARCHAR(100) NOT NULL DEFAULT '',
  tanggal_lahir DATE NOT NULL DEFAULT '2000-01-01',
  agama ENUM('Islam','Kristen','Katolik','Hindu','Buddha','Konghucu','Lainnya') NOT NULL DEFAULT 'Lainnya',
  status_perkawinan ENUM('belum_kawin','kawin','cerai_hidup','cerai_mati') NOT NULL DEFAULT 'belum_kawin',
  hubungan_keluarga ENUM('kepala_keluarga','istri','anak','menantu','cucu','orang_tua','mertua','famili_lain','lainnya') NOT NULL DEFAULT 'lainnya',
  pendidikan VARCHAR(50) NULL,
  pekerjaan VARCHAR(100) NULL,
  kewarganegaraan VARCHAR(30) NOT NULL DEFAULT 'WNI',
  nama_ayah VARCHAR(150) NULL,
  nama_ibu VARCHAR(150) NULL,
  telepon VARCHAR(20) NULL,
  email VARCHAR(150) NULL,
  status_hidup ENUM('hidup','meninggal','pindah') NOT NULL DEFAULT 'hidup',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_penduduk_nik (nik),
  KEY idx_penduduk_kk (kk_id),
  KEY idx_penduduk_nama (nama),
  CONSTRAINT fk_penduduk_kk FOREIGN KEY (kk_id) REFERENCES kartu_keluarga(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_id INT UNSIGNED NOT NULL,
  penduduk_id BIGINT UNSIGNED NULL,
  nik CHAR(16) NULL,
  email VARCHAR(150) NOT NULL,
  telepon VARCHAR(20) NULL,
  nama VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('pending','aktif','suspend','ditolak') NOT NULL DEFAULT 'pending',
  email_verified_at DATETIME NULL,
  telepon_verified_at DATETIME NULL,
  foto_ktp_path VARCHAR(255) NULL,
  selfie_ktp_path VARCHAR(255) NULL,
  foto_profil_path VARCHAR(255) NULL,
  ttd_passphrase_hash VARCHAR(255) NULL,
  ttd_passphrase_set_at DATETIME NULL,
  last_login_at DATETIME NULL,
  last_login_ip VARCHAR(45) NULL,
  password_changed_at DATETIME NULL,
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_penduduk (penduduk_id),
  UNIQUE KEY uq_users_nik (nik),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_status (role_id, status),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id),
  CONSTRAINT fk_users_penduduk FOREIGN KEY (penduduk_id) REFERENCES penduduk(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS otp_codes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  tujuan ENUM('verifikasi_email','verifikasi_telepon','reset_password','ubah_kontak') NOT NULL,
  kanal ENUM('email','sms') NOT NULL DEFAULT 'email',
  kode_hash CHAR(64) NOT NULL,
  percobaan TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_otp_user_tujuan (user_id, tujuan, used_at),
  CONSTRAINT fk_otp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS percobaan_autentikasi (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identifier VARCHAR(150) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  berhasil TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_percobaan_identifier (identifier, created_at),
  KEY idx_percobaan_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_password_resets_token (token_hash),
  KEY idx_password_resets_user (user_id, used_at),
  CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NULL,
  peran VARCHAR(30) NULL,
  aksi VARCHAR(60) NOT NULL,
  entitas VARCHAR(60) NULL,
  entitas_id BIGINT NULL,
  deskripsi VARCHAR(255) NOT NULL,
  data_sebelum JSON NULL,
  data_sesudah JSON NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_created (created_at),
  KEY idx_audit_entitas (entitas, entitas_id),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pengaturan_sistem (
  kunci VARCHAR(80) NOT NULL,
  nilai TEXT NOT NULL,
  tipe ENUM('string','int','bool','json') NOT NULL DEFAULT 'string',
  grup VARCHAR(40) NOT NULL DEFAULT 'app',
  label VARCHAR(150) NOT NULL DEFAULT '',
  deskripsi VARCHAR(255) NULL,
  diubah_oleh BIGINT UNSIGNED NULL,
  PRIMARY KEY (kunci),
  CONSTRAINT fk_pengaturan_user FOREIGN KEY (diubah_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifikasi (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  judul VARCHAR(150) NOT NULL,
  isi TEXT NOT NULL,
  tautan VARCHAR(255) NULL,
  jenis ENUM('info','sukses','peringatan','tindakan') NOT NULL DEFAULT 'info',
  dibaca_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifikasi_user_dibaca (user_id, dibaca_at),
  CONSTRAINT fk_notifikasi_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;