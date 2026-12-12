# Portal Pelayanan Masyarakat Terpadu (E-Government Desa/Kelurahan)

> **Blueprint teknis dan acuan implementasi** untuk AI Agent dan tim pengembang.
> PHP 8.1+ Native (Custom MVC) · MySQL 8.0+ (PDO Prepared Statements) · Native CSS3 (tanpa framework) · 6 Modul · 60 Interface Unik

| | |
|---|---|
| **Status dokumen** | v1.0 — Blueprint. Kode belum diimplementasi; progres dilacak di [Bagian 21](#21-tracker-progres-implementasi). |
| **Jenis proyek** | Tugas Proyek Akhir Warga (PAW) — 6 anggota tim x 10 interface = 60 interface |
| **Sumber kebenaran** | README ini. Bila asumsi agent bertentangan dengan README, **README yang menang**. |
| **Bahasa** | Dokumen dan UI: Bahasa Indonesia. Identifier teknis: Inggris. Domain/DB: Indonesia (lihat Bagian 6). |

---

## Daftar Isi

| # | Bagian | # | Bagian |
|---|---|---|---|
| 0 | [Cara Menggunakan Dokumen Ini](#0-cara-menggunakan-dokumen-ini) | 11 | [Workflow dan State Machine](#11-workflow-dan-state-machine) |
| 1 | [Ringkasan Proyek](#1-ringkasan-proyek) | 12 | [Katalog 60 Interface](#12-katalog-60-interface) |
| 2 | [Batasan Teknologi](#2-batasan-teknologi) | 13 | [Blueprint 6 Interface Representatif](#13-blueprint-6-interface-representatif) |
| 3 | [Keputusan Desain Final](#3-keputusan-desain-final) | 14 | [Keamanan](#14-keamanan) |
| 4 | [Arsitektur Sistem](#4-arsitektur-sistem) | 15 | [Design System dan Native CSS](#15-design-system-dan-native-css) |
| 5 | [Struktur Direktori](#5-struktur-direktori) | 16 | [Panduan Menjalankan](#16-panduan-menjalankan) |
| 6 | [Konvensi Kode](#6-konvensi-kode) | 17 | [Pembagian Kerja dan Git Workflow](#17-pembagian-kerja-dan-git-workflow) |
| 7 | [Skema Database](#7-skema-database) | 18 | [Protokol Build untuk AI Agent](#18-protokol-build-untuk-ai-agent) |
| 8 | [Seeder dan Data Demo](#8-seeder-dan-data-demo) | 19 | [QA dan Acceptance Checklist](#19-qa-dan-acceptance-checklist) |
| 9 | [Core MVC](#9-core-mvc) | 20 | [Lampiran](#20-lampiran) |
| 10 | [RBAC dan Permission](#10-rbac-dan-permission) | 21 | [Tracker Progres Implementasi](#21-tracker-progres-implementasi) |

---

## 0. Cara Menggunakan Dokumen Ini

**Untuk AI Agent (wajib dibaca berurutan):**

1. Baca **seluruh** dokumen sebelum menulis kode. Bagian 2, 3, 6, 14 berisi aturan keras.
2. Ikuti **fase build di Bagian 18** secara berurutan. Jangan melompat ke modul sebelum fondasi (Fase 0–3) selesai dan lulus verifikasi.
3. Setiap interface punya ID tetap (`A1.1` ... `A6.10`). ID dipakai di nama commit, komentar header view, dan [Tracker](#21-tracker-progres-implementasi). Perbarui centang tracker saat selesai.
4. Jika ada hal yang tidak dijelaskan, pilih opsi **paling sederhana yang konsisten dengan README**, lalu catat di `docs/DECISIONS.md` (jangan berhenti untuk bertanya kecuali konflik antar-aturan).

**Legenda:**

| Tanda | Arti |
|---|---|
| **P0** | Wajib ada dan berfungsi minimal. Seluruh 60 interface adalah P0. |
| **P1** | Penting; dikerjakan setelah seluruh P0 selesai. |
| **P2** | Opsional / nilai tambah. |
| **WAJIB** / **DILARANG** | Aturan keras; pelanggaran = tugas dianggap belum selesai. |
| `A3.8` | ID interface: **A**nggota 3, interface ke-8. |

**Prompt pembuka yang disarankan untuk agent:**

```text
Baca README.md sepenuhnya. Bangun proyek sesuai Bagian 18 (Fase 0 sampai 9) secara berurutan.
Patuhi Bagian 2 (batasan teknologi) dan Bagian 14 (keamanan) tanpa pengecualian.
Setelah tiap fase: jalankan perintah verifikasi fase tersebut, perbaiki sampai lulus,
centang Tracker (Bagian 21), lalu commit dengan format di Bagian 17. Jangan lanjut jika verifikasi gagal.
```

---

## 1. Ringkasan Proyek

**Tujuan:** portal layanan digital terpadu desa/kelurahan: warga mengajukan **surat keterangan** dan mendaftar **bantuan sosial (bansos)** secara daring; petugas memproses; Kepala Desa menyetujui dan menandatangani secara elektronik (QR yang dapat diverifikasi publik); Super Admin mengelola data kependudukan dan sistem.

**Fitur kunci:**

- Registrasi warga tervalidasi master kependudukan (NIK + No. KK + selfie KTP + OTP).
- Workflow surat: ajukan → verifikasi berkas → draft dari template dinamis → approval + TTD digital (passphrase) → surat ber-QR → verifikasi publik.
- Workflow bansos: pendaftaran → verifikasi berkas → survey lapangan → scoring kelayakan (matriks kriteria) → ranking → SK penetapan → penyaluran → sanggah.
- RBAC berbasis permission yang dapat diatur Super Admin; audit log append-only.
- Dashboard, laporan, grafik SVG, ekspor CSV, cetak A4, backup database, maintenance mode.

**Aktor dan modul (6 anggota = 6 modul):**

| Modul | Anggota | Aktor (role) | Prefix URL | Slug folder | Interface |
|---|---|---|---|---|---|
| M1 | Anggota 1 | Publik + Warga (portal, autentikasi, akun) | `/`, `/akun` | `portal` | A1.1–A1.10 |
| M2 | Anggota 2 | Warga (transaksi surat dan bansos) | `/warga` | `layanan` | A2.1–A2.10 |
| M3 | Anggota 3 | `operator_surat` | `/operator` | `operator` | A3.1–A3.10 |
| M4 | Anggota 4 | `pengelola_bansos` (verifikator dan pengelola) | `/pengelola` | `pengelola` | A4.1–A4.10 |
| M5 | Anggota 5 | `kepala_desa` (approver dan executive) | `/kades`, `/verifikasi` | `kades` | A5.1–A5.10 |
| M6 | Anggota 6 | `super_admin` | `/admin` | `admin` | A6.1–A6.10 |

---

## 2. Batasan Teknologi

### 2.1 Mandatori

| Aspek | Aturan |
|---|---|
| Bahasa/pola | **PHP 8.1+ Native**, arsitektur **MVC murni buatan sendiri**. `declare(strict_types=1);` di setiap file PHP. |
| Database | **MySQL 8.0+** (MariaDB ≥ 10.6 kompatibel), akses **hanya via PDO + Prepared Statements penuh**. |
| Styling | **100% Native CSS3**: Custom Properties, Flexbox, Grid. |
| JavaScript | Vanilla JS (ES2020), progressive enhancement. Tanpa inline script. |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`; opsional: `gd`, `zip` (impor XLSX). **Tanpa `intl`** (format tanggal Indonesia ditulis sendiri). |

### 2.2 DILARANG

- Framework PHP: Laravel, CodeIgniter, Symfony, CakePHP, Slim, Lumen, Yii, Phalcon, dan sejenisnya. **Composer tidak dipakai** (tidak ada `vendor/`, `composer.json`).
- Framework/UI kit CSS: Bootstrap, Tailwind, Bulma, Foundation, Materialize, Semantic UI, dan CDN CSS apa pun.
- Icon font/CDN (Font Awesome, Bootstrap Icons). Ikon = SVG sprite buatan sendiri (`public/img/icons.svg`).
- jQuery, React, Vue, Alpine, Chart.js, dan framework/library JS lain. Grafik = SVG inline dari PHP.
- Google Fonts/CDN eksternal apa pun. Font = system font stack (aplikasi harus jalan offline di XAMPP).
- Query SQL dengan string concatenation dari input user; `mysqli_*`; `$_GET/$_POST` dipakai langsung di controller; `echo` data tanpa escape.

### 2.3 Pustaka pihak ketiga yang diizinkan (di-vendor manual di `app/libs/`)

| Pustaka | Kegunaan | Prioritas | Fallback bila tidak bisa diunduh |
|---|---|---|---|
| `phpqrcode` (file tunggal, LGPL) | QR code surat/SK | P0 | Tulis encoder QR minimal sendiri (`QrService`, byte mode, level M) dan **verifikasi terbaca scanner**. |

Tidak ada pustaka PDF: "PDF" = halaman cetak A4 (`@media print`) yang disimpan via dialog cetak browser (Keputusan D-11).

---

## 3. Keputusan Desain Final

Keputusan di bawah **sudah final** (menutup ambiguitas pada spesifikasi awal). Jangan diubah tanpa mencatat di `docs/DECISIONS.md`.

| ID | Keputusan |
|---|---|
| D-01 | Role sistem (5): `warga`, `operator_surat`, `pengelola_bansos`, `kepala_desa`, `super_admin`. 1 user = 1 role. Guard route berbasis **permission** (bukan nama role). |
| D-02 | **Satu halaman login** (A1.2) untuk semua role; redirect ke dashboard sesuai role. Warga mendaftar mandiri (A1.3); akun staf dibuat Super Admin (A6.5). |
| D-03 | Registrasi hanya untuk NIK + No. KK yang **sudah ada di master `penduduk`**. Foto KTP + selfie KTP wajib, lalu OTP. Persetujuan admin diatur setting `registrasi.perlu_verifikasi_admin` (default `0` = aktif otomatis setelah OTP). |
| D-04 | Profil dan keamanan akun (A1.7, A1.8) dipakai **bersama semua role** di `/akun/profil` dan `/akun/keamanan` (tampilan menyesuaikan role). |
| D-05 | Prefix URL per role: `/warga`, `/operator`, `/pengelola`, `/kades`, `/admin`. Halaman publik tanpa prefix. |
| D-06 | Hanya **GET dan POST**; pola **Post/Redirect/Get**. Konvensi URL: `GET /x` daftar · `GET /x/buat` + `POST /x/buat` · `GET /x/{id}` detail · `GET /x/{id}/ubah` + `POST /x/{id}/ubah` · `POST /x/{id}/hapus` · `POST /x/{id}/<aksi>`. |
| D-07 | Zona waktu `Asia/Jakarta`; kolom waktu `DATETIME` (bukan `TIMESTAMP`); tampilan tanggal format Indonesia (`18 Oktober 2026`). |
| D-08 | **Soft delete** (`deleted_at`) untuk master: `penduduk`, `kartu_keluarga`, `users`, `jenis_surat`, `program_bansos`. Tabel riwayat, audit, TTD **tidak pernah dihapus**. |
| D-09 | Upload disimpan di `storage/uploads/` (**di luar webroot**), dilayani `FileController` dengan ACL per berkas. |
| D-10 | TTD digital = **HMAC-SHA256** atas hash SHA-256 dokumen + QR verifier publik. Ini simulasi akademik; produksi memakai sertifikat elektronik tersertifikasi (mis. BSrE). |
| D-11 | "PDF" = halaman cetak A4 (`@media print`, `@page A4`). QR = `phpqrcode` vendored. |
| D-12 | Grafik = SVG inline server-side (`app/helpers/chart.php`). "Peta sebaran RT/RW" = **tile map** CSS Grid (bukan peta geografis). |
| D-13 | **1 KK = 1 pendaftaran per program** (`UNIQUE(program_id, kk_id)`). Pembatalan = record yang sama dibuka kembali, bukan record baru. |
| D-14 | Scoring = **rata-rata tertimbang**: total bobot kriteria = 100; skor tiap opsi 0–100; `layak` bila total ≥ `ambang_kelayakan` program. |
| D-15 | Penomoran surat/SK/agenda **atomik** via tabel `penomoran` (idiom `LAST_INSERT_ID(expr)`), tanpa celah saat rollback. |
| D-16 | Perubahan skema setelah baseline: file migrasi `database/migrations/YYYYMMDD_HHMM_aN_deskripsi.sql` (append-only), dijalankan `bin/migrate.php`. `schema.sql` dibekukan setelah Milestone M0. |
| D-17 | CSP: `script-src 'self'` **WAJIB** (tanpa inline JS/`onclick=`). Target `style-src 'self'` (tanpa `style=""`); bila terlalu menghambat boleh `'unsafe-inline'` hanya untuk style, dicatat di DECISIONS.md. |
| D-18 | Notifikasi in-app (`notifikasi`). OTP/email memakai driver `log` di dev (kode ditulis ke `storage/logs/`; tampil di layar bila `APP_DEBUG=1`). |
| D-19 | **Segregation of duties**: `super_admin` tidak punya izin verifikasi/approval/TTD. |
| D-20 | Kepala Desa punya **passphrase TTD** terpisah dari password login (hash di `users.ttd_passphrase_hash`). |
| D-21 | Pagination server-side; default 10; opsi 10/25/50/100; query string `page`, `per_page`, `q`, `sort`, `dir`. |
| D-22 | Semua data demo **fiktif** (NIK prefix `3500`, bukan kode wilayah nyata). |
| D-23 | Ekspor tabular = CSV UTF-8 dengan BOM, pemisah `;` (aman untuk Excel locale Indonesia). Impor: CSV (P0), XLSX via `ZipArchive` + `SimpleXML` (P1). |
| D-24 | Satu interface = satu **view utama** bertanda `@interface Ax.y`; view pendukung memakai `@aux Ax.y`. |

---

## 4. Arsitektur Sistem

### 4.1 Siklus request

```mermaid
flowchart LR
    B["Browser"] --> A["Apache / php -S"]
    A -->|"rewrite"| F["public/index.php"]
    F --> APP["App::run"]
    APP --> GM["Middleware global: SecurityHeaders, Maintenance, Csrf"]
    GM --> R["Router::dispatch"]
    R --> RM["Middleware route: auth, perm, throttle"]
    RM --> C["Controller (tipis)"]
    C --> V["Validator"]
    C --> S["Service (logika bisnis)"]
    S --> M["Model"]
    M --> DB[("MySQL via PDO")]
    C --> VW["View + Layout"]
    VW --> RES["Response"]
```

### 4.2 Lapisan dan tanggung jawab

| Lapisan | Folder | Boleh | Dilarang |
|---|---|---|---|
| Route | `routes/aN_*.php` | Mendaftarkan URL → controller + middleware | Logika bisnis |
| Controller | `app/controllers/<modul>/` | Validasi input, panggil service/model, pilih view/redirect | SQL, HTML, kalkulasi bisnis |
| Service | `app/services/` | Logika bisnis, transaksi, workflow, kalkulasi | Output HTML, akses `$_POST` |
| Model | `app/models/` | **Semua SQL** (PDO prepared) untuk satu tabel/agregat | Logika tampilan, session |
| View | `app/views/` | HTML + `e()`, loop, kondisi sederhana | Query, logika bisnis |
| Core | `app/core/` | Infrastruktur MVC | Kode spesifik fitur |

### 4.3 Peta entitas (ringkas)

```mermaid
erDiagram
    wilayah ||--o{ wilayah : "induk"
    wilayah ||--o{ kartu_keluarga : "RT"
    kartu_keluarga ||--|{ penduduk : "anggota"
    penduduk ||--o| users : "akun"
    roles ||--o{ users : "peran"
    roles ||--o{ role_permissions : "punya"
    permissions ||--o{ role_permissions : "diberikan"
    users ||--o{ pengajuan_surat : "mengajukan"
    penduduk ||--o{ pengajuan_surat : "subjek"
    jenis_surat ||--o{ pengajuan_surat : "jenis"
    jenis_surat ||--o{ persyaratan_surat : "syarat"
    jenis_surat ||--o{ template_surat : "template"
    template_surat ||--o{ template_variabel : "variabel"
    pengajuan_surat ||--o{ berkas_surat : "berkas"
    pengajuan_surat ||--o{ riwayat_status_surat : "riwayat"
    pengajuan_surat ||--o{ dokumen_surat : "dokumen"
    dokumen_surat ||--o| tanda_tangan_digital : "TTD"
    pengajuan_surat ||--o| agenda_surat_keluar : "agenda"
    program_bansos ||--o{ persyaratan_bansos : "syarat"
    program_bansos ||--o{ kriteria_bansos : "kriteria"
    kriteria_bansos ||--o{ opsi_kriteria_bansos : "opsi"
    program_bansos ||--o{ pendaftaran_bansos : "pendaftar"
    kartu_keluarga ||--o{ pendaftaran_bansos : "KK"
    pendaftaran_bansos ||--o{ berkas_bansos : "berkas"
    pendaftaran_bansos ||--o{ survey_bansos : "survey"
    pendaftaran_bansos ||--o| penilaian_bansos : "nilai"
    penilaian_bansos ||--|{ penilaian_bansos_detail : "detail"
    program_bansos ||--o{ sk_bansos : "SK"
    sk_bansos ||--o{ sk_bansos_penerima : "penerima"
    pendaftaran_bansos ||--o| sk_bansos_penerima : "ditetapkan"
    sk_bansos ||--o| tanda_tangan_digital : "TTD"
    pendaftaran_bansos ||--o{ sanggah_bansos : "sanggah"
    pendaftaran_bansos ||--o{ penyaluran_bansos : "salur"
```

### 4.4 Alur tanggung jawab antar-aktor

```text
WARGA ──ajukan──▶ OPERATOR ──verifikasi + draft──▶ KEPALA DESA ──TTD──▶ WARGA (unduh) ──▶ PUBLIK (verifikasi QR)
WARGA ──daftar──▶ PENGELOLA (verifikasi → survey → scoring → ranking → ajukan SK) ──▶ KEPALA DESA (SK) ──▶ PENGELOLA (salur)
SUPER ADMIN: master penduduk/KK/wilayah, user & RBAC, audit, setting, backup (tidak ikut approval)
```

---

## 5. Struktur Direktori

Pohon di bawah adalah **daftar file wajib**. Setiap view utama memuat komentar header `@interface Ax.y`. Anotasi `# A3.8` menunjukkan interface yang dilayani.

```text
portal-desa/
├── README.md
├── .env.example
├── .gitignore
├── .htaccess                         # rewrite ke /public (akses via subfolder XAMPP)
├── .github/
│   ├── CODEOWNERS
│   └── pull_request_template.md
├── bin/
│   ├── generate-key.php              # membuat APP_KEY ke .env
│   ├── migrate.php                   # schema.sql + database/migrations/*.sql (catat di schema_migrations)
│   ├── seed.php                      # menjalankan database/seeders/*.php berurutan
│   ├── routes.php                    # cetak tabel seluruh route (method, path, handler, middleware)
│   ├── backup.php                    # backup via CLI (cron)
│   └── lint.sh                       # php -l semua file + aturan grep (Bagian 18.3)
├── config/
│   ├── app.php                       # nama, env, debug, url, timezone, key
│   ├── database.php
│   ├── security.php                  # session, password policy, throttle, CSP
│   ├── permissions.php               # katalog permission + default per role (sumber seeder)
│   ├── workflow.php                  # transisi status surat dan bansos (sumber tunggal)
│   ├── surat_sources.php             # registry sumber variabel template (A3.8)
│   └── menu/
│       ├── warga_portal.php          # menu A1
│       ├── warga_layanan.php         # menu A2
│       ├── operator.php              # menu A3
│       ├── pengelola.php             # menu A4
│       ├── kades.php                 # menu A5
│       └── admin.php                 # menu A6
├── database/
│   ├── schema.sql                    # baseline v1.0 (dibekukan setelah M0)
│   ├── migrations/                   # YYYYMMDD_HHMM_aN_deskripsi.sql
│   └── seeders/
│       ├── 001_roles_permissions.php
│       ├── 002_pengaturan_sistem.php
│       ├── 003_wilayah_penduduk.php
│       ├── 004_users.php
│       ├── 005_jenis_surat_template.php
│       ├── 006_program_bansos.php
│       ├── 007_konten_statis.php     # FAQ, syarat & ketentuan, kebijakan privasi
│       └── 008_data_demo_transaksi.php
├── public/                           # satu-satunya folder yang diakses web
│   ├── index.php                     # front controller
│   ├── router.php                    # router untuk `php -S`
│   ├── .htaccess
│   ├── favicon.svg
│   ├── css/
│   │   ├── style.css                 # design system global (Bagian 15)
│   │   ├── surat.css                 # kertas A4 + cetak
│   │   └── modules/{portal,layanan,operator,pengelola,kades,admin}.css
│   ├── js/
│   │   ├── app.js                    # komponen global (sidebar, dialog, repeater, dropzone, dll.)
│   │   └── modules/{portal,layanan,operator,pengelola,kades,admin}.js
│   └── img/{icons.svg,logo.svg,hero.svg}
├── routes/
│   ├── a1_portal.php                 # Anggota 1
│   ├── a2_layanan.php                # Anggota 2
│   ├── a3_operator.php               # Anggota 3
│   ├── a4_pengelola.php              # Anggota 4
│   ├── a5_kades.php                  # Anggota 5
│   └── a6_admin.php                  # Anggota 6
├── app/
│   ├── core/                         # BEKU setelah Fase 1 (milik Integrator)
│   │   ├── Autoloader.php  Env.php  Config.php  Logger.php  Cache.php
│   │   ├── Database.php              # Singleton PDO
│   │   ├── Request.php  Response.php  Session.php  Csrf.php
│   │   ├── Router.php  App.php       # router + front controller
│   │   ├── Controller.php  Model.php  View.php
│   │   ├── Validator.php  ValidationException.php  HttpException.php
│   │   └── Auth.php
│   ├── helpers/
│   │   ├── functions.php             # e(), url(), asset(), old(), csrf_field(), can(), flash(), ...
│   │   ├── format.php                # tgl_id(), rupiah(), mask_nik(), umur(), romawi(), ...
│   │   └── chart.php                 # bar/line/donut SVG
│   ├── middleware/
│   │   ├── AuthMiddleware.php  GuestMiddleware.php  PermissionMiddleware.php
│   │   ├── CsrfMiddleware.php  ThrottleMiddleware.php
│   │   └── MaintenanceMiddleware.php  SecurityHeadersMiddleware.php
│   ├── models/                       # model dasar bersama (satu pemilik per file, Bagian 17.3)
│   │   ├── User.php Role.php Permission.php OtpCode.php PasswordReset.php PercobaanAutentikasi.php Notifikasi.php
│   │   ├── Wilayah.php KartuKeluarga.php Penduduk.php
│   │   ├── JenisSurat.php PersyaratanSurat.php TemplateSurat.php TemplateVariabel.php
│   │   ├── PengajuanSurat.php BerkasSurat.php RiwayatStatusSurat.php DokumenSurat.php
│   │   ├── TandaTanganDigital.php AgendaSuratKeluar.php Penomoran.php
│   │   ├── ProgramBansos.php PersyaratanBansos.php KriteriaBansos.php OpsiKriteriaBansos.php
│   │   ├── PendaftaranBansos.php BerkasBansos.php SurveyBansos.php
│   │   ├── PenilaianBansos.php PenilaianBansosDetail.php SkBansos.php SkBansosPenerima.php
│   │   ├── SanggahBansos.php PenyaluranBansos.php RiwayatStatusBansos.php
│   │   ├── Lpj.php AuditLog.php PengaturanSistem.php BackupLog.php Faq.php HalamanStatis.php
│   │   └── {portal,layanan,operator,pengelola,kades,admin}/   # model turunan khusus modul
│   ├── services/
│   │   ├── AuthService.php           # attempt, register, otp, reset, changePassword
│   │   ├── NotificationService.php   # notify(), notifyRole(), notifyPermission()
│   │   ├── AuditService.php          # log()
│   │   ├── UploadService.php         # validasi + simpan berkas
│   │   ├── SuratWorkflow.php  BansosWorkflow.php   # transisi status (baca config/workflow.php)
│   │   ├── NomorService.php          # penomoran atomik + format nomor surat
│   │   ├── SuratRenderer.php         # token → nilai, sanitasi HTML template
│   │   ├── SignatureService.php      # sign(), verify(), revoke()
│   │   ├── QrService.php             # svg()
│   │   ├── ScoringService.php        # hitung skor tertimbang
│   │   ├── ExportService.php  ImportService.php  BackupService.php
│   │   └── SettingService.php        # get/set pengaturan (cache)
│   ├── controllers/
│   │   ├── shared/   FileController.php  NotifikasiController.php
│   │   ├── portal/   HomeController AuthController PasswordController OtpController DashboardController
│   │   │             ProfilController KeamananController BantuanController HalamanController
│   │   ├── layanan/  KatalogSuratController PengajuanSuratController BerkasSuratController
│   │   │             KatalogBansosController PendaftaranBansosController RiwayatPengajuanController
│   │   │             DokumenSuratController
│   │   ├── operator/ DashboardController PengajuanMasukController VerifikasiController DraftSuratController
│   │   │             JenisSuratController TemplateController LaporanController AgendaController
│   │   ├── pengelola/ DashboardController PendaftarController PenilaianController SurveyController
│   │   │             ProgramController RankingController SanggahController PenyaluranController
│   │   ├── kades/    DashboardController ApprovalSuratController ApprovalBansosController
│   │   │             RiwayatTtdController VerifierController AnalyticsController
│   │   │             RingkasanBansosController LpjController
│   │   └── admin/    DashboardController PendudukController ImporController KartuKeluargaController
│   │                 UserController RoleController WilayahController AuditLogController
│   │                 PengaturanController BackupController
│   ├── views/
│   │   ├── layouts/  public.php auth.php app.php print.php blank.php
│   │   ├── partials/ flash.php pagination.php breadcrumb.php sidebar.php topbar.php status_badge.php
│   │   │             empty_state.php timeline.php stepper.php stat_card.php table_toolbar.php
│   │   │             paper_a4.php dialog_confirm.php dropzone.php file_viewer.php
│   │   │             form/{field.php,select.php,textarea.php,checkbox.php,repeater.php}
│   │   ├── errors/   403.php 404.php 419.php 429.php 500.php 503.php
│   │   ├── portal/
│   │   │   ├── home/index.php                # A1.1
│   │   │   ├── auth/{login,register,forgot,reset,otp}.php   # A1.2, A1.3, A1.4 (+reset @aux), A1.5
│   │   │   ├── dashboard/index.php           # A1.6
│   │   │   ├── profil/index.php              # A1.7
│   │   │   ├── keamanan/index.php            # A1.8
│   │   │   ├── bantuan/index.php             # A1.9
│   │   │   └── halaman/legal.php             # A1.10
│   │   ├── layanan/
│   │   │   ├── surat/{katalog,form_umum,form_nikah_pindah,berkas,tracking,dokumen}.php   # A2.1 A2.2 A2.3 A2.4 A2.8 A2.10
│   │   │   ├── bansos/{katalog,form_daftar,tracking}.php                                # A2.5 A2.6 A2.9
│   │   │   └── pengajuan/index.php                                                      # A2.7
│   │   ├── operator/
│   │   │   ├── dashboard/index.php           # A3.1
│   │   │   ├── pengajuan/{index,detail,tolak}.php          # A3.2 A3.3 A3.4
│   │   │   ├── draft/editor.php              # A3.5
│   │   │   ├── jenis_surat/{index,form}.php  # A3.6 A3.7
│   │   │   ├── template/configurator.php     # A3.8
│   │   │   ├── laporan/index.php             # A3.9
│   │   │   └── agenda/{index,cetak}.php      # A3.10
│   │   ├── pengelola/
│   │   │   ├── dashboard/index.php           # A4.1
│   │   │   ├── pendaftar/{index,verifikasi}.php            # A4.2 A4.3
│   │   │   ├── penilaian/form.php            # A4.4
│   │   │   ├── survey/form.php               # A4.5
│   │   │   ├── program/{index,form}.php      # A4.6 A4.7
│   │   │   ├── ranking/index.php             # A4.8
│   │   │   ├── sanggah/{form,index,proses}.php             # A4.9 (+index, proses @aux)
│   │   │   └── penyaluran/{laporan,cetak}.php              # A4.10
│   │   ├── kades/
│   │   │   ├── dashboard/index.php           # A5.1
│   │   │   ├── approval_surat/{index,detail}.php           # A5.2 A5.3
│   │   │   ├── approval_bansos/{index,detail}.php          # A5.4 A5.5
│   │   │   ├── riwayat/index.php             # A5.6
│   │   │   ├── verifier/{hasil,form}.php     # A5.7 (layout public)
│   │   │   ├── analytics/index.php           # A5.8
│   │   │   ├── ringkasan_bansos/index.php    # A5.9
│   │   │   └── lpj/{index,cetak}.php         # A5.10
│   │   └── admin/
│   │       ├── dashboard/index.php           # A6.1
│   │       ├── penduduk/{index,impor,_form}.php            # A6.2 A6.3 (+_form partial)
│   │       ├── kk/detail.php                 # A6.4
│   │       ├── user/index.php                # A6.5
│   │       ├── role/permissions.php          # A6.6
│   │       ├── wilayah/index.php             # A6.7
│   │       ├── audit/index.php               # A6.8
│   │       ├── pengaturan/index.php          # A6.9
│   │       └── backup/index.php              # A6.10
│   └── libs/
│       └── phpqrcode/                        # vendored (README singkat + lisensi)
├── storage/                                  # di luar webroot; tulis-able oleh PHP
│   ├── uploads/{registrasi,surat,bansos,survey,sanggah,penyaluran}/   # + .htaccess "Require all denied"
│   ├── backups/   logs/   cache/
│   └── .gitkeep di tiap folder
├── tests/
│   ├── smoke.php                             # login tiap role, GET semua route, cek 200/403 dan tanpa error PHP
│   ├── security.php                          # payload SQLi/XSS/CSRF/IDOR dasar (Bagian 19)
│   └── README.md
└── docs/
    ├── DECISIONS.md                          # keputusan tambahan agent/tim
    └── screenshots/
```

---

## 6. Konvensi Kode

### 6.1 Penamaan

| Objek | Aturan | Contoh |
|---|---|---|
| Tabel/kolom DB | `snake_case`, bahasa Indonesia, tabel jamak/kolektif sesuai skema | `pengajuan_surat.diajukan_at` |
| Kelas model | `PascalCase`, singular, nama domain Indonesia | `PengajuanSurat` |
| Controller | `PascalCase` + `Controller` | `PengajuanMasukController` |
| Service | `PascalCase` + `Service` (kecuali `SuratWorkflow`, dsb.) | `UploadService` |
| Method controller | CRUD: `index create store show edit update destroy`; aksi domain: kata kerja Inggris `camelCase` | `approve`, `requestRevision` |
| Namespace | `App\Core`, `App\Models`, `App\Models\Operator`, `App\Controllers\Pengelola`, `App\Services`, `App\Middleware` | |
| File view | `snake_case.php` | `form_umum.php` |
| Parameter route | camelCase, **sama persis** dengan nama argumen method | `{id}`, `{berkasId}` |
| Kelas CSS | **BEM**: `block__element--modifier`; utilitas diawali `u-` | `card__header`, `btn--primary`, `u-mt-4` |
| Atribut JS hook | `data-*` (bukan class) | `data-confirm`, `data-repeater` |
| Kode audit | `modul.aksi` huruf kecil | `surat.sign`, `auth.login_failed` |
| Kode permission | `area.aksi` | `surat.verifikasi` |
| Commit | Conventional Commits | `feat(a3): A3.8 template configurator` |

**Autoload:** `App\Controllers\Pengelola\ProgramController` → `app/controllers/pengelola/ProgramController.php` (segmen namespace → folder **huruf kecil**; nama kelas → nama file **case asli**). Berlaku untuk semua namespace `App\*`.

### 6.2 Aturan kode (WAJIB)

1. `declare(strict_types=1);` + type hint parameter/return di semua method baru. Gaya PSR-12 (indent 4 spasi, `final` bila tidak diwariskan).
2. **Controller tipis**: validasi → panggil service/model → return `Response`. Maksimal ±25 baris per action.
3. **SQL hanya di Model/Service** menggunakan `Database::query()` / method Model dengan placeholder `?`/`:nama`. Nama kolom/ORDER BY dari input user **wajib** lewat whitelist map (`safeOrder`).
4. Karena `ATTR_EMULATE_PREPARES=false`: **placeholder bernama tidak boleh dipakai ulang** dalam satu query (gunakan `:q1`, `:q2`); nilai `LIMIT/OFFSET` di-cast `(int)` lalu diinterpolasi atau di-bind sebagai integer.
5. Input hanya via `$this->request->input()/all()/file()`; validasi via `$this->validate([...])`. Tidak ada akses `$_GET/$_POST/$_FILES/$_SERVER` di luar `Request`/`Session`.
6. Output di view **selalu** `<?= e($x) ?>`. HTML mentah hanya dari sumber tepercaya (SVG chart/QR buatan sistem, hasil `SuratRenderer`) dan ditandai komentar `<?php /* raw: alasan */ ?>`.
7. Setiap form `POST` berisi `<?= csrf_field() ?>`. Setiap aksi tulis penting memanggil `AuditService::log()`.
8. Operasi multi-tabel **wajib** dalam `Database::transaction(fn() => ...)`.
9. Aksi mengubah status **wajib** lewat `SuratWorkflow`/`BansosWorkflow` (cek transisi + tulis riwayat), bukan `UPDATE status` langsung.
10. Gagal validasi → lempar `ValidationException` (otomatis redirect back + `old()` + `errors()`); resource tidak ada → `HttpException(404)`; tidak berhak → `HttpException(403)`.
11. Respons sukses mutasi: redirect (PRG) + flash `success`. Teks flash/validasi berbahasa Indonesia, jelas, tanpa istilah teknis.
12. Tidak ada `die()`/`var_dump()` tersisa; log lewat `Logger`. `APP_DEBUG=0` tidak boleh membocorkan stack trace.
13. Tidak ada kode mati, komentar `TODO` tanpa nomor interface, atau data hardcode yang seharusnya di `pengaturan_sistem`/config.
14. Setiap file view diawali:

```php
<?php /** @interface A3.8 — Template Configurator Surat */ ?>
```

### 6.3 Pola umum halaman daftar

- Toolbar filter berupa `<form method="get">` (q, filter, `per_page`) + tombol Reset; header kolom dapat diurutkan (`sort`, `dir`); pagination partial dengan query string dipertahankan.
- Empty state (ilustrasi ikon + teks + tombol aksi) bila data kosong; skeleton/disabled state saat submit (cegah double-submit via `data-submit-lock`).
- Tabel lebar dibungkus `.table-wrap` (scroll horizontal pada layar kecil); aksi baris berupa tombol ikon dengan `aria-label`.

### 6.4 Pola form

- `partials/form/field.php` menerima `name, label, type, value, required, help, attrs`; otomatis menampilkan `old()` dan `errors()[name]`, memberi `aria-invalid`, `aria-describedby`.
- Validasi sisi klien hanya bantuan UX (atribut HTML5); **validasi sisi server wajib** dan menjadi sumber kebenaran.
- Tombol submit utama satu per form; aksi destruktif memakai `<dialog>` konfirmasi (`data-confirm="Pesan"`).

### 6.5 Format tampilan

| Data | Helper | Hasil |
|---|---|---|
| Tanggal | `tgl_id('2026-10-18')` | `18 Oktober 2026` |
| Tanggal+jam | `tgl_waktu_id($dt)` | `18 Okt 2026, 14.30 WIB` |
| Rupiah | `rupiah(1250000)` | `Rp1.250.000` |
| NIK | `mask_nik($nik)` | `3500********0001` (penuh hanya bila berhak) |
| Umur | `umur($tglLahir)` | `34 tahun` |
| Romawi | `romawi(10)` | `X` (untuk nomor surat) |
| Status | `status_badge('menunggu_ttd')` | `<span class="badge badge--info">Menunggu TTD</span>` |

### 6.6 Kode audit minimum

`auth.login` `auth.login_failed` `auth.logout` `auth.register` `auth.otp_verified` `auth.password_reset` `auth.password_changed` `auth.logout_all` · `penduduk.create|update|delete|import` `kk.update` `wilayah.create|update|delete` · `user.create|update|suspend|activate|reset_password|approve_registration|reject_registration` `role.permissions_update` · `surat.submit|revise|verify|reject|draft_save|send_ttd|sign|return|cancel|download` `jenis_surat.create|update|delete` `template.save|activate` · `bansos.submit|verify|revise|reject|survey_schedule|survey_result|score_final|propose_sk|sk_approve|sk_return|sk_reject|disburse|sanggah_create|sanggah_decide` `program.create|update|delete` · `ttd.revoke` `lpj.generate|finalize` · `settings.update` `backup.create|download|delete` `maintenance.toggle`.

---

## 7. Skema Database

File: `database/schema.sql`. Engine **InnoDB**, charset `utf8mb4`, collation `utf8mb4_unicode_ci`. Kesepakatan umum:

| Aturan | Detail |
|---|---|
| Primary key | `id BIGINT UNSIGNED AUTO_INCREMENT` (kecuali tabel lookup kecil: `INT UNSIGNED`/`SMALLINT UNSIGNED`) |
| Timestamp | `created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`, `updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP` |
| Soft delete | `deleted_at DATETIME NULL` pada tabel di D-08; semua query model default `WHERE deleted_at IS NULL` |
| Enum | Gunakan `ENUM(...)` MySQL untuk status/jenis tetap (nilai = persis seperti di dokumen ini) |
| FK | Selalu eksplisit dengan nama `fk_<tabel>_<kolom>`; default `ON DELETE RESTRICT`; pengecualian ditulis di tabel |
| Index | Nama `idx_<tabel>_<kolom>`; unique `uq_<tabel>_<kolom>`; wajib untuk setiap FK dan kolom filter/sort utama |
| Header file | `SET NAMES utf8mb4; SET FOREIGN_KEY_CHECKS=0;` ... `SET FOREIGN_KEY_CHECKS=1;` dan `CREATE TABLE IF NOT EXISTS` |
| Urutan | Bagian 7.1 ke 7.5 mengikuti urutan dependensi (parent sebelum child) |

Contoh gaya DDL (berlaku untuk seluruh tabel):

```sql
CREATE TABLE IF NOT EXISTS pengajuan_surat (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nomor_tiket     VARCHAR(30)  NOT NULL,
  pemohon_user_id BIGINT UNSIGNED NOT NULL,
  subjek_penduduk_id BIGINT UNSIGNED NOT NULL,
  jenis_surat_id  INT UNSIGNED NOT NULL,
  status          ENUM('draft','diajukan','verifikasi','perlu_revisi','ditolak','draft_surat',
                       'menunggu_ttd','dikembalikan','ditandatangani','selesai','dibatalkan')
                  NOT NULL DEFAULT 'draft',
  data_form       JSON NOT NULL,
  diajukan_at     DATETIME NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pengajuan_surat_tiket (nomor_tiket),
  KEY idx_pengajuan_surat_status (status, diajukan_at),
  KEY idx_pengajuan_surat_pemohon (pemohon_user_id),
  CONSTRAINT fk_pengajuan_surat_pemohon FOREIGN KEY (pemohon_user_id) REFERENCES users(id),
  CONSTRAINT fk_pengajuan_surat_subjek  FOREIGN KEY (subjek_penduduk_id) REFERENCES penduduk(id),
  CONSTRAINT fk_pengajuan_surat_jenis   FOREIGN KEY (jenis_surat_id) REFERENCES jenis_surat(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

> Kolom `id`, `created_at`, `updated_at` tidak diulang di tabel-tabel berikut kecuali berbeda. Tanda **PK**, **UQ**, **FK**, **IDX** menandai constraint tambahan di luar konvensi.

### 7.1 Wilayah, Kependudukan, Akun, RBAC

**`wilayah`** — hierarki Dusun → RW → RT (self-referencing)

| Kolom | Tipe | Catatan |
|---|---|---|
| `induk_id` | BIGINT UNSIGNED NULL | FK → `wilayah.id`, `ON DELETE RESTRICT` |
| `tingkat` | ENUM('dusun','rw','rt') | |
| `kode` | VARCHAR(20) | UQ(`induk_id`,`tingkat`,`kode`) |
| `nama` | VARCHAR(100) | |
| `kepala_nama` | VARCHAR(100) NULL | Ketua RT/RW/Kadus |
| `kepala_telepon` | VARCHAR(20) NULL | |
| `deleted_at` | DATETIME NULL | |

Aturan: `dusun` induknya NULL; `rw` induknya `dusun`; `rt` induknya `rw` (divalidasi di model).

**`kartu_keluarga`**

| Kolom | Tipe | Catatan |
|---|---|---|
| `no_kk` | CHAR(16) | UQ |
| `kepala_penduduk_id` | BIGINT UNSIGNED NULL | FK → `penduduk.id` (diisi setelah penduduk dibuat; boleh NULL sementara saat impor) |
| `wilayah_id` | BIGINT UNSIGNED | FK → `wilayah.id` (harus tingkat `rt`) |
| `alamat` | VARCHAR(255) | |
| `kode_pos` | VARCHAR(10) NULL | |
| `deleted_at` | DATETIME NULL | |

**`penduduk`**

| Kolom | Tipe | Catatan |
|---|---|---|
| `nik` | CHAR(16) | UQ; validasi 16 digit angka |
| `kk_id` | BIGINT UNSIGNED | FK → `kartu_keluarga.id` |
| `nama` | VARCHAR(150) | IDX (FULLTEXT opsional) |
| `jenis_kelamin` | ENUM('L','P') | |
| `tempat_lahir` | VARCHAR(100) | |
| `tanggal_lahir` | DATE | |
| `agama` | ENUM('Islam','Kristen','Katolik','Hindu','Buddha','Konghucu','Lainnya') | |
| `status_perkawinan` | ENUM('belum_kawin','kawin','cerai_hidup','cerai_mati') | |
| `hubungan_keluarga` | ENUM('kepala_keluarga','istri','anak','menantu','cucu','orang_tua','mertua','famili_lain','lainnya') | |
| `pendidikan` | VARCHAR(50) NULL | |
| `pekerjaan` | VARCHAR(100) NULL | |
| `kewarganegaraan` | VARCHAR(30) | default `WNI` |
| `nama_ayah`, `nama_ibu` | VARCHAR(150) NULL | |
| `telepon` | VARCHAR(20) NULL | |
| `email` | VARCHAR(150) NULL | |
| `status_hidup` | ENUM('hidup','meninggal','pindah') | default `hidup` |
| `deleted_at` | DATETIME NULL | |

IDX: `(kk_id)`, `(nama)`, `(status_hidup)`.

**`roles`**: `kode` VARCHAR(30) UQ (`warga`,`operator_surat`,`pengelola_bansos`,`kepala_desa`,`super_admin`), `nama`, `deskripsi`, `is_system` TINYINT(1) (role sistem tidak dapat dihapus).

**`permissions`**: `kode` VARCHAR(60) UQ, `grup` VARCHAR(40), `deskripsi` VARCHAR(255).

**`role_permissions`**: PK(`role_id`,`permission_id`); FK ke `roles` dan `permissions` dengan `ON DELETE CASCADE`.

**`users`**

| Kolom | Tipe | Catatan |
|---|---|---|
| `role_id` | INT UNSIGNED | FK → `roles.id` |
| `penduduk_id` | BIGINT UNSIGNED NULL | FK → `penduduk.id`; **wajib** untuk `warga` dan `kepala_desa`, boleh NULL untuk staf lain; UQ (satu akun per penduduk) |
| `nik` | CHAR(16) NULL | UQ; login via NIK (warga) |
| `email` | VARCHAR(150) | UQ |
| `telepon` | VARCHAR(20) NULL | |
| `nama` | VARCHAR(150) | |
| `password_hash` | VARCHAR(255) | `password_hash(PASSWORD_ARGON2ID)` bila tersedia, fallback `PASSWORD_BCRYPT` cost 12 |
| `status` | ENUM('pending','aktif','suspend','ditolak') | `pending` = belum OTP / menunggu admin |
| `email_verified_at`, `telepon_verified_at` | DATETIME NULL | |
| `foto_ktp_path`, `selfie_ktp_path` | VARCHAR(255) NULL | berkas registrasi |
| `foto_profil_path` | VARCHAR(255) NULL | |
| `ttd_passphrase_hash` | VARCHAR(255) NULL | hanya `kepala_desa` (D-20) |
| `ttd_passphrase_set_at` | DATETIME NULL | |
| `last_login_at`, `last_login_ip` | DATETIME / VARCHAR(45) NULL | |
| `password_changed_at` | DATETIME NULL | |
| `session_version` | INT UNSIGNED | default 1; dinaikkan saat "logout semua perangkat" |
| `must_change_password` | TINYINT(1) | default 0 (akun staf baru/reset admin = 1) |
| `deleted_at` | DATETIME NULL | |

**`otp_codes`**: `user_id` FK (CASCADE), `tujuan` ENUM('verifikasi_email','verifikasi_telepon','reset_password','ubah_kontak'), `kanal` ENUM('email','sms'), `kode_hash` CHAR(64) (SHA-256 + `APP_KEY`), `percobaan` TINYINT default 0, `expires_at` DATETIME, `used_at` DATETIME NULL, `ip` VARCHAR(45); IDX(`user_id`,`tujuan`,`used_at`). Batas: kedaluwarsa 5 menit, 5 percobaan, 60 detik jeda kirim ulang, maksimal 5 kirim/jam.

**`password_resets`**: `user_id` FK (CASCADE), `token_hash` CHAR(64) UQ, `expires_at` (60 menit), `used_at` NULL, `ip`.

**`percobaan_autentikasi`** (throttle login): `identifier` VARCHAR(150) (NIK/email, lowercase), `ip` VARCHAR(45), `berhasil` TINYINT(1), `created_at`; IDX(`identifier`,`created_at`), IDX(`ip`,`created_at`). Aturan: 5 gagal/15 menit per identifier atau 20 per IP → tolak sementara (HTTP 429, pesan netral).

**`notifikasi`**: `user_id` FK (CASCADE), `judul`, `isi`, `tautan` NULL, `jenis` ENUM('info','sukses','peringatan','tindakan'), `dibaca_at` NULL; IDX(`user_id`,`dibaca_at`).

### 7.2 Layanan Surat

**`jenis_surat`**

| Kolom | Tipe | Catatan |
|---|---|---|
| `kode` | VARCHAR(30) UQ | mis. `SKD`, `SKTM`, `SKU`, `SKCK-PENGANTAR`, `NIKAH`, `PINDAH` |
| `nama` | VARCHAR(150) | |
| `kategori` | ENUM('umum','nikah','pindah') | menentukan form (A2.2 vs A2.3) |
| `deskripsi` | TEXT | |
| `ikon` | VARCHAR(40) | nama simbol di `icons.svg` |
| `kode_klasifikasi` | VARCHAR(30) | untuk nomor surat, mis. `470`, `474` |
| `format_nomor` | VARCHAR(100) | default `{URUT}/{KLASIFIKASI}/{KODE}/{BULAN_ROMAWI}/{TAHUN}` |
| `sla_hari` | TINYINT UNSIGNED | default 3 |
| `perlu_ttd_kades` | TINYINT(1) | default 1 |
| `skema_form` | JSON | daftar field dinamis (name, label, type, required, options) untuk form A2.2 |
| `aktif` | TINYINT(1) | |
| `urutan` | SMALLINT UNSIGNED | |
| `deleted_at` | DATETIME NULL | |

**`persyaratan_surat`**: `jenis_surat_id` FK (CASCADE), `nama`, `deskripsi` NULL, `wajib` TINYINT(1), `tipe_berkas` SET('pdf','jpg','png') default semua, `maks_ukuran_kb` INT default 2048, `urutan`.

**`template_surat`**: `jenis_surat_id` FK, `versi` INT, `judul`, `konten_html` MEDIUMTEXT (berisi token `{NAMA}`), `css_tambahan` TEXT NULL, `aktif` TINYINT(1), `dibuat_oleh` FK users; UQ(`jenis_surat_id`,`versi`); **hanya satu `aktif=1` per `jenis_surat`** (ditegakkan di service dalam transaksi).

**`template_variabel`**: `template_id` FK (CASCADE), `token` VARCHAR(50) (tanpa kurung, mis. `NAMA`), `label` VARCHAR(100), `sumber` VARCHAR(80) (kunci dari `config/surat_sources.php`, mis. `penduduk.nama`, `sistem.nomor_surat`, `form.keperluan`, `kades.nama`), `format` VARCHAR(30) NULL (`uppercase`, `tanggal_panjang`, `rupiah`, dll.), `default_value` VARCHAR(255) NULL; UQ(`template_id`,`token`).

**`pengajuan_surat`** — lihat contoh DDL di atas, ditambah kolom:

| Kolom | Tipe | Catatan |
|---|---|---|
| `catatan_pemohon` | TEXT NULL | |
| `catatan_petugas` | TEXT NULL | alasan revisi/penolakan terakhir |
| `ditangani_oleh` | BIGINT UNSIGNED NULL | FK users (operator yang mengambil) |
| `sla_due_at` | DATETIME NULL | `diajukan_at + sla_hari` |
| `selesai_at` | DATETIME NULL | |

`nomor_tiket` format `SRT-YYYYMM-00001` (dari `penomoran`). `data_form` menyimpan jawaban field dinamis; untuk `nikah`/`pindah` memuat struktur (pasangan, calon, alamat asal/tujuan, daftar pengikut). **Snapshot data penduduk** disimpan di `data_form._snapshot` saat diajukan agar surat tidak berubah jika master berubah.

**`berkas_surat`**: `pengajuan_id` FK (CASCADE), `persyaratan_id` FK NULL, `nama_asli`, `path`, `mime` VARCHAR(80), `ukuran_bytes` INT, `sha256` CHAR(64), `status_verifikasi` ENUM('menunggu','valid','tidak_valid') default `menunggu`, `catatan` NULL, `diunggah_oleh` FK users.

**`riwayat_status_surat`** (append-only): `pengajuan_id` FK, `dari_status` VARCHAR(30) NULL, `ke_status` VARCHAR(30), `oleh_user_id` FK NULL, `catatan` TEXT NULL; IDX(`pengajuan_id`,`created_at`). Dasar timeline A2.8.

**`dokumen_surat`**: `pengajuan_id` FK, `versi` INT, `template_id` FK, `nomor_surat` VARCHAR(80) NULL (diisi saat TTD), `konten_html` MEDIUMTEXT (hasil render), `hash_sha256` CHAR(64), `status` ENUM('draft','menunggu_ttd','final','dicabut'), `dibuat_oleh` FK; UQ(`pengajuan_id`,`versi`), UQ(`nomor_surat`). Dokumen `final` **immutable** (tidak boleh di-UPDATE konten/hash).

**`tanda_tangan_digital`**: `dokumen_surat_id` FK NULL, `sk_bansos_id` FK NULL (**tepat salah satu terisi**, `CHECK` + validasi service), `penandatangan_user_id` FK, `hash_dokumen` CHAR(64), `signature` CHAR(64) (HMAC-SHA256), `verify_token` CHAR(32) UQ (publik, acak 128-bit), `status` ENUM('valid','dicabut'), `ditandatangani_at` DATETIME, `dicabut_at` NULL, `alasan_cabut` NULL, `ip`, `user_agent` VARCHAR(255).

**`agenda_surat_keluar`**: `dokumen_surat_id` FK UQ, `no_agenda` INT, `tahun` SMALLINT, `tanggal_surat` DATE, `tujuan` VARCHAR(200), `perihal` VARCHAR(255), `keterangan` NULL; UQ(`tahun`,`no_agenda`).

### 7.3 Layanan Bansos

**`program_bansos`**: `kode` VARCHAR(30) UQ, `nama`, `penyelenggara` VARCHAR(100), `deskripsi` TEXT, `jenis_bantuan` ENUM('tunai','barang','jasa'), `nilai_per_penerima` DECIMAL(14,2) NULL, `periode_nama` VARCHAR(50) (mis. "Tahun 2026"), `tahun` SMALLINT, `kuota` INT UNSIGNED, `buka_at`, `tutup_at` DATETIME, `ambang_kelayakan` DECIMAL(5,2) default 60.00, `status` ENUM('draft','dibuka','ditutup','verifikasi','ditetapkan','disalurkan','selesai'), `ikon`, `deleted_at`. Validasi: `tutup_at > buka_at`; total bobot kriteria harus = 100 sebelum status `dibuka`.

**`persyaratan_bansos`**: seperti `persyaratan_surat` (FK `program_id`).

**`kriteria_bansos`**: `program_id` FK (CASCADE), `kode` VARCHAR(30), `nama`, `bobot` DECIMAL(5,2), `jenis_input` ENUM('pilihan','angka'), `urutan`; UQ(`program_id`,`kode`).

**`opsi_kriteria_bansos`**: `kriteria_id` FK (CASCADE), `label` VARCHAR(150), `skor` DECIMAL(5,2) (0–100), `urutan`. (Untuk `jenis_input=angka`, hanya satu opsi dengan rentang di `label` bila diperlukan; **P0 cukup `pilihan`**.)

**`pendaftaran_bansos`**

| Kolom | Tipe | Catatan |
|---|---|---|
| `nomor_tiket` | VARCHAR(30) UQ | `BNS-YYYYMM-00001` |
| `program_id` | BIGINT UNSIGNED | FK |
| `kk_id` | BIGINT UNSIGNED | FK; **UQ(`program_id`,`kk_id`)** (D-13) |
| `pemohon_user_id` | BIGINT UNSIGNED | FK users |
| `status` | ENUM('draft','diajukan','verifikasi_berkas','perlu_revisi','ditolak','survey','penilaian','menunggu_penetapan','layak_ditetapkan','tidak_layak','ditetapkan','disalurkan','selesai','dibatalkan') | |
| `data_form` | JSON | penghasilan, tanggungan, kondisi rumah, alasan mengajukan, dll. |
| `catatan_petugas` | TEXT NULL | |
| `diajukan_at`, `selesai_at` | DATETIME NULL | |

**`berkas_bansos`**: sama pola `berkas_surat` (FK `pendaftaran_id`, `persyaratan_id`).

**`riwayat_status_bansos`** (append-only): pola `riwayat_status_surat`.

**`survey_bansos`**: `pendaftaran_id` FK, `petugas_user_id` FK, `jadwal_at` DATETIME, `status` ENUM('terjadwal','selesai','batal'), `hasil_ringkasan` TEXT NULL, `kondisi_rumah` ENUM('permanen','semi_permanen','tidak_permanen') NULL, `rekomendasi` ENUM('layak','tidak_layak','perlu_kaji_ulang') NULL, `lat` DECIMAL(10,7) NULL, `lng` DECIMAL(10,7) NULL, `selesai_at` NULL; IDX(`pendaftaran_id`). Foto survey: tabel `berkas_bansos` dengan `persyaratan_id` NULL dan kolom `jenis_berkas` ENUM('persyaratan','survey').

**`penilaian_bansos`**: `pendaftaran_id` FK **UQ**, `penilai_user_id` FK, `total_skor` DECIMAL(6,2), `hasil` ENUM('layak','tidak_layak'), `catatan` TEXT NULL, `status` ENUM('draft','final'), `final_at` NULL.

**`penilaian_bansos_detail`**: `penilaian_id` FK (CASCADE), `kriteria_id` FK, `opsi_id` FK NULL, `skor` DECIMAL(5,2), `nilai_terbobot` DECIMAL(6,2), `catatan` NULL; UQ(`penilaian_id`,`kriteria_id`).

**`sk_bansos`**: `program_id` FK, `nomor_sk` VARCHAR(80) NULL UQ, `judul`, `tanggal_sk` DATE NULL, `status` ENUM('draft','menunggu_approval','disetujui','dikembalikan','ditolak'), `diajukan_oleh` FK, `catatan_kades` TEXT NULL, `hash_sha256` CHAR(64) NULL, `konten_html` MEDIUMTEXT NULL.

**`sk_bansos_penerima`**: `sk_id` FK (CASCADE), `pendaftaran_id` FK **UQ**, `peringkat` INT, `total_skor` DECIMAL(6,2). Satu pendaftaran hanya masuk satu SK.

**`sanggah_bansos`**: `pendaftaran_id` FK, `pengaju_user_id` FK, `alasan` TEXT, `status` ENUM('diajukan','diproses','diterima','ditolak'), `tanggapan` TEXT NULL, `diputus_oleh` FK NULL, `diputus_at` NULL. Batas: maksimal 1 sanggah aktif per pendaftaran; jendela waktu `bansos.sanggah_hari` (default 7) sejak status `tidak_layak`.

**`penyaluran_bansos`**: `sk_penerima_id` FK, `tahap` TINYINT, `tanggal_salur` DATE, `nominal` DECIMAL(14,2) NULL, `bentuk` VARCHAR(100) NULL, `status` ENUM('terjadwal','tersalur','gagal'), `penerima_nama` VARCHAR(150) NULL, `bukti_path` NULL, `catatan` NULL; UQ(`sk_penerima_id`,`tahap`).

### 7.4 Pelaporan, Sistem, Konten

**`lpj`**: `periode_awal`, `periode_akhir` DATE, `jenis` ENUM('pelayanan','bansos','gabungan'), `judul`, `ringkasan_html` MEDIUMTEXT, `data_json` JSON (snapshot angka saat dibuat), `status` ENUM('draft','final'), `dibuat_oleh` FK, `final_at` NULL.

**`penomoran`**: PK(`kunci`) VARCHAR(80) (mis. `surat:2026`, `agenda:2026`, `tiket-srt:202610`), `nilai` BIGINT UNSIGNED. Dipakai atomik: `INSERT ... ON DUPLICATE KEY UPDATE nilai = LAST_INSERT_ID(nilai + 1)`.

**`audit_log`** (append-only; **DB user aplikasi tidak diberi hak UPDATE/DELETE bila memungkinkan**): `user_id` NULL, `peran` VARCHAR(30) NULL, `aksi` VARCHAR(60), `entitas` VARCHAR(60) NULL, `entitas_id` BIGINT NULL, `deskripsi` VARCHAR(255), `data_sebelum` JSON NULL, `data_sesudah` JSON NULL, `ip` VARCHAR(45), `user_agent` VARCHAR(255); IDX(`created_at`), IDX(`user_id`,`created_at`), IDX(`aksi`), IDX(`entitas`,`entitas_id`). Jangan simpan password/passphrase/OTP/token dalam kolom JSON.

**`pengaturan_sistem`**: PK(`kunci`) VARCHAR(80), `nilai` TEXT, `tipe` ENUM('string','int','bool','json'), `grup` VARCHAR(40), `label` VARCHAR(150), `deskripsi` VARCHAR(255) NULL, `diubah_oleh` FK NULL.

**`backup_log`**: `nama_file`, `ukuran_bytes`, `jenis` ENUM('manual','terjadwal'), `status` ENUM('berhasil','gagal'), `dibuat_oleh` FK NULL, `catatan` NULL, `sha256`.

**`faq`**: `kategori` VARCHAR(60), `pertanyaan` VARCHAR(255), `jawaban` TEXT, `urutan`, `aktif` TINYINT(1).

**`halaman_statis`**: `slug` VARCHAR(60) UQ (`syarat-ketentuan`, `kebijakan-privasi`), `judul`, `konten_html` MEDIUMTEXT, `versi`, `diperbarui_oleh` FK NULL.

**`schema_migrations`**: `nama_file` PK, `dijalankan_at` DATETIME (dibuat oleh `bin/migrate.php`, bukan `schema.sql`).

### 7.5 Pengaturan sistem yang di-seed (kunci wajib)

| Kunci | Default | Dipakai oleh |
|---|---|---|
| `app.nama_desa` | Desa Sukamaju | Header, surat |
| `app.kecamatan`, `app.kabupaten`, `app.provinsi`, `app.alamat`, `app.telepon`, `app.email`, `app.kode_pos` | (fiktif) | Kop surat, footer |
| `app.logo_path` | `img/logo.svg` | Kop surat |
| `app.kades_nama`, `app.kades_nip`, `app.kades_jabatan` | (fiktif) | Surat |
| `app.maintenance` | `0` | A6.10 |
| `app.maintenance_pesan` | teks | 503 |
| `registrasi.buka` | `1` | A1.3 |
| `registrasi.perlu_verifikasi_admin` | `0` | D-03 |
| `registrasi.otp_kanal` | `email` | A1.5 |
| `keamanan.password_min` | `10` | semua form password |
| `keamanan.session_menit` | `60` | Session idle timeout |
| `keamanan.login_maks_gagal` | `5` | throttle |
| `surat.format_nomor_default` | lihat `jenis_surat` | NomorService |
| `surat.qr_base_url` | `{APP_URL}/verifikasi` | QR |
| `bansos.sanggah_hari` | `7` | A4.9 |
| `upload.maks_mb` | `2` | UploadService |
| `backup.retensi` | `10` | A6.10 |

---

## 8. Seeder dan Data Demo

Semua seeder idempoten (aman dijalankan ulang; pakai `INSERT ... ON DUPLICATE KEY UPDATE` atau cek eksistensi). Dijalankan `php bin/seed.php [--fresh]`.

| Seeder | Isi minimum |
|---|---|
| `001_roles_permissions` | 5 role + seluruh permission dari `config/permissions.php` + pemetaan default (Bagian 10) |
| `002_pengaturan_sistem` | Seluruh kunci di 7.5 |
| `003_wilayah_penduduk` | 2 dusun, 4 RW, 10 RT; ±40 KK; ±150 penduduk fiktif (NIK prefix `3500`, tanggal lahir realistis, variasi umur, pekerjaan, status) |
| `004_users` | Akun demo di bawah |
| `005_jenis_surat_template` | ≥ 6 jenis: Domisili, SKTM, Usaha, Pengantar SKCK, Pengantar Nikah (N-1 s.d. N-4 disederhanakan), Pindah; lengkap persyaratan + template A4 + variabel |
| `006_program_bansos` | 3 program (PKH-Desa, BLT Desa, Bantuan Sembako) + persyaratan + 5 kriteria (bobot 100) beserta opsi |
| `007_konten_statis` | ≥ 12 FAQ (5 kategori), Syarat & Ketentuan, Kebijakan Privasi |
| `008_data_demo_transaksi` | ±25 pengajuan surat di berbagai status (termasuk 5 ber-TTD), ±30 pendaftaran bansos di berbagai tahap, 1 SK disetujui, penyaluran, 2 sanggah, audit log, notifikasi, 1 LPJ |

**Akun demo** (password demo `Demo@12345`; passphrase TTD kepala desa `Kades@TTD2026`; **wajib dinonaktifkan/diubah di produksi**, tampilkan peringatan di A6.9 bila `APP_ENV=production` dan akun demo masih aktif):

| Role | Email | NIK |
|---|---|---|
| super_admin | `admin@desa.test` | — |
| operator_surat | `operator@desa.test` | — |
| pengelola_bansos | `pengelola@desa.test` | — |
| kepala_desa | `kades@desa.test` | 3500000000000001 |
| warga | `warga1@desa.test` … `warga5@desa.test` | 35000000000000xx |

Skenario demo wajib tersedia (untuk presentasi): (1) pengajuan SKD baru siap diverifikasi, (2) pengajuan menunggu TTD, (3) surat sudah ber-TTD dengan QR valid, (4) program bansos dibuka dengan pendaftar di tiap tahap, (5) SK menunggu approval, (6) sanggah menunggu keputusan.

---

## 9. Core MVC

Kelas inti berada di `app/core/` dan **dibekukan setelah Fase 1** (perubahan hanya via PR ke Integrator). Kontrak publik di bawah wajib diikuti persis; implementasi internal bebas.

### 9.1 `Autoloader`, `Env`, `Config`

- `Autoloader::register(basePath)`: PSR-4 kustom sesuai Bagian 6.1.
- `Env::load('.env')`: parser `KEY=value` sederhana (komentar `#`, tanda kutip), tidak memakai `putenv` berlebihan.
- `Config::get('app.name', $default)`: baca `config/<file>.php` dengan notasi titik; di-cache dalam request.

### 9.2 `Database` (Singleton PDO)

```php
final class Database
{
    public static function connection(): \PDO;                       // lazy singleton
    public static function query(string $sql, array $params = []): \PDOStatement;
    public static function fetch(string $sql, array $params = []): ?array;
    public static function fetchAll(string $sql, array $params = []): array;
    public static function scalar(string $sql, array $params = []): mixed;
    public static function insert(string $table, array $data): int;  // return lastInsertId
    public static function update(string $table, array $data, string $where, array $params = []): int;
    public static function transaction(callable $fn): mixed;         // begin/commit/rollback, nested-safe (savepoint)
}
```

Opsi PDO **wajib**:

```php
[
  \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
  \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
  \PDO::ATTR_EMULATE_PREPARES   => false,
  \PDO::ATTR_STRINGIFY_FETCHES  => false,
]
// DSN: mysql:host=..;port=..;dbname=..;charset=utf8mb4
// Setelah connect: SET time_zone = '+07:00', sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,...' 
```

`insert()/update()` hanya menerima nama kolom dari **whitelist `$fillable` model**, sehingga nama tabel/kolom tidak pernah berasal dari input user. Error PDO ditangkap di `App`, dicatat `Logger`, dan user hanya melihat halaman 500 generik.

### 9.3 `Request`, `Response`, `Session`, `Csrf`

| Kelas | Kontrak minimum |
|---|---|
| `Request` | `method()`, `path()`, `input(key, default)`, `all()`, `query()`, `file(key)`, `ip()`, `userAgent()`, `isPost()`, `header()`, `expectsJson()`, `routeParam(key)`. `ip()` mengabaikan `X-Forwarded-For` kecuali `TRUSTED_PROXIES` di `.env`. |
| `Response` | `view(name, data, layout)`, `redirect(url, flash?)`, `back()`, `json(data, code)`, `download(path, name)`, `inline(path, mime)`, `abort(code)`. Mengatur status dan header. |
| `Session` | Cookie `HttpOnly`, `SameSite=Lax`, `Secure` bila HTTPS, nama kustom `portal_sid`; `use_strict_mode=1`; regenerasi ID saat login/logout/ubah peran; idle timeout dari pengaturan; flash message (`flash()`, `old()`, `errors()`). |
| `Csrf` | Token acak per-session, `hash_equals`; field `_csrf` atau header `X-CSRF-Token`; gagal → 419. |

### 9.4 `Router` dan `App`

```php
// routes/a3_operator.php
use App\Core\Router;

Router::group(['prefix' => '/operator', 'middleware' => ['auth']], function (Router $r) {
    $r->get ('',                      'Operator\DashboardController@index')->perm('surat.dashboard');
    $r->get ('/pengajuan',            'Operator\PengajuanMasukController@index')->perm('surat.lihat');
    $r->get ('/pengajuan/{id}',       'Operator\VerifikasiController@show')->perm('surat.verifikasi');
    $r->post('/pengajuan/{id}/tolak', 'Operator\VerifikasiController@reject')->perm('surat.verifikasi');
});
```

Spesifikasi:

- Method: `get`, `post`, `group(['prefix','middleware','name'], fn)`, `->perm(kode)` (sintaks gula untuk middleware `perm:kode`), `->name('operator.pengajuan.index')`.
- Parameter `{id}` cocok `[0-9]+`; `{slug}` cocok `[a-z0-9\-]+`; `{token}` cocok `[a-f0-9]{32}`; parameter lain `[^/]+`. Parameter diinjeksikan ke method controller **berdasarkan nama argumen**.
- Controller ditulis `Namespace\Class@method` relatif terhadap `App\Controllers\`.
- `url('operator.pengajuan.index')` helper pembuat URL dari nama route (dan `url('/path')` untuk path mentah).
- **Pencocokan**: pola route dikompilasi ke regex, di-cache per proses; route statis diprioritaskan atas route dinamis. Tidak cocok → 404 (view `errors/404`); path cocok tetapi method salah → 405.
- Middleware dieksekusi berurutan (pipeline onion): global (`SecurityHeaders`, `Maintenance`, `Csrf` untuk POST) → route/group (`auth`, `guest`, `perm`, `throttle:login,5,15`).
- `App::run()`: bootstrap (env, config, autoload, timezone, error handler, session) → muat `routes/*.php` (urut alfabet) → buat `Request` → `Router::dispatch` → kirim `Response`. Exception handler: `ValidationException` → redirect back + old input; `HttpException` → halaman error sesuai kode; lainnya → log + 500.
- Subfolder deployment: `APP_URL` boleh mengandung path (mis. `http://localhost/portal-desa/public`); `Router` memangkas base path otomatis, `url()` dan `asset()` selalu menambahkan base path.

### 9.5 `Controller`, `Model`, `View`, `Validator`, `Auth`

**`Controller` (base)**

```php
abstract class Controller
{
    protected Request $request;
    protected function view(string $name, array $data = [], string $layout = 'app'): Response;
    protected function redirect(string $to, array $flash = []): Response;
    protected function back(array $flash = []): Response;
    protected function json(array $data, int $status = 200): Response;
    protected function validate(array $rules, array $messages = []): array;   // return data tervalidasi; throw ValidationException
    protected function authorize(string $permission): void;                   // throw HttpException(403)
    protected function user(): ?array;
}
```

**`Model` (base)**

```php
abstract class Model
{
    protected static string $table;
    protected static array  $fillable = [];
    protected static bool   $softDelete = false;
    protected static array  $sortable = [];       // whitelist kolom order

    public static function find(int $id): ?array;
    public static function findOrFail(int $id): array;         // 404 bila tidak ada
    public static function where(array $conds, array $opts = []): array;
    public static function first(array $conds): ?array;
    public static function paginate(array $filters, int $page, int $perPage, array $sort): array; // ['data','total','page','per_page','last_page']
    public static function create(array $data): int;
    public static function updateById(int $id, array $data): int;
    public static function delete(int $id): int;               // soft delete bila $softDelete
    public static function count(array $conds = []): int;
}
```

Model turunan menambah query spesifik sebagai method `static` (SQL di sini saja). Hasil berupa array asosiatif (bukan objek ORM).

**`View`**: `View::render($name, $data, $layout)` dengan `extract` terbatas + output buffering; layout memanggil `$content`. Fungsi `partial($name, $data)`. Folder view dipetakan dari `portal/home/index` → `app/views/portal/home/index.php`.

**`Validator`** — aturan string `required|string|min:3|max:100`:

`required, nullable, string, int, numeric, email, min:n, max:n, between:a,b, in:a,b,c, regex:/../, date, date_after:field, date_before:today, nik, no_kk, phone_id, password_strong, confirmed, same:field, unique:tabel,kolom[,ignoreId], exists:tabel,kolom, file, mimes:jpg,png,pdf, max_kb:n, image, array, json`. Pesan default berbahasa Indonesia; kunci `field.rule` untuk override.

**`Auth`**: `Auth::attempt(identifier, password)`, `Auth::user()`, `Auth::id()`, `Auth::check()`, `Auth::logout()`, `Auth::can(permission)`, `Auth::hasRole(kode)`. Permission di-cache di session dan divalidasi ulang bila `session_version` atau role berubah. `can()` juga tersedia sebagai helper global di view.

**Helper global minimum** (`app/helpers/functions.php`): `e()`, `url()`, `asset()`, `redirect()`, `old()`, `errors()`, `flash()`, `csrf_field()`, `method_field()` (tidak dipakai, hanya GET/POST), `can()`, `auth()`, `config()`, `setting()`, `icon($name, $class)` (`<svg><use href=…>`), `is_active($path)`, `paginate_links()`, `status_badge()`.

---

## 10. RBAC dan Permission

Guard route berbasis **permission** (D-01). Katalog permission berada di `config/permissions.php` dan menjadi sumber seeder `001`. Super Admin dapat mengubah pemetaan role→permission lewat A6.6, **kecuali** permission bertanda 🔒 (tidak dapat dicabut dari role aslinya demi integritas workflow).

### 10.1 Katalog permission

| Grup | Kode | Keterangan |
|---|---|---|
| portal | `portal.dashboard` | Dashboard warga (A1.6) |
| akun | `akun.profil`, `akun.keamanan` | Semua role terautentikasi |
| layanan | `layanan.surat.ajukan`, `layanan.surat.lihat_sendiri`, `layanan.bansos.daftar`, `layanan.bansos.lihat_sendiri` | Warga |
| surat | `surat.dashboard`, `surat.lihat`, `surat.verifikasi` 🔒, `surat.draft` 🔒, `surat.kirim_ttd` 🔒, `surat.jenis.kelola`, `surat.template.kelola`, `surat.laporan`, `surat.agenda` | Operator |
| bansos | `bansos.dashboard`, `bansos.lihat`, `bansos.verifikasi` 🔒, `bansos.survey`, `bansos.nilai` 🔒, `bansos.program.kelola`, `bansos.ranking`, `bansos.sanggah`, `bansos.penyaluran`, `bansos.laporan` | Pengelola |
| approval | `approval.dashboard`, `approval.surat` 🔒, `approval.bansos` 🔒, `approval.riwayat`, `approval.analytics`, `approval.ringkasan_bansos`, `approval.lpj` | Kepala Desa |
| admin | `admin.dashboard`, `admin.penduduk.kelola`, `admin.penduduk.impor`, `admin.kk.lihat`, `admin.user.kelola`, `admin.role.kelola`, `admin.wilayah.kelola`, `admin.audit.lihat`, `admin.pengaturan`, `admin.backup` | Super Admin |
| umum | `berkas.lihat` | Dicek ACL per berkas (bukan hanya permission) |

### 10.2 Matriks default role → permission

| Grup / permission | warga | operator_surat | pengelola_bansos | kepala_desa | super_admin |
|---|:--:|:--:|:--:|:--:|:--:|
| `portal.*`, `akun.*`, `layanan.*` | ✔ | – | – | – | – |
| `akun.profil`, `akun.keamanan` | ✔ | ✔ | ✔ | ✔ | ✔ |
| `surat.*` | – | ✔ | – | – | – |
| `bansos.*` | – | – | ✔ | – | – |
| `approval.*` | – | – | – | ✔ | – |
| `admin.*` | – | – | – | – | ✔ |
| `surat.laporan`, `bansos.laporan` (baca) | – | ✔ / – | – / ✔ | ✔ (via `approval.analytics`) | – |

**Prinsip pemisahan tugas (D-19):** Super Admin tidak memiliki `surat.verifikasi`, `bansos.verifikasi`, `approval.*`. Operator tidak dapat menandatangani. Kepala Desa tidak dapat memverifikasi atau mengubah draf.

### 10.3 Aturan otorisasi lapis kedua (WAJIB, mencegah IDOR)

Permission saja tidak cukup. Setiap action yang menerima `{id}` **wajib** memeriksa kepemilikan/cakupan:

| Resource | Aturan akses |
|---|---|
| `pengajuan_surat` | Warga: hanya `pemohon_user_id = auth.id` **atau** subjek dalam KK yang sama; staf: sesuai permission |
| `pendaftaran_bansos` | Warga: hanya `kk_id` = KK miliknya; staf sesuai permission |
| `berkas_*`, `dokumen_surat` | Hanya pemilik (warga) atau staf berpermission; diunduh lewat `FileController` (tidak ada URL langsung) |
| `notifikasi` | Hanya `user_id` pemilik |
| Profil/akun | Hanya diri sendiri (admin mengelola lewat A6.5) |

Pelanggaran → `HttpException(404)` untuk resource milik orang lain (jangan bocorkan eksistensi), `403` untuk fitur tanpa permission.

---

## 11. Workflow dan State Machine

Transisi didefinisikan **sekali** di `config/workflow.php` dan dieksekusi oleh `SuratWorkflow` / `BansosWorkflow`. Setiap transisi: (1) validasi status asal, peran, dan prasyarat; (2) update status dalam transaksi; (3) tulis `riwayat_status_*`; (4) kirim notifikasi; (5) catat audit.

### 11.1 Status surat

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> diajukan: warga submit
    diajukan --> verifikasi: operator ambil
    verifikasi --> perlu_revisi: operator minta revisi
    perlu_revisi --> diajukan: warga kirim ulang
    verifikasi --> ditolak: operator tolak
    verifikasi --> draft_surat: berkas valid
    draft_surat --> menunggu_ttd: operator kirim ke kades
    menunggu_ttd --> dikembalikan: kades kembalikan
    dikembalikan --> draft_surat: operator perbaiki
    menunggu_ttd --> ditandatangani: kades TTD
    ditandatangani --> selesai: warga unduh / otomatis
    draft --> dibatalkan: warga batal
    diajukan --> dibatalkan: warga batal
    perlu_revisi --> dibatalkan: warga batal
```

| Dari → Ke | Aktor / Permission | Prasyarat | Efek samping |
|---|---|---|---|
| draft → diajukan | warga / `layanan.surat.ajukan` | Semua persyaratan wajib terunggah; subjek penduduk valid dan hidup | Buat `nomor_tiket`, set `sla_due_at`, snapshot data, notif `operator_surat` |
| diajukan → verifikasi | operator / `surat.verifikasi` | Belum ada `ditangani_oleh` | Set `ditangani_oleh` (klaim) |
| verifikasi → perlu_revisi | operator | Catatan wajib (A3.4) + minimal satu berkas ditandai `tidak_valid` atau catatan umum | Notif warga |
| perlu_revisi → diajukan | warga | Berkas/data diperbaiki | Notif operator |
| verifikasi → ditolak | operator | Alasan wajib | Notif warga; status final |
| verifikasi → draft_surat | operator | Semua berkas wajib `valid` | Buat `dokumen_surat` v1 dari template aktif |
| draft_surat → menunggu_ttd | operator / `surat.kirim_ttd` | Draft tersimpan; **tidak ada token `{...}` tersisa** | `dokumen_surat.status=menunggu_ttd`, hash dihitung, notif kades |
| menunggu_ttd → dikembalikan | kades / `approval.surat` | Catatan wajib | Notif operator |
| menunggu_ttd → ditandatangani | kades | Passphrase benar; hash dokumen = hash saat dikirim | Nomor surat atomik, TTD dibuat, dokumen `final` (immutable), agenda otomatis, notif warga |
| ditandatangani → selesai | sistem / warga | Warga mengunduh pertama kali (atau otomatis H+7) | |
| * → dibatalkan | warga | Hanya dari `draft`, `diajukan`, `perlu_revisi` | |

### 11.2 Status bansos

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> diajukan: warga submit
    diajukan --> verifikasi_berkas: pengelola ambil
    verifikasi_berkas --> perlu_revisi: berkas kurang
    perlu_revisi --> diajukan: warga kirim ulang
    verifikasi_berkas --> ditolak: tidak memenuhi syarat
    verifikasi_berkas --> survey: berkas valid, jadwalkan survey
    survey --> penilaian: hasil survey tersimpan
    penilaian --> menunggu_penetapan: skor final, layak
    penilaian --> tidak_layak: skor final di bawah ambang
    tidak_layak --> penilaian: sanggah diterima
    menunggu_penetapan --> layak_ditetapkan: masuk usulan SK
    layak_ditetapkan --> ditetapkan: kades setujui SK
    layak_ditetapkan --> menunggu_penetapan: SK dikembalikan/ditolak
    ditetapkan --> disalurkan: penyaluran tercatat
    disalurkan --> selesai: seluruh tahap tersalur
    draft --> dibatalkan: warga batal
    diajukan --> dibatalkan: warga batal
```

Aturan tambahan: pendaftaran hanya boleh dibuat saat `program.status = dibuka` dan waktu di antara `buka_at`–`tutup_at`; penetapan SK hanya dari program berstatus `verifikasi`; total penerima pada SK ≤ `kuota`; peringkat = urut `total_skor` menurun, tie-breaker: skor kriteria berbobot tertinggi, lalu `diajukan_at` terawal.

### 11.3 Penomoran

| Objek | Format | Kunci `penomoran` |
|---|---|---|
| Tiket surat | `SRT-YYYYMM-00001` | `tiket-srt:YYYYMM` |
| Tiket bansos | `BNS-YYYYMM-00001` | `tiket-bns:YYYYMM` |
| Nomor surat | `jenis_surat.format_nomor`, contoh `012/470/SKD/X/2026` | `surat:YYYY` |
| Nomor SK | `SK/{URUT}/{KODE_PROGRAM}/{BULAN_ROMAWI}/{TAHUN}` | `sk:YYYY` |
| No. agenda | integer, reset per tahun | `agenda:YYYY` |

Token format yang didukung: `{URUT}` (zero-pad 3), `{KLASIFIKASI}`, `{KODE}`, `{BULAN_ROMAWI}`, `{BULAN}`, `{TAHUN}`.

### 11.4 Tanda tangan digital (D-10, D-20)

```text
sign():
  1. Verifikasi passphrase kades (password_verify terhadap ttd_passphrase_hash); throttle 5 gagal → kunci 15 menit.
  2. Pastikan dokumen_surat.status = menunggu_ttd dan sha256(konten_html) == hash_sha256 tersimpan.
  3. Dalam 1 transaksi: nomor_surat = NomorService; render ulang token {NOMOR_SURAT},{TGL_SURAT}; hash final = sha256(konten_final).
  4. signature = HMAC-SHA256(hash_final | nomor | penandatangan_id | ditandatangani_at, key = APP_KEY)
  5. verify_token = bin2hex(random_bytes(16)); simpan tanda_tangan_digital; dokumen → final.
  6. QR → {APP_URL}/verifikasi/{verify_token}
verify(token): hitung ulang hash konten tersimpan + HMAC; cocok & status valid ⇒ "ASLI"; selain itu "TIDAK VALID/DICABUT".
```

Halaman verifikasi publik (A5.7) **tidak menampilkan data pribadi sensitif**: hanya jenis surat, nomor, tanggal, nama pemohon tersamar (`Budi S*****`), penandatangan, dan status.

---

## 12. Katalog 60 Interface

Kolom **Route** memakai prefix D-05. **Perm** = permission yang diperiksa. **Data & Aksi** = isi minimum agar interface dianggap lengkap. Semua halaman wajib punya: layout sesuai role, breadcrumb, judul, state kosong, pesan flash, responsif 360 px, dan lolos checklist aksesibilitas Bagian 19.

### 12.1 Anggota 1 — Portal Publik, Landing & Autentikasi (`portal`)

| ID | Interface | Route | Layout | Perm | Data & Aksi minimum | Model utama |
|---|---|---|---|---|---|---|
| A1.1 | Homepage / Landing | `GET /` | public | — | Hero + CTA (Login/Daftar), statistik publik (jumlah surat selesai, penerima bansos; dari DB), layanan unggulan, alur 4 langkah, program bansos dibuka, FAQ singkat, kontak/footer. Warga login → tombol "Ke Dashboard". | `JenisSurat`, `ProgramBansos`, `Faq` |
| A1.2 | Login Warga (NIK/Email) | `GET/POST /login`, `POST /logout` | auth | guest | 1 field identifier (NIK 16 digit **atau** email) + password + tampil/sembunyi password + "ingat saya" (opsional, P2). Throttle, pesan error netral. Redirect sesuai role / `intended` (hanya path internal). | `User`, `PercobaanAutentikasi` |
| A1.3 | Registrasi Warga | `GET/POST /daftar` | auth | guest | Wizard 3 langkah (data identitas → kontak & password → unggah foto KTP + selfie KTP). NIK + No. KK divalidasi ke master `penduduk` (nama/tanggal lahir dicocokkan). Persetujuan S&K. Setelah submit → A1.5. | `Penduduk`, `User`, `UploadService` |
| A1.4 | Lupa / Reset Password | `GET/POST /lupa-password`, `GET/POST /reset-password/{token}` | auth | guest | Input email/NIK → kirim tautan/OTP (respon sama baik akun ada/tidak). Form password baru (aturan kekuatan + meter). Token sekali pakai, 60 menit. | `PasswordReset`, `User` |
| A1.5 | Verifikasi OTP / Email / SMS | `GET/POST /verifikasi-otp`, `POST /verifikasi-otp/kirim-ulang` | auth | session pending | 6 kotak digit (auto-fokus, paste), countdown kirim ulang 60 dtk, batas percobaan, pilihan kanal sesuai pengaturan, penyamaran tujuan (`b***@mail.com`). Sukses → akun `aktif` (atau menunggu admin, D-03). | `OtpCode`, `User` |
| A1.6 | Dashboard Warga | `GET /dashboard` | app | `portal.dashboard` | Sapaan, kartu ringkas (surat berjalan, bansos berjalan, selesai), pengajuan terbaru + status badge, notifikasi, pintasan layanan, pengumuman program bansos dibuka, peringatan kelengkapan profil. | `PengajuanSurat`, `PendaftaranBansos`, `Notifikasi` |
| A1.7 | Profil Warga | `GET /akun/profil`, `POST /akun/profil` | app | `akun.profil` | Data kependudukan (read-only dari master) + data kontak (ubah dengan OTP bila email/telepon berganti) + foto profil + lihat anggota KK. Request koreksi data kependudukan (catatan ke admin, P1). | `User`, `Penduduk`, `KartuKeluarga` |
| A1.8 | Ubah Password & Keamanan | `GET /akun/keamanan`, `POST /akun/keamanan/password`, `POST /akun/keamanan/logout-semua` | app | `akun.keamanan` | Form password lama/baru/konfirmasi + meter kekuatan; daftar aktivitas login terakhir (dari `audit_log`/`percobaan_autentikasi`); tombol "Keluar dari semua perangkat" (naikkan `session_version`). | `User`, `AuditLog` |
| A1.9 | Pusat Bantuan & FAQ | `GET /bantuan`, `POST /bantuan/kontak` (P1) | public/app | — | Pencarian FAQ (server-side `q`), akordeon per kategori (`<details>`), panduan langkah, kontak desa (dari pengaturan), formulir pesan (P1). | `Faq`, `PengaturanSistem` |
| A1.10 | Syarat & Ketentuan / Privacy Policy | `GET /syarat-ketentuan`, `GET /kebijakan-privasi` | public | — | Konten dari `halaman_statis`, daftar isi (anchor), tanggal & versi pembaruan, tombol cetak, tautan kembali. | `HalamanStatis` |

### 12.2 Anggota 2 — Warga: Transaksi Surat & Bansos (`layanan`)

| ID | Interface | Route | Perm | Data & Aksi minimum | Model utama |
|---|---|---|---|---|---|
| A2.1 | Katalog Layanan Surat | `GET /warga/surat` | `layanan.surat.ajukan` | Kartu per jenis (ikon, nama, SLA, ringkasan syarat), pencarian + filter kategori, tombol "Ajukan". | `JenisSurat` |
| A2.2 | Form Pengajuan Surat Umum | `GET/POST /warga/surat/{jenisId}/ajukan` | `layanan.surat.ajukan` | Pilih subjek (diri sendiri / anggota KK), field dinamis dari `skema_form`, keperluan, simpan draft / lanjut ke A2.4. Data penduduk terisi otomatis. | `JenisSurat`, `PengajuanSurat`, `Penduduk` |
| A2.3 | Form Pengajuan Surat Nikah / Pindah | `GET/POST /warga/surat/{jenisId}/ajukan` (kategori `nikah`/`pindah`) | `layanan.surat.ajukan` | Nikah: data calon pasangan, wali, rencana akad. Pindah: alamat asal/tujuan, alasan, daftar anggota yang ikut (pilih dari KK, repeater). Validasi bersyarat per jenis. | `PengajuanSurat`, `KartuKeluarga` |
| A2.4 | Upload Berkas Persyaratan | `GET /warga/pengajuan/{id}/berkas`, `POST .../berkas`, `POST .../berkas/{berkasId}/hapus`, `POST .../kirim` | `layanan.surat.ajukan` | Dropzone per persyaratan (drag-drop + pilih berkas), validasi tipe/ukuran, pratinjau, progres, hapus/ganti sebelum dikirim, tombol "Kirim Pengajuan" aktif bila semua wajib terpenuhi. | `BerkasSurat`, `PersyaratanSurat`, `UploadService` |
| A2.5 | Katalog Program Bansos | `GET /warga/bansos` | `layanan.bansos.daftar` | Kartu program (kuota, periode, sisa waktu, status buka/tutup), filter status, indikator "Anda sudah mendaftar". | `ProgramBansos` |
| A2.6 | Form Pengajuan / Pendaftaran Bansos | `GET/POST /warga/bansos/{programId}/daftar` | `layanan.bansos.daftar` | Cek kelayakan administratif awal (1 KK 1 pendaftaran, program buka), data sosial-ekonomi (penghasilan, tanggungan, kondisi rumah, dsb.), unggah berkas persyaratan, pernyataan kebenaran data, kirim. | `PendaftaranBansos`, `BerkasBansos` |
| A2.7 | List / Histori Pengajuan Saya | `GET /warga/pengajuan` | `layanan.*.lihat_sendiri` | Histori gabungan surat dan bansos dengan filter status/periode/pencarian; detail alur dibuka dari setiap pengajuan, dan pengajuan draft/revisi memiliki aksi lanjutkan atau perbaiki berkas. | `PengajuanSurat`, `PendaftaranBansos` |
| A2.8 | Detail Tracking Status Surat | `GET /warga/surat/tracking?id={id}` | `layanan.surat.lihat_sendiri` | Halaman detail dibuka dari histori, bukan menu sidebar; tampilkan timeline, status persyaratan dan catatan operator, dengan tombol perbaiki/lengkapi berkas untuk status draft/revisi. Pengiriman ulang memakai ID pengajuan yang sama dan kembali ke antrean operator. | `PengajuanSurat`, `RiwayatStatusSurat` |
| A2.9 | Detail Tracking Status Bansos | `GET /warga/bansos/tracking?id={id}` | `layanan.bansos.lihat_sendiri` | Halaman detail dibuka dari histori, bukan menu sidebar; tampilkan stepper, status persyaratan dan catatan pengelola, dengan tombol perbaiki/lengkapi berkas untuk status draft/revisi. Pengiriman ulang memakai pendaftaran yang sama dan kembali ke antrean pengelola. | `PendaftaranBansos`, `riwayat_status_bansos` |
| A2.10 | View & Download Surat Digital / Cetak Bukti | `GET /warga/surat/pengajuan/{id}/dokumen`, `GET .../unduh` | `layanan.surat.lihat_sendiri` | Pratinjau kertas A4 (layout `print`), QR verifikasi, tombol "Cetak / Simpan PDF" (`window.print`), bukti pengajuan (untuk status belum final), hanya dokumen `final`. | `DokumenSurat`, `TandaTanganDigital`, `QrService` |

### 12.3 Anggota 3 — Operator / Petugas Surat (`operator`)

| ID | Interface | Route | Perm | Data & Aksi minimum | Model utama |
|---|---|---|---|---|---|
| A3.1 | Dashboard Operator | `GET /operator` | `surat.dashboard` | Kartu: masuk hari ini, perlu verifikasi, menunggu revisi, menunggu TTD, mendekati/lewat SLA; grafik tren 30 hari (SVG); antrean prioritas (SLA terdekat); pintasan. | `PengajuanSurat` |
| A3.2 | Data Pengajuan Surat Masuk | `GET /operator/pengajuan` | `surat.lihat` | Tabel dengan filter (status, jenis, tanggal, SLA, pencarian nama/NIK/tiket), sort, pagination, badge SLA, aksi "Ambil/Verifikasi". | `PengajuanSurat` |
| A3.3 | Detail & Verifikasi Pengajuan | `GET /operator/pengajuan/{id}`, `POST .../ambil`, `POST .../berkas/{berkasId}/verifikasi`, `POST .../setujui` | `surat.verifikasi` | Data pemohon + snapshot, viewer berkas (gambar/PDF via `FileController`), checklist keabsahan per berkas, catatan internal, riwayat; aksi: setujui→draft, minta revisi, tolak. | `PengajuanSurat`, `BerkasSurat` |
| A3.4 | Form Penolakan / Revision Request | `GET/POST /operator/pengajuan/{id}/tolak`, `GET/POST .../revisi` | `surat.verifikasi` | Pilih jenis (revisi/tolak), template alasan cepat (dropdown) + teks bebas wajib, tandai berkas bermasalah, pratinjau pesan ke warga, konfirmasi. | `PengajuanSurat`, `RiwayatStatusSurat` |
| A3.5 | Editor / Builder Draft Surat | `GET/POST /operator/pengajuan/{id}/draft`, `POST .../draft/kirim` | `surat.draft` | Pratinjau kertas A4 hasil render template dengan data nyata; field yang dapat disunting (isi/uraian) via `contenteditable` terbatas atau textarea per blok; simpan versi; validasi token tersisa; tombol kirim ke Kepala Desa. | `DokumenSurat`, `TemplateSurat`, `SuratRenderer` |
| A3.6 | Master Data Jenis Surat | `GET /operator/jenis-surat`, `POST .../{id}/hapus`, `POST .../{id}/toggle` | `surat.jenis.kelola` | Tabel jenis + status aktif (toggle), jumlah pengajuan, filter, hapus (blokir bila dipakai → arsipkan). | `JenisSurat` |
| A3.7 | Form Tambah/Edit Jenis Surat | `GET/POST /operator/jenis-surat/buat`, `GET/POST .../{id}/ubah` | `surat.jenis.kelola` | Field dasar, format nomor (dengan contoh pratinjau), SLA, **repeater persyaratan**, **builder skema form** (daftar field + tipe + wajib), simpan. | `JenisSurat`, `PersyaratanSurat` |
| A3.8 | Template Configurator Surat | `GET/POST /operator/template/{jenisId}` | `surat.template.kelola` | Editor konten HTML aman + **panel variabel dinamis** (klik untuk sisipkan `{NAMA}`,`{NIK}`, …), tabel mapping token → sumber data → format, pratinjau live dengan data contoh, validasi token tak terdaftar, versi + aktifkan. (Detail di Bagian 13.3) | `TemplateSurat`, `TemplateVariabel` |
| A3.9 | Rekapitulasi & Report Pelayanan | `GET /operator/laporan`, `GET /operator/laporan/ekspor` | `surat.laporan` | Filter periode/jenis/status; ringkasan (total, selesai, ditolak, rata-rata waktu proses, kepatuhan SLA); tabel per jenis & per bulan; grafik batang SVG; ekspor CSV; tombol cetak. | `PengajuanSurat` |
| A3.10 | Export & Cetak Buku Agenda Surat Keluar | `GET /operator/agenda`, `GET /operator/agenda/cetak`, `GET .../ekspor` | `surat.agenda` | Daftar agenda (no, tanggal, nomor surat, tujuan, perihal), filter tahun/bulan, ekspor CSV, tampilan cetak A4 landscape dengan kop dan tanda tangan. | `AgendaSuratKeluar` |

### 12.4 Anggota 4 — Tim Verifikator & Pengelola Bansos (`pengelola`)

| ID | Interface | Route | Perm | Data & Aksi minimum | Model utama |
|---|---|---|---|---|---|
| A4.1 | Dashboard Pengelola Bansos | `GET /pengelola` | `bansos.dashboard` | Kartu: pendaftar baru, verifikasi berjalan, survey terjadwal, siap dinilai, usulan SK; progres per program (progress bar); grafik pendaftar per RW (SVG); tugas hari ini. | `PendaftaranBansos` |
| A4.2 | Data Pendaftar Bansos Masuk | `GET /pengelola/pendaftar` | `bansos.lihat` | Tabel dengan filter program/status/RW/RT/pencarian, sort, pagination, indikator kelengkapan berkas, aksi lihat/verifikasi. | `PendaftaranBansos` |
| A4.3 | Detail Verifikasi Berkas Bansos | `GET /pengelola/pendaftar/{id}`, `POST .../berkas/{berkasId}/verifikasi`, `POST .../lanjut`, `POST .../revisi`, `POST .../tolak` | `bansos.verifikasi` | Profil KK + anggota, data sosial-ekonomi, viewer berkas, checklist valid/tidak per berkas, riwayat, aksi lanjut ke survey / minta revisi / tolak. | `PendaftaranBansos`, `BerkasBansos` |
| A4.4 | Form Penilaian & Scoring Kelayakan | `GET/POST /pengelola/pendaftar/{id}/penilaian` | `bansos.nilai` | Matriks kriteria (satu baris per kriteria: pilihan opsi → skor → nilai terbobot), total skor live, hasil layak/tidak (vs ambang), ringkasan survey, catatan; simpan draft / finalisasi. (Detail di 13.4) | `PenilaianBansos`, `ScoringService` |
| A4.5 | Form Schedule & Result Survey Lapangan | `GET/POST /pengelola/pendaftar/{id}/survey` | `bansos.survey` | Mode "Jadwalkan" (tanggal, jam, petugas) dan mode "Hasil" (kondisi rumah, ringkasan, rekomendasi, koordinat opsional, unggah foto bukti). Status terjadwal→selesai. | `SurveyBansos` |
| A4.6 | Master Data Program Bansos | `GET /pengelola/program`, `POST .../{id}/status`, `POST .../{id}/hapus` | `bansos.program.kelola` | Tabel program (periode, kuota, terisi, status), aksi buka/tutup/mulai verifikasi, arsip. | `ProgramBansos` |
| A4.7 | Form Tambah/Edit Program Bansos | `GET/POST /pengelola/program/buat`, `.../{id}/ubah` | `bansos.program.kelola` | Data dasar, periode, kuota, ambang; **repeater persyaratan**; **repeater kriteria + opsi** dengan penghitung total bobot (harus 100), validasi. | `ProgramBansos`, `KriteriaBansos`, `OpsiKriteriaBansos` |
| A4.8 | Ranking & Matriks Kelayakan Penerima | `GET /pengelola/program/{id}/ranking`, `POST .../ajukan-sk` | `bansos.ranking` | Tabel ranking (peringkat, nama KK, skor per kriteria dalam matriks, total, status), penanda garis kuota, filter RW, ekspor CSV, pilih calon penerima → buat usulan SK ke Kades. | `PenilaianBansos`, `SkBansos` |
| A4.9 | Form Pengajuan Sanggah / Komplain Bansos | `GET/POST /pengelola/sanggah/buat` (diinput petugas atas nama warga) + daftar `GET /pengelola/sanggah`, `POST .../{id}/putuskan` | `bansos.sanggah` | Cari pendaftaran `tidak_layak`, isi alasan/bukti, validasi jendela waktu; daftar sanggah + keputusan (terima → kembali ke penilaian, tolak + tanggapan). Warga juga dapat mengajukan dari A2.9. | `SanggahBansos` |
| A4.10 | Laporan Penyaluran & Export Data Penerima | `GET /pengelola/penyaluran`, `GET .../ekspor`, `GET .../cetak`, `POST .../catat` | `bansos.penyaluran`, `bansos.laporan` | Filter program/tahap/RW/status; catat penyaluran (tanggal, nominal, bukti); rekap total tersalur vs target; ekspor CSV; cetak berita acara. | `PenyaluranBansos` |

### 12.5 Anggota 5 — Kepala Desa / Lurah (`kades`)

| ID | Interface | Route | Perm | Data & Aksi minimum | Model utama |
|---|---|---|---|---|---|
| A5.1 | Dashboard Executive | `GET /kades` | `approval.dashboard` | KPI (surat menunggu TTD, SK menunggu, selesai bulan ini, penerima bansos), tren (SVG), antrean mendesak, ringkasan SLA, pintasan. | agregat |
| A5.2 | Antrean Approval Surat Masuk | `GET /kades/surat` | `approval.surat` | Tabel dokumen `menunggu_ttd` (pemohon, jenis, operator, tanggal kirim, umur antrean), filter, TTD massal (P2). | `DokumenSurat` |
| A5.3 | Detail Approval & Digital Signature Surat | `GET /kades/surat/{id}`, `POST .../tanda-tangan`, `POST .../kembalikan` | `approval.surat` | Pratinjau kertas A4, ringkasan pemohon, verifikasi hash, panel TTD: input **passphrase** + centang pernyataan → tanda tangan; atau kembalikan dengan catatan. Setelah TTD: tampil QR + tautan. (Detail di 13.5) | `DokumenSurat`, `SignatureService` |
| A5.4 | Antrean Approval Penetapan Penerima Bansos | `GET /kades/bansos` | `approval.bansos` | Daftar SK `menunggu_approval` (program, jumlah penerima, kuota, tanggal usul), filter. | `SkBansos` |
| A5.5 | Detail Review & Approval SK Bansos | `GET /kades/bansos/{id}`, `POST .../setujui`, `POST .../kembalikan`, `POST .../tolak` | `approval.bansos` | Ringkasan program, daftar calon penerima berperingkat + skor, perbandingan terhadap kuota, pratinjau SK; setujui (passphrase → TTD + nomor SK), kembalikan/tolak dengan catatan. | `SkBansos`, `SignatureService` |
| A5.6 | Riwayat Surat Ter-TTD | `GET /kades/riwayat` | `approval.riwayat` | Tabel dokumen ber-TTD (nomor, jenis, tanggal, status valid/dicabut), filter, buka dokumen, cabut TTD (alasan wajib, dengan passphrase). | `TandaTanganDigital` |
| A5.7 | Public Verifier QR Code Surat | `GET /verifikasi`, `POST /verifikasi`, `GET /verifikasi/{token}` | publik | Form input kode/token (atau hasil scan QR), hasil: banner **ASLI / TIDAK VALID / DICABUT**, rincian terbatas (Bagian 11.4), throttle per IP. | `TandaTanganDigital` |
| A5.8 | Analytics & Grafik Pelayanan Desa | `GET /kades/analytics` | `approval.analytics` | Filter periode; grafik garis (tren per bulan), batang (per jenis surat), donut (status), rata-rata waktu proses; semua SVG server-side + tabel data aksesibel. | agregat |
| A5.9 | Executive Summary Bansos (Peta RT/RW) | `GET /kades/bansos-ringkasan` | `approval.ringkasan_bansos` | Pilih program; **tile map** RW×RT (grid CSS, intensitas warna = jumlah penerima/pendaftar), tooltip, tabel sebaran, total vs kuota, tingkat serapan. | agregat |
| A5.10 | Laporan Pertanggungjawaban (LPJ) | `GET /kades/lpj`, `GET/POST /kades/lpj/buat`, `GET /kades/lpj/{id}/cetak`, `POST .../finalisasi` | `approval.lpj` | Pilih periode & jenis; sistem menyusun ringkasan angka (snapshot `data_json`); edit narasi; finalisasi; cetak A4 dengan kop & TTD. | `Lpj` |

### 12.6 Anggota 6 — Super Admin (`admin`)

| ID | Interface | Route | Perm | Data & Aksi minimum | Model utama |
|---|---|---|---|---|---|
| A6.1 | Dashboard Super Admin | `GET /admin` | `admin.dashboard` | KPI (penduduk, KK, user aktif, pending registrasi), pendaftaran menunggu persetujuan, aktivitas audit terbaru, kesehatan sistem (versi PHP/MySQL, ruang disk, backup terakhir, mode maintenance). | agregat |
| A6.2 | Master Data Kependudukan (CRUD) | `GET /admin/penduduk`, `GET/POST .../buat`, `GET/POST .../{id}/ubah`, `POST .../{id}/hapus`, `GET .../{id}` | `admin.penduduk.kelola` | Tabel server-side (cari NIK/nama/KK, filter RT/RW/jenis kelamin/status), sort, pagination, tambah/ubah (modal atau halaman), soft delete + konfirmasi, ekspor CSV, tautan ke KK. (Detail 13.6) | `Penduduk` |
| A6.3 | Tambah/Import Bulk Data Warga | `GET /admin/penduduk/impor`, `POST .../unggah`, `POST .../konfirmasi`, `GET .../template` | `admin.penduduk.impor` | Unduh template CSV, unggah, **pratinjau & validasi per baris** (error/valid/duplikat), pilih mode (lewati/perbarui duplikat), konfirmasi → eksekusi dalam transaksi, laporan hasil + unduh CSV baris gagal. | `ImportService` |
| A6.4 | Detail Data Keluarga / KK View | `GET /admin/kk/{id}` | `admin.kk.lihat` | Tampilan menyerupai kartu KK (kepala, alamat, RT/RW, anggota + hubungan), edit/pindah anggota, riwayat pengajuan KK ini, cetak. | `KartuKeluarga`, `Penduduk` |
| A6.5 | User Management & Roles | `GET /admin/user`, `GET/POST .../buat`, `GET/POST .../{id}/ubah`, `POST .../{id}/status`, `POST .../{id}/reset-password`, `POST .../{id}/setujui` | `admin.user.kelola` | Tabel user + filter role/status, buat akun staf (password sementara + `must_change_password`), suspend/aktifkan, reset password, setujui/tolak registrasi pending (lihat KTP & selfie), cegah admin menonaktifkan dirinya sendiri / admin terakhir. | `User`, `Role` |
| A6.6 | Setting Permission / Hak Akses per Role | `GET /admin/role`, `GET/POST /admin/role/{id}/permission` | `admin.role.kelola` | Matriks permission (grup × izin) per role, centang/simpan, indikator 🔒, tombol reset ke default, ringkasan perubahan sebelum simpan, dampak ke jumlah user. | `Role`, `Permission` |
| A6.7 | Master Data Struktur Wilayah | `GET /admin/wilayah`, `GET/POST .../buat`, `GET/POST .../{id}/ubah`, `POST .../{id}/hapus` | `admin.wilayah.kelola` | Tampilan pohon Dusun→RW→RT, tambah/ubah/hapus (blokir bila ada KK), pindahkan induk, kepala wilayah, jumlah KK/penduduk per node. | `Wilayah` |
| A6.8 | System Audit Log / Activity Trail | `GET /admin/audit`, `GET /admin/audit/{id}`, `GET .../ekspor` | `admin.audit.lihat` | Filter pengguna/aksi/entitas/rentang waktu/IP, pencarian, detail sebelum-sesudah (diff), ekspor CSV, **tanpa tombol ubah/hapus**. | `AuditLog` |
| A6.9 | Pengaturan Umum Aplikasi | `GET/POST /admin/pengaturan` | `admin.pengaturan` | Tab: Identitas Desa (logo, kop, pejabat), Registrasi & Keamanan, Surat & Penomoran, Bansos, Notifikasi/OTP, Upload; validasi per kunci; peringatan akun demo di produksi. | `PengaturanSistem` |
| A6.10 | Database Backup & Maintenance Mode | `GET /admin/backup`, `POST .../buat`, `GET .../{id}/unduh`, `POST .../{id}/hapus`, `POST /admin/maintenance` | `admin.backup` | Buat backup (dump SQL via PHP/PDO, tanpa shell), daftar + checksum + unduh + hapus, retensi otomatis, toggle **maintenance mode** (Super Admin tetap dapat masuk), pesan kustom. | `BackupService` |

---

## 13. Blueprint 6 Interface Representatif

Enam interface berikut adalah **referensi implementasi mendalam** (satu per anggota). Agent wajib mengimplementasikannya paling dulu di modulnya karena pola yang sama dipakai interface lain. Setiap blueprint mendefinisikan pasangan **Controller – Model – View – CSS**, aturan validasi, SQL kunci, dan kriteria selesai.

### 13.1 A1.2 — Login Warga

| Item | Spesifikasi |
|---|---|
| Controller | `App\Controllers\Portal\AuthController@showLogin`, `@login`, `@logout` |
| Service/Model | `AuthService::attempt()`, `User::findByIdentifier()`, `PercobaanAutentikasi::record()/countRecent()` |
| View | `app/views/portal/auth/login.php` (layout `auth`) |
| CSS | `public/css/modules/portal.css` → `.auth`, `.auth__panel`, `.auth__aside`, `.password-toggle` |
| JS | `public/js/modules/portal.js` → toggle password, deteksi NIK vs email (hanya hint), `data-submit-lock` |

**Aturan validasi**

| Field | Aturan |
|---|---|
| `identifier` | `required|string|max:150`; jika 16 digit angka → NIK; jika mengandung `@` → email (`email`); selain itu error "Masukkan NIK 16 digit atau email yang valid" |
| `password` | `required|string|max:255` |

**Alur `login`**

```text
1. Cek throttle (identifier + IP). Terlampaui → 429 dengan pesan netral + sisa waktu tunggu.
2. User::findByIdentifier (NIK bila 16 digit, else email, lowercase), WHERE deleted_at IS NULL.
3. password_verify() — jalankan juga password_verify terhadap hash dummy bila user tidak ada (samakan waktu respon).
4. Catat percobaan (berhasil/gagal) + audit auth.login / auth.login_failed.
5. status ≠ aktif: pending → redirect /verifikasi-otp (atau pesan menunggu persetujuan), suspend/ditolak → pesan netral.
6. Sukses: session_regenerate_id(true); simpan user_id, role, session_version; password_needs_rehash → rehash.
7. must_change_password=1 → redirect /akun/keamanan (paksa ganti).
8. Redirect: intended (hanya path internal diawali '/' dan bukan '//') atau dashboard sesuai role.
```

Pesan gagal **selalu sama**: "NIK/email atau password salah." (tidak membedakan akun ada/tidak). SQL kunci:

```sql
SELECT u.*, r.kode AS role_kode FROM users u
JOIN roles r ON r.id = u.role_id
WHERE (u.nik = :id OR u.email = :id2) AND u.deleted_at IS NULL LIMIT 1;
```

Peta redirect role: `warga→/dashboard`, `operator_surat→/operator`, `pengelola_bansos→/pengelola`, `kepala_desa→/kades`, `super_admin→/admin`.

**Selesai bila:** login 5 role berhasil; 6 kegagalan beruntun memicu 429; payload `' OR 1=1 --` tidak berpengaruh; session ID berubah setelah login; open-redirect (`?next=//evil.com`) ditolak; responsif 360 px; fokus & label terbaca screen reader.

### 13.2 A2.2 — Form Pengajuan Surat Umum

| Item | Spesifikasi |
|---|---|
| Controller | `Layanan\PengajuanSuratController@create`, `@store` |
| Service/Model | `JenisSurat::findAktif()`, `PengajuanSurat::create()`, `Penduduk::anggotaKk()`, `SuratWorkflow::submit()` (dipanggil di A2.4) |
| View | `app/views/layanan/surat/form_umum.php` |
| CSS/JS | `modules/layanan.css` (`.stepper`, `.form-grid`, `.subject-card`); `layanan.js` (tampilkan field bersyarat) |

**Perilaku:**

1. Pilih **subjek** (radio kartu: diri sendiri / anggota KK lain). Data penduduk subjek tampil read-only (nama, NIK tersamar, TTL, alamat).
2. **Field dinamis** dirender dari `jenis_surat.skema_form` (JSON, contoh di bawah). Tipe: `text,textarea,number,date,select,radio,checkbox`; atribut `name,label,type,required,options,help,max,pattern`.
3. Validasi **dibangun dinamis dari skema** di server; kunci input di-namespace `f[<name>]` → disimpan ke `data_form`.
4. Tombol: **Simpan Draft** (status `draft`) dan **Lanjut Unggah Berkas** (simpan + redirect A2.4). Stepper 3 langkah (Data → Berkas → Kirim).
5. Subjek harus anggota KK pemohon dan `status_hidup='hidup'`; selain itu 403/422.

```json
[
  {"name":"keperluan","label":"Keperluan","type":"select","required":true,
   "options":["Melamar pekerjaan","Administrasi bank","Beasiswa","Lainnya"]},
  {"name":"keperluan_lain","label":"Sebutkan keperluan","type":"text","required":false,"show_if":{"keperluan":"Lainnya"}},
  {"name":"lama_tinggal_tahun","label":"Lama tinggal (tahun)","type":"number","required":true,"min":0,"max":120},
  {"name":"catatan","label":"Keterangan tambahan","type":"textarea","required":false,"max":500}
]
```

**Selesai bila:** draft tersimpan dan dapat dilanjutkan dari A2.7; field wajib kosong → pesan per-field berbahasa Indonesia dengan `old()` terjaga; subjek di luar KK ditolak; `show_if` berfungsi tanpa JS (server tetap validasi bersyarat).

### 13.3 A3.8 — Template Configurator Surat (Dynamic Variable Mapping)

| Item | Spesifikasi |
|---|---|
| Controller | `Operator\TemplateController@edit`, `@update`, `@preview` (POST → JSON/HTML), `@activate` |
| Service/Model | `TemplateSurat`, `TemplateVariabel`, `SuratRenderer`, config `surat_sources.php` |
| View | `app/views/operator/template/configurator.php` |
| CSS/JS | `modules/operator.css` (`.configurator`, `.var-chip`, `.paper`), `operator.js` (sisipkan token di posisi kursor, preview debounce) |

**Layout 3 panel (Grid):** kiri **Editor** (textarea/contenteditable + toolbar: tebal, miring, rata, daftar), tengah **Kertas pratinjau A4** (render dengan data contoh), kanan **Panel Variabel** (chip token) dan **Tabel mapping**.

**Registry sumber variabel** (`config/surat_sources.php`) — daftar tertutup (**whitelist**; token tidak boleh membaca kolom arbitrer):

| Token default | Sumber | Contoh hasil | Format |
|---|---|---|---|
| `{NAMA}` | `penduduk.nama` | Budi Santoso | `uppercase` opsional |
| `{NIK}` | `penduduk.nik` | 3500… | — |
| `{TEMPAT_LAHIR}`, `{TGL_LAHIR}` | `penduduk.tempat_lahir`, `penduduk.tanggal_lahir` | Malang, 12 Mei 1990 | `tanggal_panjang` |
| `{JENIS_KELAMIN}`, `{AGAMA}`, `{PEKERJAAN}`, `{STATUS_KAWIN}` | `penduduk.*` | | |
| `{ALAMAT}`, `{RT}`, `{RW}`, `{DUSUN}` | `kk.alamat`, `wilayah.*` | | |
| `{NO_KK}` | `kk.no_kk` | | |
| `{KEPERLUAN}` dan field form lain | `form.<name>` | | |
| `{NOMOR_SURAT}`, `{TGL_SURAT}` | `sistem.nomor_surat`, `sistem.tanggal_surat` | diisi saat TTD | |
| `{NAMA_DESA}`, `{KECAMATAN}`, `{KABUPATEN}`, `{ALAMAT_KANTOR}` | `pengaturan.app.*` | | |
| `{NAMA_KADES}`, `{NIP_KADES}`, `{JABATAN_KADES}` | `pengaturan.app.kades_*` | | |
| `{QR_VERIFIKASI}` | `sistem.qr` | SVG QR | — |

**Aturan:**

- Konten HTML disimpan setelah **sanitasi whitelist tag/atribut** (`p,br,strong,em,u,ul,ol,li,table,thead,tbody,tr,th,td,h1-h4,div,span` dengan atribut `class`, `colspan`, `rowspan`, `style` terbatas ke properti aman `text-align,font-weight,margin,padding,width`). `script`, event handler (`on*`), `iframe`, `javascript:` dibuang.
- `SuratRenderer::render($template, $context)`: ganti token via **regex `\{([A-Z0-9_]+)\}`** terhadap map yang sudah di-escape (`e()`); token tak dikenal **tidak diganti** dan dilaporkan sebagai peringatan; hasil `{QR_VERIFIKASI}` disisipkan sebagai SVG tepercaya.
- Simpan = membuat **versi baru** (`versi+1`); "Aktifkan" menandai satu versi aktif per jenis dalam transaksi. Pengajuan yang sudah memakai versi lama tidak terpengaruh.
- Pratinjau memakai **data contoh** (penduduk fiktif) atau memilih pengajuan nyata (opsional).
- Kolom mapping: operator dapat mengubah label, format, dan nilai default per token; sumber hanya dari dropdown registry.

**Selesai bila:** klik chip menyisipkan token di posisi kursor; token tak terdaftar ditandai merah dengan pesan; XSS `<script>` & `<img onerror>` terbuang saat disimpan; versi dan aktivasi benar; pratinjau persis sama dengan A3.5/A2.10 (kelas `.paper` bersama di `surat.css`).

### 13.4 A4.4 — Form Penilaian & Scoring Kelayakan

| Item | Spesifikasi |
|---|---|
| Controller | `Pengelola\PenilaianController@form`, `@saveDraft`, `@finalize` |
| Service/Model | `ScoringService`, `PenilaianBansos`, `PenilaianBansosDetail`, `KriteriaBansos`, `OpsiKriteriaBansos`, `BansosWorkflow` |
| View | `app/views/pengelola/penilaian/form.php` |
| CSS/JS | `modules/pengelola.css` (`.score-matrix`, `.score-total`, `.verdict`), `pengelola.js` (hitung total live; hanya UX) |

**Rumus (D-14):**

```text
skor_kriteria_i  = skor opsi yang dipilih (0–100)
nilai_terbobot_i = skor_kriteria_i × bobot_i / 100
total_skor       = Σ nilai_terbobot_i      (0–100, 2 desimal)
hasil            = 'layak' jika total_skor ≥ program.ambang_kelayakan, selain itu 'tidak_layak'
```

`ScoringService::hitung(programId, pilihan[])` **dihitung ulang di server** dari tabel opsi (skor dari DB, bukan dari input klien). Input klien hanya `opsi_id` per kriteria; opsi harus milik kriteria tersebut (cek FK silang).

**Tampilan:** panel kiri ringkasan pendaftar + hasil survey (read-only); kanan **matriks**: baris = kriteria (nama, bobot), kolom = radio opsi + skor; baris total + lencana hasil. `Simpan Draft` (boleh sebagian) dan `Finalisasi` (semua kriteria wajib terisi; konfirmasi dialog; setelah final read-only, status → `menunggu_penetapan` atau `tidak_layak`).

**SQL kunci:**

```sql
SELECT k.id, k.nama, k.bobot, o.id AS opsi_id, o.label, o.skor
FROM kriteria_bansos k JOIN opsi_kriteria_bansos o ON o.kriteria_id = k.id
WHERE k.program_id = :pid ORDER BY k.urutan, o.urutan;
```

**Selesai bila:** total di server = total di klien; manipulasi `skor` via devtools tidak berpengaruh; opsi kriteria lain ditolak; penilaian final tidak dapat diubah; hasil dan riwayat status tercatat; audit `bansos.score_final`.

### 13.5 A5.3 — Detail Approval & Digital Signature Surat

| Item | Spesifikasi |
|---|---|
| Controller | `Kades\ApprovalSuratController@show`, `@sign`, `@returnToOperator` |
| Service/Model | `SignatureService`, `NomorService`, `DokumenSurat`, `TandaTanganDigital`, `AgendaSuratKeluar`, `SuratWorkflow`, `QrService` |
| View | `app/views/kades/approval_surat/detail.php` |
| CSS/JS | `modules/kades.css` (`.sign-panel`, `.sign-state`), `surat.css` (`.paper`), `kades.js` (aktifkan tombol bila centang + passphrase terisi) |

**Layout:** kiri pratinjau kertas A4 (dengan placeholder TTD "Menunggu tanda tangan"), kanan panel: ringkasan pemohon, status verifikasi integritas (hash cocok ✔/✖), riwayat operator, **Form TTD** (passphrase `type=password`, centang pernyataan, tombol "Tanda Tangani Dokumen"), dan **Form Kembalikan** (catatan wajib).

**Alur `sign`:** ikuti Bagian 11.4 seluruhnya dalam satu transaksi; kegagalan passphrase **tidak mengubah apa pun** dan dicatat (`ttd.failed`). Setelah sukses: redirect ke halaman yang sama menampilkan **kertas ber-QR**, nomor surat, dan tautan verifikasi; notifikasi ke warga dan operator.

**Selesai bila:** passphrase salah ditolak + throttle; dokumen yang diubah setelah dikirim (hash tidak cocok) **tidak dapat** ditandatangani; TTD ganda diblokir (idempoten); nomor surat tanpa celah; QR terbaca dan membuka A5.7 dengan hasil "ASLI"; mengubah satu karakter di `konten_html` langsung membuat verifikasi "TIDAK VALID".

### 13.6 A6.2 — Master Data Kependudukan (CRUD)

| Item | Spesifikasi |
|---|---|
| Controller | `Admin\PendudukController@index`, `@create`, `@store`, `@show`, `@edit`, `@update`, `@destroy`, `@export` |
| Model | `Penduduk` (`paginate` dengan filter + join `kartu_keluarga`/`wilayah`), `KartuKeluarga`, `Wilayah` |
| View | `app/views/admin/penduduk/index.php` (+ `_form.php` dipakai tambah/ubah) |
| CSS/JS | `modules/admin.css` (`.data-table`, `.toolbar`, `.chip-filter`), `admin.js` (dialog konfirmasi hapus, filter RW→RT bertingkat) |

**Daftar:** kolom — NIK (tersamar kecuali hover/klik "tampilkan" berhak), Nama, JK, TTL/Umur, No. KK, RT/RW, Pekerjaan, Status, Aksi. Filter: `q` (NIK/nama/No. KK), `rw`, `rt`, `jk`, `status_hidup`, `per_page`. Sort whitelist: `nama, nik, tanggal_lahir, created_at`.

**Validasi form:**

| Field | Aturan |
|---|---|
| `nik` | `required|nik|unique:penduduk,nik[,id]` (16 digit; **cek logika tanggal lahir** pada digit 7–12 sebagai peringatan, bukan penolakan, P1) |
| `kk_id` / `no_kk` | `required|exists:kartu_keluarga,id` (atau buat KK baru dalam form, P1) |
| `nama` | `required|string|max:150` |
| `jenis_kelamin` | `required|in:L,P` |
| `tanggal_lahir` | `required|date|date_before:today` |
| `hubungan_keluarga` | `required|in:…`; hanya **satu** `kepala_keluarga` per KK |
| `telepon`, `email` | `nullable|phone_id` / `nullable|email` |

**Aturan bisnis:** hapus = soft delete; ditolak (422) bila penduduk punya akun aktif atau pengajuan berjalan → sarankan status `pindah`/`meninggal`. Perubahan dicatat di audit dengan **diff data sebelum/sesudah**. Kepala keluarga tidak boleh dihapus selama KK masih punya anggota lain.

**Selesai bila:** CRUD penuh; pencarian + filter + sort + pagination bekerja bersama (state query string dipertahankan); NIK duplikat ditolak (baik via form maupun race condition → tangkap error 1062); hapus memerlukan konfirmasi; NIK tersamar pada role tanpa izin lihat penuh.

---

## 14. Keamanan

Seluruh butir di bawah **WAJIB** dan diuji di Bagian 19.

| Area | Kontrol |
|---|---|
| **SQL Injection** | PDO prepared penuh (`EMULATE_PREPARES=false`); nama kolom/tabel/ORDER hanya dari whitelist; `LIMIT/OFFSET` di-cast int; dilarang concat input ke SQL. `LIKE` memakai `escapeLike()` + `ESCAPE '\\'`. |
| **XSS** | `e()` (`htmlspecialchars` ENT_QUOTES\|ENT_SUBSTITUTE, UTF-8) di semua output; template surat disanitasi whitelist (13.3); CSP `script-src 'self'`; JSON ke JS lewat `data-*` atau `<script type="application/json">` yang di-`json_encode` dengan `JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT`. |
| **CSRF** | Token per-session di semua POST + `SameSite=Lax`; logout via POST. |
| **Autentikasi** | `password_hash` (Argon2id/bcrypt cost ≥12), `password_needs_rehash`; kebijakan: min 10 karakter, harus ada huruf besar/kecil/angka, bukan sama dengan NIK/email/nama; throttle (7.1); respon netral; regenerasi session. |
| **Session** | `HttpOnly`, `Secure` (HTTPS), `SameSite=Lax`, `use_strict_mode`, `use_only_cookies`, idle timeout, absolute timeout 8 jam, invalidasi via `session_version`. |
| **Otorisasi / IDOR** | Permission (Bagian 10.1) **+** pemeriksaan kepemilikan (10.3) di setiap action ber-`{id}`. Uji dengan akun warga A mengakses data warga B. |
| **Upload** | Whitelist ekstensi **dan** MIME via `finfo` (`image/jpeg`, `image/png`, `application/pdf`); cek magic bytes; maks `upload.maks_mb`; nama file acak (`bin2hex(random_bytes(16))` + ekstensi dari MIME); simpan di `storage/` luar webroot; **tidak dieksekusi**; gambar dapat di-re-encode GD (hapus EXIF/GPS) bila `gd` tersedia; PDF dilayani `Content-Disposition` + `nosniff`. |
| **Penyajian berkas** | Hanya via `FileController` dengan ACL; `X-Content-Type-Options: nosniff`; `Cache-Control: private`. |
| **Header keamanan** | `Content-Security-Policy` (D-17, termasuk `default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'`), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`, HSTS saat HTTPS. |
| **Open redirect** | Parameter `next`/`intended` hanya path internal. |
| **Mass assignment** | `$fillable` per model; controller memilih field eksplisit dari hasil `validate()`. |
| **Privasi data** | NIK/KK tersamar default; data pribadi tidak masuk log/URL; verifikasi publik minimal data; audit trail akses data sensitif (lihat NIK penuh, unduh berkas). |
| **Rate limiting** | `ThrottleMiddleware` untuk login, OTP, reset password, verifikasi publik, passphrase TTD, registrasi. |
| **Error handling** | `APP_DEBUG=0` di produksi; pesan generik; detail ke `storage/logs/app-YYYY-MM-DD.log`. |
| **Integritas dokumen** | Hash SHA-256 + HMAC; dokumen final immutable; audit append-only. |
| **Backup/Restore** | Dump disimpan di `storage/backups/` (diblokir web); nama acak; unduh hanya `admin.backup`; **password tidak tersimpan plaintext** (sudah hash). |
| **Server** | `Options -Indexes`; blokir akses ke `app/`, `config/`, `storage/`, `database/`, `.env` (Bagian 16.3). |

**Daftar berkas `.htaccess` yang wajib ada:** root (rewrite ke `public/` bila diakses via subfolder), `public/.htaccess` (front controller), `storage/.htaccess` & `app/.htaccess` & `config/.htaccess` & `database/.htaccess` berisi `Require all denied` (dan `Deny from all` untuk Apache 2.2).

---

## 15. Design System dan Native CSS

File: `public/css/style.css` (global, **wajib** dipakai semua modul), `surat.css` (kertas A4 + cetak), dan `modules/<modul>.css` (hanya gaya khusus modul, **tidak boleh** mendefinisikan ulang token global).

### 15.1 Design token (CSS Custom Properties)

```css
:root {
  /* Warna dasar — tema pemerintahan: Navy, Blue, White, Slate */
  --navy-900:#0b1f3a; --navy-800:#102a4c; --navy-700:#17386a;
  --blue-600:#1d4ed8; --blue-500:#2563eb; --blue-100:#dbeafe; --blue-50:#eff6ff;
  --slate-900:#0f172a; --slate-700:#334155; --slate-500:#64748b; --slate-300:#cbd5e1;
  --slate-200:#e2e8f0; --slate-100:#f1f5f9; --slate-50:#f8fafc; --white:#fff;
  --gold-500:#b8860b;                       /* aksen resmi, hemat */
  --green-600:#15803d; --green-100:#dcfce7;
  --amber-600:#b45309; --amber-100:#fef3c7;
  --red-600:#b91c1c;   --red-100:#fee2e2;

  /* Semantik */
  --c-bg:var(--slate-50); --c-surface:var(--white); --c-border:var(--slate-200);
  --c-text:var(--slate-900); --c-muted:var(--slate-500);
  --c-primary:var(--blue-600); --c-primary-contrast:#fff; --c-nav:var(--navy-900);
  --c-focus:#f59e0b;

  /* Tipografi: system font stack (tanpa CDN) */
  --font-sans:system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;
  --font-mono:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
  --fs-xs:.75rem; --fs-sm:.875rem; --fs-md:1rem; --fs-lg:1.125rem;
  --fs-xl:1.375rem; --fs-2xl:1.75rem; --fs-3xl:2.25rem;

  /* Spasi, radius, bayangan, layout */
  --sp-1:.25rem; --sp-2:.5rem; --sp-3:.75rem; --sp-4:1rem; --sp-5:1.5rem; --sp-6:2rem; --sp-8:3rem;
  --r-sm:.375rem; --r-md:.625rem; --r-lg:1rem;
  --shadow-sm:0 1px 2px rgb(15 23 42/.06); --shadow-md:0 4px 12px rgb(15 23 42/.10);
  --sidebar-w:264px; --sidebar-w-collapsed:72px; --topbar-h:60px; --content-max:1280px;
  --ease:cubic-bezier(.2,.8,.2,1); --dur:.18s;
}
```

Kontras teks vs latar **≥ 4,5:1** (AA). Dilarang menulis warna hex literal di luar blok token (kecuali `surat.css` untuk kertas).

### 15.2 Komponen wajib dalam `style.css`

| Kelompok | Kelas utama |
|---|---|
| Reset & dasar | `*,::before,::after{box-sizing:border-box}`, tipografi, `:focus-visible` outline jelas (`--c-focus`), `.sr-only`, `.skip-link` |
| Layout aplikasi | `.app`, `.app__sidebar`, `.app__main`, `.topbar`, `.content`, `.page-header`, `.breadcrumb`; sidebar responsif (lihat 15.3) |
| Layout publik/auth | `.public-header`, `.hero`, `.section`, `.footer`, `.auth` (2 kolom → 1 kolom) |
| Grid sistem | `.grid` (+ `--cols-2/3/4` via `repeat(auto-fit,minmax(...))`), `.stack`, `.cluster`, `.u-*` utilitas jarak/teks/tampil |
| Kartu & statistik | `.card`, `.card__header/__body/__footer`, `.stat-card` (angka, label, tren) |
| Tombol | `.btn`, `--primary/--secondary/--ghost/--danger/--success`, `--sm/--lg`, `--icon`, `[disabled]`, `.is-loading` |
| Form | `.form`, `.form-grid`, `.field`, `.field__label/__control/__help/__error`, `.is-invalid`, `input/select/textarea`, `.check`, `.switch`, `.input-group`, `.dropzone`, `.repeater`, `.otp` (kotak digit) |
| Tabel | `.table-wrap`, `.table`, `.table--striped`, `.table--hover`, sticky header, kolom aksi, `.table-toolbar`, **mode kartu** di mobile (`data-label` + `::before`) |
| Badge status | `.badge` + `--success/--warning/--danger/--info/--neutral`; pemetaan di `status_badge()` (lihat 15.5) |
| Navigasi | `.nav`, `.nav__item`, `.nav__item--active`, `.tabs`, `.pagination`, `.stepper` |
| Umpan balik | `.alert` (`--success/--warning/--danger/--info`), `.toast`, `.empty-state`, `.skeleton`, `.progress` |
| Overlay | `.dialog` (elemen `<dialog>`), `.dropdown`, `.tooltip` (CSS murni) |
| Timeline | `.timeline`, `.timeline__item` (titik, garis, waktu, aktor) |
| Kertas surat | `.paper` (A4: `210mm×297mm`, margin 20mm, font serif), `.paper__kop`, `.paper__ttd`, `.paper__qr` |
| Grafik SVG | `.chart`, `.chart__bar`, `.chart__line`, `.chart__legend` (warna dari token) |
| Tile map | `.tilemap` (Grid), `.tile` + `data-level="0..5"` untuk intensitas |

### 15.3 Layout dan responsif (mobile-first)

| Breakpoint | Perilaku |
|---|---|
| `< 640px` | Sidebar off-canvas (tombol hamburger, `aria-expanded`, tutup via overlay/Esc), tabel → mode kartu, grid 1 kolom, tombol penuh lebar pada form |
| `640–1023px` | Sidebar off-canvas, grid 2 kolom, tabel scroll horizontal |
| `≥ 1024px` | Sidebar tetap `--sidebar-w`, dapat diciutkan ke ikon (`--sidebar-w-collapsed`, preferensi disimpan di `localStorage`), grid hingga 4 kolom |
| `≥ 1440px` | Konten dibatasi `--content-max` dan terpusat |

Gunakan `@media (min-width:…)` (mobile-first), `grid-template-columns: repeat(auto-fit, minmax(240px,1fr))`, `clamp()` untuk tipografi hero, `@media (prefers-reduced-motion: reduce)` mematikan animasi, dan `@media (prefers-color-scheme: dark)` opsional (P2, via token).

### 15.4 Aturan CSS

1. Metodologi **BEM**; selektor maksimal 3 tingkat; **tanpa `!important`** (kecuali utilitas `u-hidden` dan `@media print`).
2. Tidak ada `style=""` inline pada elemen dan tidak ada `<style>` di view (selaras D-17). Nilai dinamis (mis. lebar progress) via atribut `data-*` + kelas diskret (`.progress__bar[data-value="60"]` untuk kelipatan 5) atau `<svg>` atribut.
3. Urutan file CSS: `style.css` → `surat.css` (bila perlu) → `modules/<modul>.css`. Tiap file diawali daftar isi komentar.
4. Ikon: `<svg class="icon"><use href="/img/icons.svg#nama"/></svg>`; ukuran via `.icon` (`1.25em`), `fill/stroke: currentColor`. Set minimum ikon: `home, user, users, file-text, folder, upload, download, check, x, alert, info, clock, search, filter, plus, edit, trash, eye, eye-off, lock, key, shield, bell, menu, chevron-down/right/left, calendar, printer, qr, map, chart, settings, logout, mail, phone, wallet, clipboard, stamp, database, home-heart`.
5. Fokus keyboard selalu terlihat; target sentuh ≥ 44×44 px; jangan mengandalkan warna saja (badge selalu bermuatan teks).

### 15.5 Pemetaan status → badge

| Varian | Status |
|---|---|
| `neutral` | `draft`, `dibatalkan`, `terjadwal` |
| `info` | `diajukan`, `verifikasi`, `verifikasi_berkas`, `draft_surat`, `survey`, `penilaian`, `diproses` |
| `warning` | `perlu_revisi`, `menunggu_ttd`, `menunggu_penetapan`, `menunggu_approval`, `dikembalikan`, `pending` |
| `success` | `ditandatangani`, `selesai`, `layak`, `layak_ditetapkan`, `ditetapkan`, `disalurkan`, `tersalur`, `aktif`, `valid`, `diterima` |
| `danger` | `ditolak`, `tidak_layak`, `gagal`, `suspend`, `dicabut`, `tidak_valid` |

### 15.6 Cetak dan kertas surat (`surat.css`)

```css
@page { size: A4; margin: 0; }
@media print {
  body { background:#fff; }
  .app__sidebar,.topbar,.page-header,.no-print,.btn { display:none !important; }
  .paper { box-shadow:none; margin:0; width:210mm; min-height:297mm; page-break-after:always; }
}
```

Kop surat: logo + nama pemerintah desa/kecamatan/kabupaten + alamat; garis ganda; judul tengah (underline), nomor; isi; blok tanda tangan di kanan (nama, NIP) + QR di kiri bawah; footer "Dokumen ini ditandatangani secara elektronik. Verifikasi: {URL}".

---

## 16. Panduan Menjalankan

### 16.1 Prasyarat

| Komponen | Minimum |
|---|---|
| PHP | 8.1+ (disarankan 8.2/8.3) dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`; opsional `gd`, `zip` |
| MySQL | 8.0+ (atau MariaDB 10.6+) |
| Web server | Apache 2.4 dengan `mod_rewrite` (XAMPP/Laragon) **atau** built-in server `php -S` (pengembangan) |
| Git | 2.30+ |

### 16.2 Langkah umum

```bash
# 1. Ambil kode
git clone <url-repo> portal-desa && cd portal-desa

# 2. Konfigurasi lingkungan
cp .env.example .env
php bin/generate-key.php        # mengisi APP_KEY (32 byte acak, base64) di .env

# 3. Buat database (sekali)
mysql -u root -p -e "CREATE DATABASE portal_desa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Skema + migrasi + data demo
php bin/migrate.php
php bin/seed.php --fresh

# 5. Jalankan (opsi cepat, tanpa Apache)
php -S localhost:8000 -t public public/router.php
# → http://localhost:8000 (login dengan akun demo, Bagian 8)
```

`.env.example` (wajib lengkap):

```ini
APP_NAME="Portal Layanan Desa"
APP_ENV=local            # local | production
APP_DEBUG=1              # 0 di produksi
APP_URL=http://localhost:8000
APP_KEY=                 # diisi bin/generate-key.php
APP_TIMEZONE=Asia/Jakarta
TRUSTED_PROXIES=

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=portal_desa
DB_USER=root
DB_PASS=

MAIL_DRIVER=log          # log | smtp
OTP_DRIVER=log           # log | (sms gateway: di luar cakupan)
SESSION_NAME=portal_sid
```

### 16.3 XAMPP (Windows)

1. Instal XAMPP (PHP ≥ 8.1). Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Salin proyek ke `C:\xampp\htdocs\portal-desa`.
3. Buka `http://localhost/phpmyadmin` → buat database `portal_desa` (utf8mb4_unicode_ci).
4. Salin `.env.example` → `.env`; sesuaikan `DB_*` (default XAMPP: user `root`, password kosong) dan `APP_URL=http://localhost/portal-desa/public`.
5. Jalankan perintah CLI dari folder proyek memakai PHP bawaan XAMPP:
   ```bat
   C:\xampp\php\php.exe bin\generate-key.php
   C:\xampp\php\php.exe bin\migrate.php
   C:\xampp\php\php.exe bin\seed.php --fresh
   ```
6. Akses `http://localhost/portal-desa/` (root `.htaccess` mengarahkan ke `public/`) atau gunakan **virtual host** (disarankan, 16.5).
7. Pastikan `storage/` dapat ditulis (Windows biasanya sudah).

### 16.4 Laragon (Windows)

1. Instal Laragon Full; **Start All**.
2. Taruh proyek di `C:\laragon\www\portal-desa`.
3. Laragon otomatis membuat virtual host `http://portal-desa.test` (Menu → Apache → *Auto virtual hosts*). Karena *document root* harus `public/`, atur via **Menu → Apache → sites-enabled → portal-desa.test.conf**: `DocumentRoot "C:/laragon/www/portal-desa/public"`.
4. Buat database lewat HeidiSQL/terminal Laragon, isi `.env` (`APP_URL=http://portal-desa.test`), lalu jalankan `php bin/migrate.php` dan `php bin/seed.php --fresh` di terminal Laragon.

### 16.5 Virtual host Apache (disarankan)

`httpd-vhosts.conf` (XAMPP) atau `sites-available/portal-desa.conf` (Linux):

```apache
<VirtualHost *:80>
    ServerName portal-desa.test
    DocumentRoot "C:/xampp/htdocs/portal-desa/public"

    <Directory "C:/xampp/htdocs/portal-desa/public">
        AllowOverride All
        Require all granted
        Options -Indexes
    </Directory>

    # Pastikan folder sensitif tidak dapat diakses (berlapis dengan .htaccess)
    <DirectoryMatch "^.*/(app|config|storage|database|bin|tests)/">
        Require all denied
    </DirectoryMatch>

    ErrorLog "logs/portal-desa-error.log"
    CustomLog "logs/portal-desa-access.log" common
</VirtualHost>
```

Tambahkan ke `C:\Windows\System32\drivers\etc\hosts` (jalankan Notepad sebagai Administrator): `127.0.0.1 portal-desa.test`, lalu restart Apache. Aktifkan `mod_rewrite` (`LoadModule rewrite_module`) dan `Include conf/extra/httpd-vhosts.conf` bila belum.

`public/.htaccess`:

```apache
Options -Indexes
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [L,QSA]
```

### 16.6 Troubleshooting umum

| Gejala | Penyebab / solusi |
|---|---|
| 404 pada semua URL selain `/` | `mod_rewrite`/`AllowOverride All` belum aktif; atau `APP_URL` tidak memuat subfolder |
| `could not find driver` | Aktifkan `extension=pdo_mysql` di `php.ini` (CLI dan Apache dapat memakai `php.ini` berbeda: cek `php --ini`) |
| `SQLSTATE[HY000] [1045]` / `[1049]` | Kredensial salah / database belum dibuat |
| Upload gagal | `upload_max_filesize` & `post_max_size` ≥ 8M; `storage/uploads` tidak dapat ditulis |
| QR tidak muncul | Pustaka `phpqrcode` belum ada di `app/libs/phpqrcode` (lihat 2.3) |
| Halaman putih | `APP_DEBUG=1` dan cek `storage/logs/` |
| Karakter rusak | Pastikan DB `utf8mb4` dan file disimpan UTF-8 (tanpa BOM untuk PHP) |
| Sesi cepat habis | Periksa `session.save_path` dapat ditulis; sinkronkan jam |

---

## 17. Pembagian Kerja dan Git Workflow

### 17.1 Kepemilikan folder (anti-bentrok)

Setiap anggota **hanya mengubah** area miliknya. Perubahan di area lain melalui PR kepada pemiliknya.

| Area | Pemilik | Aturan |
|---|---|---|
| `app/core/`, `app/helpers/`, `app/middleware/`, `config/*.php` (non-menu), `public/css/style.css`, `public/css/surat.css`, `public/js/app.js`, `app/views/layouts/`, `app/views/partials/`, `app/views/errors/`, `bin/`, `database/schema.sql` (baseline), `public/img/` | **Integrator** (disarankan Anggota 6) | Dibekukan setelah Fase 1/3; perubahan lewat PR + review semua anggota |
| `routes/aN_*.php`, `config/menu/<modul>.php`, `app/controllers/<modul>/`, `app/views/<modul>/`, `public/css/modules/<modul>.css`, `public/js/modules/<modul>.js`, `app/models/<modul>/` | **Anggota N** (sesuai slug) | Milik penuh |
| `app/services/*`, `app/models/*.php` (model dasar) | Pemilik per file (tabel 17.3) | Anggota lain **memakai, tidak mengubah**; butuh method baru → minta lewat issue/PR |
| `database/migrations/` | Pembuat migrasi | File baru saja, **tidak mengedit** migrasi yang sudah di-merge |
| `database/seeders/` | Sesuai domain (17.3) | Idempoten |
| `README.md`, `docs/` | Integrator | Catatan keputusan baru ke `docs/DECISIONS.md` |

### 17.2 Cabang dan alur

```text
main            ← selalu stabil/demo-able; hanya menerima merge dari develop saat milestone (tag)
 └─ develop     ← integrasi harian; PR wajib 1 review; CI lokal: bin/lint.sh + tests/smoke.php
     ├─ core/<nama>                (Integrator; Fase 0–3)
     ├─ a1/<id>-<slug>             contoh: a1/A1.3-registrasi-warga
     ├─ a2/<id>-<slug>   a3/…   a4/…   a5/…   a6/…
     └─ fix/<deskripsi>   chore/<deskripsi>   docs/<deskripsi>
```

1. `git switch develop && git pull --rebase` → `git switch -c a3/A3.8-template-configurator`.
2. Kerjakan satu interface per cabang; commit kecil.
3. Sebelum PR: `git fetch && git rebase origin/develop`, jalankan `php bin/migrate.php`, `bash bin/lint.sh`, `php tests/smoke.php`.
4. Buka PR ke `develop` memakai `.github/pull_request_template.md`; minta 1 reviewer (anggota lain; PR yang menyentuh file milik orang lain wajib direview pemiliknya).
5. Merge **squash**; hapus cabang. Rilis ke `main` dengan tag `v0.N-milestone`.

**Commit (Conventional Commits):** `feat(a3): A3.8 template configurator`, `fix(core): router param binding`, `docs: update tracker`, `chore(db): migration tambah kolom X`. Satu commit = satu perubahan logis.

**Template PR** (`.github/pull_request_template.md`):

```markdown
## Interface / Perubahan
ID: A_._  | Ringkasan:

## Checklist
- [ ] Hanya mengubah folder milik saya (atau sudah disetujui pemilik)
- [ ] `bash bin/lint.sh` dan `php tests/smoke.php` lulus
- [ ] Prepared statement; output di-escape; ada `csrf_field()`
- [ ] Responsif 360/768/1280; navigasi keyboard OK
- [ ] Tracker README diperbarui
- [ ] Screenshot terlampir (desktop + mobile)
```

`.github/CODEOWNERS` memetakan folder 17.1 ke akun anggota.

### 17.3 Kepemilikan file bersama (service dan model dasar)

| Pemilik | File |
|---|---|
| **Integrator / A6** | `core/*`, `helpers/*`, `middleware/*`, `AuditService`, `SettingService`, `BackupService`, `ImportService`, `Model: User Role Permission Wilayah KartuKeluarga Penduduk AuditLog PengaturanSistem BackupLog` |
| **A1** | `AuthService`, `NotificationService`, `Model: OtpCode PasswordReset PercobaanAutentikasi Notifikasi Faq HalamanStatis` |
| **A2** | `UploadService`, `Model: PengajuanSurat BerkasSurat RiwayatStatusSurat PendaftaranBansos BerkasBansos RiwayatStatusBansos`, `SuratWorkflow` (bersama A3: A2 menulis transisi warga, A3 transisi operator; **satu file, dua pemilik → ubah via PR saling-review**) |
| **A3** | `SuratRenderer`, `NomorService`, `Model: JenisSurat PersyaratanSurat TemplateSurat TemplateVariabel DokumenSurat AgendaSuratKeluar Penomoran`, `ExportService` |
| **A4** | `ScoringService`, `BansosWorkflow`, `Model: ProgramBansos PersyaratanBansos KriteriaBansos OpsiKriteriaBansos SurveyBansos PenilaianBansos PenilaianBansosDetail SkBansos SkBansosPenerima SanggahBansos PenyaluranBansos` |
| **A5** | `SignatureService`, `QrService`, `Model: TandaTanganDigital Lpj` |
| `database/seeders/` | 001–002, 003–004: A6 · 005: A3 · 006: A4 · 007: A1 · 008: Integrator (setelah modul selesai) |

> Kunci agar **paralel tanpa saling menunggu**: pada Fase 4 Integrator menyediakan **stub** (kerangka method + kontrak return) untuk semua file di atas. Pemilik mengisi implementasi tanpa mengubah tanda tangan method; perubahan kontrak = PR ke Integrator + pemberitahuan.

### 17.4 Konvensi anti-konflik

- `routes/`: satu file per anggota → tidak pernah konflik.
- `config/menu/<modul>.php`: tiap modul mendaftarkan menu sidebarnya sendiri; layout memuat sesuai role.
- Migrasi: nama berprefiks waktu + `aN` mencegah tabrakan; **jangan menjalankan migrasi pihak lain secara manual**, cukup `bin/migrate.php`.
- Seeder idempoten; jangan commit `.env`, `storage/*` (kecuali `.gitkeep`), `*.sql` dump backup.
- Rebase (bukan merge) pada cabang fitur; selesaikan konflik oleh pembuat PR.
- **Merge freeze** 30 menit sebelum demo/tag rilis; hanya `fix/*`.

### 17.5 Milestone

| Milestone | Isi | Tag |
|---|---|---|
| M0 | Fase 0–3: fondasi, core, skema, layout & design system, seed dasar, login berfungsi | `v0.1` |
| M1 | Semua interface P0 dasar per modul (tampil + alur utama) | `v0.5` |
| M2 | Workflow end-to-end (surat dan bansos) + TTD/QR + laporan | `v0.8` |
| M3 | Keamanan, QA, polishing, data demo, dokumentasi, demo-ready | `v1.0` |

---

## 18. Protokol Build untuk AI Agent

### 18.1 Prinsip

1. **Fondasi dulu** (Fase 0–3), lalu modul. Jangan menulis view sebelum layout, router, dan auth berjalan.
2. **Vertikal per interface**: route → controller → service/model → view → CSS/JS → seed → uji manual → centang tracker.
3. **Jalankan, jangan hanya menulis.** Setelah setiap fase jalankan perintah verifikasi; perbaiki sampai lulus.
4. **Tidak ada placeholder.** Dilarang `// TODO`, "lorem ipsum" di data demo, tombol tanpa fungsi, atau halaman yang hanya judul.
5. Bila lingkungan tidak punya MySQL/PHP untuk diuji, **tulis kode tetap sesuai spesifikasi** dan nyatakan jelas bagian mana yang belum teruji; jangan mengklaim "sudah dites" tanpa menjalankannya.

### 18.2 Fase build (urut, dengan verifikasi)

| Fase | Pekerjaan | Verifikasi (harus lulus) |
|---|---|---|
| **0 Bootstrap** | Struktur folder, `.env.example`, `.gitignore`, `.htaccess`, `public/index.php`, `public/router.php`, autoloader, `bin/*` kerangka | `php -S` menampilkan halaman "OK"; `php -l` semua file |
| **1 Core** | `Env, Config, Database, Request, Response, Session, Csrf, Router, App, Controller, Model, View, Validator, Auth, Logger`, helper, handler error | Route uji `GET /_ping` JSON; query prepared; 404/405/419/500 tampil benar; `bin/routes.php` mencetak tabel |
| **2 Database** | `schema.sql` lengkap (Bagian 7), `bin/migrate.php`, seeder 001–002 | `php bin/migrate.php` bersih di DB kosong dan **dapat diulang**; seluruh FK terbentuk |
| **3 Layout & Design System** | `style.css` lengkap (Bagian 15), `icons.svg`, layout `public/auth/app/print`, partial inti, `app.js` (sidebar, dialog, dropzone, repeater), halaman galeri komponen `/_ui` (hanya `APP_ENV=local`) | Galeri tampil benar di 360/768/1280 px; sidebar & dialog berfungsi tanpa error konsol |
| **4 Stub & Kontrak** | Semua file service/model/controller dengan tanda tangan method + `routes/aN_*.php` + `config/menu/*` + `config/permissions.php` & `workflow.php` | `bin/routes.php` memuat seluruh route Bagian 12; setiap route mengembalikan 200/302 (stub) |
| **5 Autentikasi (A1.2–A1.5, A1.8)** | `AuthService`, throttle, OTP, reset password, RBAC middleware, seeder 003–004 | Login 5 role; OTP & reset; skenario keamanan 13.1 |
| **6 Master data (A6.2–A6.4, A6.7)** + seeder 003 final | Penduduk/KK/Wilayah/impor CSV | Impor 150 baris demo; CRUD; pencarian |
| **7 Modul paralel** (urutan per modul di 18.4) | Semua interface P0 per modul | Per interface: checklist 19.1 |
| **8 Workflow & Integrasi** | Transisi status, notifikasi, penomoran, TTD+QR, agenda otomatis, scoring, SK, penyaluran, LPJ, seeder 005–008 | Skenario E2E 19.3 lulus |
| **9 Hardening & Penutup** | Audit keamanan 19.2, aksesibilitas, cetak, performa, backup, dokumentasi | Semua checklist 19 lulus; Tracker 60/60 |

### 18.3 Aturan otomatis (`bin/lint.sh`)

Skrip wajib gagal (exit ≠ 0) bila menemukan:

```text
php -l pada semua *.php gagal
grep: "mysqli_"                      di app/ routes/ config/
grep: "\$_(GET|POST|REQUEST|FILES)"  di luar app/core/Request.php
grep: "<style" atau " style="        di app/views/ (kecuali partials terdaftar di whitelist)
grep: "onclick=|onchange=|onsubmit=" di app/views/
grep: "bootstrap|tailwind|bulma|cdn\." di app/views/ public/css/ public/js/
grep: "var_dump|print_r|die\(|dd\("  di app/
grep: ">\s*\$[a-zA-Z_>\-\[\]']+\s*\?>" tanpa e()   → daftar peringatan echo tanpa escape (review manual)
grep: pola concat SQL: "(SELECT|INSERT|UPDATE|DELETE).*\"\s*\.\s*\$" di app/models app/services
```

### 18.4 Urutan implementasi per modul (Fase 7, dapat paralel antar modul)

| Modul | Urutan (referensi 13.x didahulukan **setelah** fondasi modul) |
|---|---|
| A1 | A1.2 → A1.3 → A1.5 → A1.4 → A1.1 → A1.6 → A1.7 → A1.8 → A1.9 → A1.10 |
| A2 | A2.1 → **A2.2** → A2.4 → A2.3 → A2.7 → A2.8 → A2.10 → A2.5 → A2.6 → A2.9 |
| A3 | A3.6 → A3.7 → **A3.8** → A3.2 → A3.3 → A3.4 → A3.5 → A3.1 → A3.9 → A3.10 |
| A4 | A4.6 → A4.7 → A4.2 → A4.3 → A4.5 → **A4.4** → A4.8 → A4.9 → A4.10 → A4.1 |
| A5 | A5.7 → A5.2 → **A5.3** → A5.6 → A5.4 → A5.5 → A5.1 → A5.8 → A5.9 → A5.10 |
| A6 | **A6.2** → A6.3 → A6.4 → A6.7 → A6.5 → A6.6 → A6.8 → A6.9 → A6.10 → A6.1 |

### 18.5 Definition of Done per interface

Sebuah interface baru boleh dicentang di Tracker bila **semua** terpenuhi:

- [ ] Route terdaftar + permission + guard kepemilikan (10.3)
- [ ] Controller tipis; SQL hanya di Model; transaksi untuk multi-tabel
- [ ] Validasi server lengkap + pesan Indonesia + `old()` terjaga
- [ ] View berkomentar `@interface`, layout benar, semua output ter-escape, `csrf_field()` pada form
- [ ] State: normal, kosong, error, loading/disabled; flash message
- [ ] Responsif 360/768/1280 tanpa scroll horizontal pada body
- [ ] Aksesibilitas dasar (label, fokus, kontras, keyboard)
- [ ] Data demo mencukupi untuk menampilkan interface secara bermakna
- [ ] Audit log untuk aksi penting; notifikasi bila relevan
- [ ] `bin/lint.sh` lulus; tidak ada error PHP/konsol; ditinjau PR

### 18.6 Format laporan akhir agent

Setelah selesai tiap fase, agent melaporkan: (1) file dibuat/diubah, (2) perintah verifikasi + hasilnya, (3) interface yang dicentang, (4) keputusan tambahan (`docs/DECISIONS.md`), (5) hal yang belum teruji / risiko.

---

## 19. QA dan Acceptance Checklist

### 19.1 Fungsional per interface

Gunakan Definition of Done (18.5). Tambahkan uji **jalur gagal**: input kosong/panjang/aneh (emoji, `<script>`, `' OR 1=1 --`), ID tak ada (404), akses tanpa login (302 ke login), akses role salah (403), double-submit, tombol Back.

### 19.2 Keamanan (`tests/security.php` + uji manual)

| # | Uji | Hasil yang diharapkan |
|---|---|---|
| S1 | Payload SQLi di semua parameter GET/POST (`'`, `" OR "1"="1`, `1; DROP TABLE`) | Tidak ada error SQL tampil; hasil tidak berubah |
| S2 | XSS tersimpan (`<script>alert(1)</script>`, `"><img src=x onerror=alert(1)>`) di nama, alamat, catatan, template | Tampil sebagai teks; tidak tereksekusi; CSP memblokir inline |
| S3 | POST tanpa/ salah token CSRF | 419 |
| S4 | IDOR: warga A membuka `/warga/surat/pengajuan/{id milik B}`, berkas B, dokumen B | 404 |
| S5 | Eskalasi: warga ke `/admin`, operator ke `/kades/...` (GET dan POST) | 403 |
| S6 | Upload `.php` berkedok `.jpg`, file > batas, MIME palsu, file ganda ekstensi | Ditolak; tidak ada eksekusi |
| S7 | Brute force login/OTP/passphrase | Throttle 429; kode OTP tidak bisa ditebak (percobaan dibatasi) |
| S8 | Sesi: fixation, logout, timeout, "logout semua perangkat" | ID berganti; sesi lama tidak valid |
| S9 | Open redirect `?next=//evil.com` | Diabaikan |
| S10 | Akses langsung `/storage/...`, `/.env`, `/app/...`, `/database/schema.sql` | 403/404 |
| S11 | Manipulasi form (field tersembunyi `role`, `skor`, `status`, `user_id`) | Diabaikan (mass-assignment dicegah) |
| S12 | Verifikasi QR dengan token ngawur / dokumen dimodifikasi | "TIDAK VALID"; tidak membocorkan data |
| S13 | Header keamanan di semua respons | Semua header 14 hadir |
| S14 | Enumerasi akun (login/reset/registrasi) | Pesan identik untuk ada/tidak |

### 19.3 Skenario End-to-End (wajib lulus berurutan)

**E2E-1 Surat:** warga1 login → A2.1 pilih Domisili → A2.2 isi → A2.4 unggah → kirim → operator melihat di A3.2 → A3.3 verifikasi berkas valid → A3.5 draft → kirim ke kades → A5.3 TTD dengan passphrase → warga1 melihat A2.8 status `ditandatangani` → A2.10 unduh/cetak surat ber-QR → publik scan QR di A5.7 → "ASLI" → agenda surat keluar muncul di A3.10 → audit log lengkap di A6.8.

**E2E-2 Revisi surat:** operator minta revisi (A3.4) → warga menerima notifikasi → perbaiki → kirim ulang → status kembali `diajukan`.

**E2E-3 Bansos:** pengelola buat program (A4.7, bobot=100) → buka → warga daftar (A2.6) → verifikasi berkas (A4.3) → survey (A4.5) → scoring (A4.4) → ranking (A4.8) → ajukan SK → kades setujui (A5.5) → penyaluran dicatat (A4.10) → warga melihat A2.9 `disalurkan` → ringkasan kades A5.9 menampilkan sebaran.

**E2E-4 Sanggah:** warga `tidak_layak` mengajukan sanggah → pengelola menerima (A4.9) → kembali ke penilaian → hasil baru.

**E2E-5 Admin:** impor CSV 50 penduduk (A6.3) dengan 3 baris salah → hanya 47 masuk, laporan error tepat → buat user operator (A6.5) → ubah permission (A6.6) → perubahan berlaku pada login berikutnya → backup (A6.10) → maintenance ON → warga melihat 503, admin tetap masuk.

### 19.4 Non-fungsional

| Aspek | Kriteria |
|---|---|
| Performa | Halaman daftar ≤ 300 ms server-side pada 10.000 baris penduduk (indeks tepat; tidak ada N+1); `EXPLAIN` pada query daftar utama tidak full-scan pada tabel besar |
| Responsif | Tanpa scroll horizontal pada `body` di 360 px; tabel punya `table-wrap` atau mode kartu |
| Aksesibilitas | Semua input berlabel; kontras AA; fokus terlihat; `aria-live` untuk flash; dialog menangkap fokus; `lang="id"`; urutan heading logis; `alt` pada gambar bermakna |
| Browser | Chrome, Edge, Firefox, Safari (2 versi terakhir) |
| Cetak | Surat, agenda, LPJ, berita acara tercetak A4 rapi (kop, tanpa elemen UI) |
| Kebersihan | Tidak ada warning/notice PHP (`error_reporting=E_ALL`); tidak ada error konsol; tidak ada file/URL mati |
| Dokumentasi | README, `.env.example`, `docs/DECISIONS.md`, komentar header view lengkap |

### 19.5 Aturan Nol Toleransi

Salah satu di bawah = **tugas dianggap gagal**: framework PHP/CSS dilarang hadir; query tidak ber-prepared; output tanpa escape; inline JS; endpoint POST tanpa CSRF; IDOR terbukti; berkas upload dapat dieksekusi; password disimpan tidak ter-hash; interface kurang dari 60 / ada yang hanya "judul".

---

## 20. Lampiran

### 20.1 Glosarium

| Istilah | Arti |
|---|---|
| NIK | Nomor Induk Kependudukan (16 digit) |
| KK | Kartu Keluarga (No. KK 16 digit) |
| SKTM | Surat Keterangan Tidak Mampu |
| SKD | Surat Keterangan Domisili |
| SK | Surat Keputusan (penetapan penerima bansos) |
| LPJ | Laporan Pertanggungjawaban |
| Bansos | Bantuan sosial |
| TTD | Tanda tangan |
| RT/RW/Dusun | Satuan wilayah administratif terkecil |
| SLA | Batas waktu layanan (hari kerja) |
| PRG | Post/Redirect/Get |
| IDOR | Insecure Direct Object Reference |

### 20.2 Template `.gitignore`

```gitignore
.env
/storage/uploads/*
/storage/backups/*
/storage/logs/*
/storage/cache/*
!/storage/**/.gitkeep
.DS_Store
Thumbs.db
.idea/
.vscode/
*.log
*.sql.gz
```

### 20.3 Contoh `config/workflow.php` (struktur wajib)

```php
<?php
declare(strict_types=1);

return [
    'surat' => [
        // dari => [ke => ['perm' => ..., 'catatan_wajib' => bool, 'event' => 'kode.audit']]
        'draft'        => ['diajukan' => ['perm' => 'layanan.surat.ajukan', 'event' => 'surat.submit'],
                           'dibatalkan' => ['perm' => 'layanan.surat.ajukan', 'event' => 'surat.cancel']],
        'diajukan'     => ['verifikasi' => ['perm' => 'surat.verifikasi', 'event' => 'surat.verify'],
                           'dibatalkan' => ['perm' => 'layanan.surat.ajukan', 'event' => 'surat.cancel']],
        'verifikasi'   => ['perlu_revisi' => ['perm' => 'surat.verifikasi', 'catatan_wajib' => true, 'event' => 'surat.revise'],
                           'ditolak'      => ['perm' => 'surat.verifikasi', 'catatan_wajib' => true, 'event' => 'surat.reject'],
                           'draft_surat'  => ['perm' => 'surat.verifikasi', 'event' => 'surat.verify']],
        // ... lengkapi sesuai tabel Bagian 11.1
    ],
    'bansos' => [
        // ... lengkapi sesuai Bagian 11.2
    ],
];
```

### 20.4 Contoh skeleton route dan controller (pola acuan)

```php
// routes/a2_layanan.php
use App\Core\Router;

Router::group(['prefix' => '/warga', 'middleware' => ['auth']], function (Router $r) {
    $r->get ('/surat',                       'Layanan\KatalogSuratController@index')->perm('layanan.surat.ajukan')->name('warga.surat.katalog');
    $r->get ('/surat/{jenisId}/ajukan',      'Layanan\PengajuanSuratController@create')->perm('layanan.surat.ajukan');
    $r->post('/surat/{jenisId}/ajukan',      'Layanan\PengajuanSuratController@store')->perm('layanan.surat.ajukan');
});
```

```php
// app/controllers/layanan/PengajuanSuratController.php (pola: tipis, aman, PRG)
declare(strict_types=1);
namespace App\Controllers\Layanan;

use App\Core\{Controller, Response};
use App\Models\{JenisSurat, PengajuanSurat};
use App\Services\SuratFormBuilder; // bila dibuat oleh A2

final class PengajuanSuratController extends Controller
{
    public function store(int $jenisId): Response
    {
        $jenis = JenisSurat::findAktifOrFail($jenisId);
        $data  = $this->validate(SuratFormBuilder::rules($jenis));   // aturan dari skema_form
        $id    = PengajuanSurat::buatDraft($this->user()['id'], $jenis, $data);
        return $this->redirect("/warga/pengajuan/{$id}/berkas", ['success' => 'Draft tersimpan. Lengkapi berkas persyaratan.']);
    }
}
```

### 20.5 Daftar pemeriksaan sebelum demo

1. `php bin/migrate.php && php bin/seed.php --fresh` dari DB kosong → sukses.
2. Login ke-5 role, buka seluruh 60 interface tanpa error (`php tests/smoke.php`).
3. Jalankan E2E-1 sampai E2E-5 (19.3) di depan reviewer.
4. `APP_DEBUG=0` untuk demo; hapus banner debug OTP (OTP dibaca dari `storage/logs/` atau ditampilkan hanya bila `APP_ENV=local`).
5. Siapkan `docs/screenshots/` (60 gambar atau 6 per modul) bila diminta laporan.

---

## 21. Tracker Progres Implementasi

Agent dan anggota **wajib** mencentang `[x]` saat interface memenuhi Definition of Done (18.5). Tambahkan inisial dan tanggal di kolom catatan bila berguna.

### Fondasi

- [x] Fase 0 Bootstrap
- [ ] Fase 1 Core MVC
- [ ] Fase 2 Database (`schema.sql`, `migrate.php`, seeder 001–002) — schema inti autentikasi/master tersedia; schema domain surat/bansos belum lengkap
- [ ] Fase 3 Layout & Design System (`style.css`, `icons.svg`, layout, `app.js`) — fondasi responsif tersedia; komponen design system belum seluruhnya
- [ ] Fase 4 Stub & kontrak (routes, menu, permissions, workflow)
- [ ] Fase 8 Workflow & integrasi
- [ ] Fase 9 Hardening, QA, dokumentasi

### Anggota 1 — Portal Publik & Autentikasi

- [ ] A1.1 Homepage / Landing Page
- [ ] A1.2 Login Warga (NIK/Email) ⭐ referensi 13.1 — login PDO, session, throttle, dan audit dasar tersedia; intended redirect/dummy hash belum
- [ ] A1.3 Registrasi Warga — alur validasi master, upload KTP/selfie, dan OTP teruji; batas pengiriman per jam serta persetujuan admin perlu validasi lanjutan
- [ ] A1.4 Lupa / Reset Password — token hash dan reset tersedia; pengiriman email tetap log driver dev
- [ ] A1.5 Verifikasi OTP / Email / SMS — OTP hash, batas percobaan, kedaluwarsa, dan aktivasi teruji; kanal SMS dan seluruh batas operasional belum
- [ ] A1.6 Dashboard Warga
- [ ] A1.7 Profil Warga
- [ ] A1.8 Ubah Password & Keamanan
- [ ] A1.9 Pusat Bantuan & FAQ
- [ ] A1.10 Syarat & Ketentuan / Privacy Policy

### Anggota 2 — Warga: Surat & Bansos

- [ ] A2.1 Katalog Layanan Surat
- [ ] A2.2 Form Pengajuan Surat Umum ⭐ referensi 13.2
- [ ] A2.3 Form Pengajuan Surat Nikah / Pindah
- [ ] A2.4 Upload Berkas Persyaratan Surat
- [ ] A2.5 Katalog Program Bansos
- [ ] A2.6 Form Pendaftaran Bansos
- [ ] A2.7 List / Histori Pengajuan Saya
- [ ] A2.8 Detail Tracking Status Surat
- [ ] A2.9 Detail Tracking Status Bansos
- [ ] A2.10 View & Download Surat Digital / Cetak Bukti (QR)

### Anggota 3 — Operator / Petugas Surat

- [ ] A3.1 Dashboard Operator Surat
- [ ] A3.2 Data Pengajuan Surat Masuk
- [ ] A3.3 Detail & Verifikasi Pengajuan Surat
- [ ] A3.4 Form Penolakan / Revision Request
- [ ] A3.5 Editor / Builder Draft Surat
- [ ] A3.6 Master Data Jenis Surat
- [ ] A3.7 Form Tambah/Edit Jenis Surat
- [ ] A3.8 Template Configurator Surat ⭐ referensi 13.3
- [ ] A3.9 Rekapitulasi & Report Pelayanan Surat
- [ ] A3.10 Export & Cetak Buku Agenda Surat Keluar

### Anggota 4 — Verifikator & Pengelola Bansos

- [ ] A4.1 Dashboard Pengelola Bansos
- [ ] A4.2 Data Pendaftar Bansos Masuk
- [ ] A4.3 Detail Verifikasi Berkas Bansos
- [ ] A4.4 Form Penilaian & Scoring Kelayakan ⭐ referensi 13.4
- [ ] A4.5 Form Schedule & Result Survey Lapangan
- [ ] A4.6 Master Data Program Bansos
- [ ] A4.7 Form Tambah/Edit Program Bansos
- [ ] A4.8 Ranking & Matriks Kelayakan Penerima
- [ ] A4.9 Form Pengajuan Sanggah / Komplain Bansos
- [ ] A4.10 Laporan Penyaluran & Export Data Penerima

### Anggota 5 — Kepala Desa / Lurah

- [ ] A5.1 Dashboard Executive Kepala Desa
- [ ] A5.2 Antrean Approval Surat Masuk
- [ ] A5.3 Detail Approval & Digital Signature Surat ⭐ referensi 13.5
- [ ] A5.4 Antrean Approval Penetapan Penerima Bansos
- [ ] A5.5 Detail Review & Approval SK Bansos
- [ ] A5.6 Riwayat Surat Ter-TTD
- [ ] A5.7 Public Verifier QR Code Surat
- [ ] A5.8 Analytics & Grafik Pelayanan Desa
- [ ] A5.9 Executive Summary Bansos (Peta RT/RW)
- [ ] A5.10 Laporan Pertanggungjawaban (LPJ)

### Anggota 6 — Super Admin

- [ ] A6.1 Dashboard Super Admin
- [ ] A6.2 Master Data Kependudukan (CRUD) ⭐ referensi 13.6 — daftar, filter, form, model CRUD dan soft-delete tersedia; aksi controller dan audit perlu review lanjutan
- [ ] A6.3 Tambah/Import Bulk Data Warga
- [ ] A6.4 Detail Data Keluarga / KK View
- [ ] A6.5 User Management & Roles
- [ ] A6.6 Setting Permission / Hak Akses per Role
- [ ] A6.7 Master Data Struktur Wilayah
- [ ] A6.8 System Audit Log / Activity Trail
- [ ] A6.9 Pengaturan Umum Aplikasi
- [ ] A6.10 Database Backup & Maintenance Mode

**Total: 0 / 60 interface** *(centang hanya interface yang memenuhi seluruh Definition of Done; 60 route katalog sudah tersedia, tetapi sebagian masih layar dasar/demo)*

> Catatan implementasi lokal: database `portal_desa` diuji pada MariaDB 10.4.32 XAMPP untuk development; spesifikasi minimum README tetap MariaDB 10.6+. Akun demo memakai `Demo@12345` dan passphrase TTD `Kades@TTD2026`; jangan gunakan kredensial tersebut di produksi. Skema tabel domain surat, bansos, RBAC permission, tanda tangan, penomoran, LPJ, FAQ, dan backup ditambahkan melalui migrasi `database/migrations/20261030_0000_a6_domain_layanan.sql`. Workflow transaksi, implementasi UI per anggota, QR/TTD, backup, dan sebagian aksi CRUD tetap perlu diselesaikan sebelum acceptance 60/60.

---

<sub>Dokumen ini adalah blueprint hidup. Perubahan arsitektur dicatat di `docs/DECISIONS.md` dan, bila mengubah aturan keras, direvisi di README ini melalui PR yang disetujui Integrator.</sub>
