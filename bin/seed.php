<?php
// Anggota 6 — data pendukung seluruh modul dan akun demo setiap role, termasuk A6.1-A6.10.
// Script ini mengisi role, pengaturan, wilayah, KK, penduduk, dan akun pengujian dari data fiktif.
declare(strict_types=1);

require dirname(__DIR__) . '/app/core/Env.php';
require dirname(__DIR__) . '/app/core/Database.php';

use App\Core\Database;
use App\Core\Env;

Env::load(dirname(__DIR__) . '/.env');
try {
    $pdo = Database::connection();
    $roles = [
        ['warga', 'Warga'],
        ['operator_surat', 'Operator Surat'],
        ['pengelola_bansos', 'Pengelola Bansos'],
        ['kepala_desa', 'Kepala Desa'],
        ['super_admin', 'Super Admin'],
    ];
    $insertRole = $pdo->prepare('INSERT INTO roles (kode, nama) VALUES (:kode, :nama) ON DUPLICATE KEY UPDATE nama = VALUES(nama)');
    foreach ($roles as [$code, $name]) {
        $insertRole->execute(['kode' => $code, 'nama' => $name]);
    }
    $settings = [
        ['app.nama_desa', 'Desa Sukamaju', 'string', 'app', 'Nama desa'],
        ['app.maintenance', '0', 'bool', 'app', 'Mode pemeliharaan'],
        ['registrasi.buka', '1', 'bool', 'registrasi', 'Pendaftaran warga dibuka'],
        ['registrasi.perlu_verifikasi_admin', '0', 'bool', 'registrasi', 'Persetujuan admin diperlukan'],
        ['registrasi.otp_kanal', 'email', 'string', 'registrasi', 'Kanal OTP'],
        ['keamanan.password_min', '10', 'int', 'keamanan', 'Panjang minimal password'],
    ];
    $insertSetting = $pdo->prepare('INSERT INTO pengaturan_sistem (kunci, nilai, tipe, grup, label) VALUES (:kunci, :nilai, :tipe, :grup, :label) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
    foreach ($settings as [$key, $value, $type, $group, $label]) {
        $insertSetting->execute(['kunci' => $key, 'nilai' => $value, 'tipe' => $type, 'grup' => $group, 'label' => $label]);
    }
    $pdo->beginTransaction();
    try {
        $region = $pdo->prepare('INSERT INTO wilayah (induk_id, tingkat, kode, nama) VALUES (NULL, :tingkat, :kode, :nama) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)');
        $region->execute(['tingkat' => 'dusun', 'kode' => 'D01', 'nama' => 'Dusun Melati']);
        $dusunId = (int) $pdo->lastInsertId();
        $region = $pdo->prepare('INSERT INTO wilayah (induk_id, tingkat, kode, nama) VALUES (:parent, :tingkat, :kode, :nama) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)');
        $region->execute(['parent' => $dusunId, 'tingkat' => 'rw', 'kode' => '01', 'nama' => 'RW 01']);
        $rwId = (int) $pdo->lastInsertId();
        $region->execute(['parent' => $rwId, 'tingkat' => 'rt', 'kode' => '01', 'nama' => 'RT 01']);
        $rtId = (int) $pdo->lastInsertId();

        $family = $pdo->prepare('INSERT INTO kartu_keluarga (no_kk, wilayah_id, alamat) VALUES (:no_kk, :wilayah_id, :alamat) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)');
        $family->execute(['no_kk' => '3500000000000001', 'wilayah_id' => $rtId, 'alamat' => 'Jalan Kenanga No. 1, Desa Sukamaju']);
        $kkId = (int) $pdo->lastInsertId();
        $person = $pdo->prepare("INSERT INTO penduduk (nik, kk_id, nama, jenis_kelamin, tempat_lahir, tanggal_lahir, agama, status_perkawinan, hubungan_keluarga) VALUES (:nik, :kk_id, :nama, :jk, :tempat, :lahir, 'Islam', 'belum_kawin', 'kepala_keluarga') ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)");
        $person->execute(['nik' => '3500000000000001', 'kk_id' => $kkId, 'nama' => 'Budi Santoso', 'jk' => 'L', 'tempat' => 'Sukamaju', 'lahir' => '1990-05-12']);
        $personId = (int) $pdo->lastInsertId();
        $updateHead = $pdo->prepare('UPDATE kartu_keluarga SET kepala_penduduk_id = :person WHERE id = :kk');
        $updateHead->execute(['person' => $personId, 'kk' => $kkId]);

        $family->execute(['no_kk' => '3500000000000002', 'wilayah_id' => $rtId, 'alamat' => 'Jalan Kenanga No. 2, Desa Sukamaju']);
        $kadesKkId = (int) $pdo->lastInsertId();
        $person->execute(['nik' => '3500000000000002', 'kk_id' => $kadesKkId, 'nama' => 'Sutrisno Wibawa', 'jk' => 'L', 'tempat' => 'Sukamaju', 'lahir' => '1970-04-18']);
        $kadesPersonId = (int) $pdo->lastInsertId();
        $updateHead->execute(['person' => $kadesPersonId, 'kk' => $kadesKkId]);

        $findRole = $pdo->prepare('SELECT id FROM roles WHERE kode = :kode');
        $insertUser = $pdo->prepare('INSERT INTO users (role_id, penduduk_id, nik, email, nama, password_hash, status, email_verified_at, ttd_passphrase_hash) VALUES (:role_id, :person_id, :nik, :email, :nama, :password_hash, :status, NOW(), :ttd_hash) ON DUPLICATE KEY UPDATE nama = VALUES(nama), password_hash = VALUES(password_hash), status = VALUES(status), email_verified_at = VALUES(email_verified_at)');
        $demoUsers = [
            ['super_admin', null, null, 'admin@desa.test', 'Admin Desa', null],
            ['operator_surat', null, null, 'operator@desa.test', 'Operator Surat', null],
            ['pengelola_bansos', null, null, 'pengelola@desa.test', 'Pengelola Bansos', null],
            ['kepala_desa', $kadesPersonId, '3500000000000002', 'kades@desa.test', 'Sutrisno Wibawa', 'Kades@TTD2026'],
            ['warga', $personId, '3500000000000001', 'warga1@desa.test', 'Budi Santoso', null],
        ];
        foreach ($demoUsers as [$roleCode, $linkedPersonId, $linkedNik, $email, $userName, $passphrase]) {
            $findRole->execute(['kode' => $roleCode]);
            $roleId = (int) $findRole->fetchColumn();
            $insertUser->execute([
                'role_id' => $roleId, 'person_id' => $linkedPersonId, 'nik' => $linkedNik, 'email' => $email,
                'nama' => $userName, 'password_hash' => password_hash('Demo@12345', PASSWORD_DEFAULT),
                'status' => 'aktif', 'ttd_hash' => $passphrase ? password_hash($passphrase, PASSWORD_DEFAULT) : null,
            ]);
        }
        $demoLetterTypes = [
            ['SKD', 'Surat Keterangan Domisili', 'umum', ['Kartu Keluarga', 'KTP pemohon', 'Surat pengantar RT/RW']],
            ['SKU', 'Surat Keterangan Usaha', 'umum', ['KTP pemohon', 'Kartu Keluarga', 'Foto atau bukti usaha']],
            ['SKTM', 'Surat Keterangan Tidak Mampu', 'umum', ['KTP pemohon', 'Kartu Keluarga', 'Surat pengantar RT/RW']],
            ['NIKAH', 'Surat Pengantar Nikah', 'nikah', ['KTP calon pengantin', 'Kartu Keluarga', 'Surat pengantar RT/RW']],
            ['PINDAH', 'Surat Keterangan Pindah', 'pindah', ['KTP pemohon', 'Kartu Keluarga', 'Dokumen alamat tujuan']],
        ];
        $insertLetterType = $pdo->prepare("INSERT IGNORE INTO jenis_surat (kode, nama, kategori, deskripsi, aktif, urutan) VALUES (:kode, :nama, :kategori, 'Layanan surat demo lokal.', 1, 10)");
        $findLetterType = $pdo->prepare('SELECT id FROM jenis_surat WHERE kode = :kode');
        $findLetterRequirement = $pdo->prepare('SELECT id FROM persyaratan_surat WHERE jenis_surat_id = :jenis_id AND nama = :nama LIMIT 1');
        $legacyRequirement = $pdo->prepare("SELECT id FROM persyaratan_surat WHERE jenis_surat_id = :jenis_id AND nama = 'Identitas pendukung' ORDER BY id LIMIT 1");
        $updateLetterRequirement = $pdo->prepare('UPDATE persyaratan_surat SET nama = :nama, deskripsi = :deskripsi, urutan = :urutan WHERE id = :id');
        $insertLetterRequirement = $pdo->prepare("INSERT INTO persyaratan_surat (jenis_surat_id, nama, deskripsi, wajib, tipe_berkas, maks_ukuran_kb, urutan) VALUES (:jenis_id, :nama, :deskripsi, 1, 'pdf,jpg,png', 2048, :urutan)");
        foreach ($demoLetterTypes as [$typeCode, $typeName, $category, $requirements]) {
            $insertLetterType->execute(['kode' => $typeCode, 'nama' => $typeName, 'kategori' => $category]);
            $findLetterType->execute(['kode' => $typeCode]);
            $typeId = (int) $findLetterType->fetchColumn();
            $legacyRequirement->execute(['jenis_id' => $typeId]);
            $legacyId = $legacyRequirement->fetchColumn();
            foreach ($requirements as $index => $requirementName) {
                $findLetterRequirement->execute(['jenis_id' => $typeId, 'nama' => $requirementName]);
                if ($findLetterRequirement->fetchColumn()) continue;
                $values = ['jenis_id' => $typeId, 'nama' => $requirementName, 'deskripsi' => 'Unggah ' . strtolower($requirementName) . ' dalam PDF, JPG, atau PNG.', 'urutan' => $index + 1];
                if ($index === 0 && $legacyId) {
                    $updateLetterRequirement->execute(['id' => $legacyId, 'nama' => $values['nama'], 'deskripsi' => $values['deskripsi'], 'urutan' => $values['urutan']]);
                    $legacyId = null;
                } else {
                    $insertLetterRequirement->execute($values);
                }
            }
        }
        $insertProgram = $pdo->prepare("INSERT IGNORE INTO program_bansos (kode, nama, deskripsi, jenis_bantuan, nilai_per_penerima, periode_nama, tahun, kuota, buka_at, tutup_at, status) VALUES ('DEMO-2026', 'Bantuan Sosial Desa 2026', 'Program contoh untuk pengujian pengajuan warga.', 'tunai', 500000, 'Periode Demo', 2026, 100, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY), 'dibuka')");
        $insertProgram->execute();
        $findProgram = $pdo->prepare("SELECT id FROM program_bansos WHERE kode = 'DEMO-2026'");
        $findProgram->execute();
        $programId = (int) $findProgram->fetchColumn();
        $findBenefitRequirement = $pdo->prepare('SELECT id FROM persyaratan_bansos WHERE program_id = :program_id LIMIT 1');
        $findBenefitRequirement->execute(['program_id' => $programId]);
        if (!$findBenefitRequirement->fetchColumn()) {
            $insertBenefitRequirement = $pdo->prepare("INSERT INTO persyaratan_bansos (program_id, nama, deskripsi, wajib, tipe_berkas, maks_ukuran_kb, urutan) VALUES (:program_id, 'Dokumen pendukung keluarga', 'Unggah dokumen pendukung dalam PDF, JPG, atau PNG.', 1, 'pdf,jpg,png', 2048, 1)");
            $insertBenefitRequirement->execute(['program_id' => $programId]);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
    echo "Role, pengaturan, master fiktif, dan akun demo berhasil di-seed. Password demo: Demo@12345. Passphrase TTD kades: Kades@TTD2026.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Seeder gagal: ' . $exception->getMessage() . "\n");
    exit(1);
}