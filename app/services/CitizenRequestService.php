<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;

final class CitizenRequestService
{
    private static function inputText(array $input, string $key): string
    {
        $value = $input[$key] ?? '';
        return is_scalar($value) ? trim((string) $value) : '';
    }

    public static function letterTypes(string $category): array
    {
        return Database::fetchAll(
            'SELECT id, nama, kategori FROM jenis_surat WHERE kategori = :kategori AND aktif = 1 AND deleted_at IS NULL ORDER BY urutan, nama',
            ['kategori' => $category]
        );
    }

    public static function householdMembers(int $userId): array
    {
        return Database::fetchAll(
            'SELECT p.id, p.nama, p.nik FROM users u JOIN penduduk pemohon ON pemohon.id = u.penduduk_id JOIN penduduk p ON p.kk_id = pemohon.kk_id WHERE u.id = :user_id AND p.status_hidup = \'hidup\' AND p.deleted_at IS NULL ORDER BY p.id = pemohon.id DESC, p.nama',
            ['user_id' => $userId]
        );
    }

    public static function openPrograms(): array
    {
        return Database::fetchAll(
            "SELECT id, nama FROM program_bansos WHERE status = 'dibuka' AND deleted_at IS NULL AND buka_at <= NOW() AND tutup_at >= NOW() ORDER BY tutup_at, nama"
        );
    }

    public static function benefitDrafts(int $userId): array
    {
        return Database::fetchAll(
            "SELECT id, nomor_tiket, status FROM pendaftaran_bansos WHERE pemohon_user_id = :user_id AND status IN ('draft','perlu_revisi') ORDER BY updated_at DESC, id DESC",
            ['user_id' => $userId]
        );
    }

    public static function benefitRequirements(int $userId, int $applicationId): array
    {
        return Database::fetchAll(
            'SELECT pb.id, pb.nama, pb.wajib, pb.tipe_berkas, pb.maks_ukuran_kb, COUNT(b.id) AS jumlah_berkas FROM pendaftaran_bansos p JOIN persyaratan_bansos pb ON pb.program_id = p.program_id LEFT JOIN berkas_bansos b ON b.pendaftaran_id = p.id AND b.persyaratan_id = pb.id WHERE p.id = :application_id AND p.pemohon_user_id = :user_id GROUP BY pb.id, pb.nama, pb.wajib, pb.tipe_berkas, pb.maks_ukuran_kb ORDER BY pb.urutan, pb.id',
            ['application_id' => $applicationId, 'user_id' => $userId]
        );
    }

    public static function letterDrafts(int $userId): array
    {
        return Database::fetchAll(
            "SELECT id, nomor_tiket, status FROM pengajuan_surat WHERE pemohon_user_id = :user_id AND status IN ('draft','perlu_revisi') ORDER BY updated_at DESC, id DESC",
            ['user_id' => $userId]
        );
    }

    public static function letterRequirements(int $userId, int $requestId): array
    {
        return Database::fetchAll(
            'SELECT ps.id, ps.nama, ps.wajib, ps.tipe_berkas, ps.maks_ukuran_kb FROM pengajuan_surat p JOIN persyaratan_surat ps ON ps.jenis_surat_id = p.jenis_surat_id WHERE p.id = :request_id AND p.pemohon_user_id = :user_id ORDER BY ps.urutan, ps.id',
            ['request_id' => $requestId, 'user_id' => $userId]
        );
    }

    public static function createLetter(int $userId, string|array $category, array $input): int
    {
        $allowedCategories = is_array($category) ? $category : [$category];
        if ($allowedCategories === [] || array_diff($allowedCategories, ['umum', 'nikah', 'pindah']) !== []) {
            throw new RuntimeException('Kategori surat tidak valid.');
        }
        $typeId = filter_var($input['jenis_surat_id'] ?? null, FILTER_VALIDATE_INT);
        $subjectId = filter_var($input['subjek_penduduk_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$typeId || !$subjectId) {
            throw new RuntimeException('Pilih jenis surat dan warga yang menjadi subjek surat.');
        }
        $reason = self::inputText($input, 'keperluan');
        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw new RuntimeException('Keperluan wajib diisi maksimal 1.000 karakter.');
        }
        $formData = ['keperluan' => $reason];
        foreach (['nama_pasangan', 'alamat_tujuan', 'alasan_pindah', 'catatan'] as $key) {
            $value = self::inputText($input, $key);
            if ($value !== '') {
                $formData[$key] = mb_substr($value, 0, 1000);
            }
        }
        return Database::transaction(static function (PDO $pdo) use ($userId, $typeId, $subjectId, $allowedCategories, $reason, $formData, $input): int {
            $categoryPlaceholders = implode(',', array_fill(0, count($allowedCategories), '?'));
            $type = Database::fetch(
                'SELECT id, kategori, sla_hari FROM jenis_surat WHERE id = ? AND kategori IN (' . $categoryPlaceholders . ') AND aktif = 1 AND deleted_at IS NULL',
                [$typeId, ...$allowedCategories]
            );
            $applicant = Database::fetch(
                'SELECT pemohon.kk_id FROM users u JOIN penduduk pemohon ON pemohon.id = u.penduduk_id WHERE u.id = :user_id AND u.status = \'aktif\' AND u.deleted_at IS NULL',
                ['user_id' => $userId]
            );
            $subject = Database::fetch(
                'SELECT id FROM penduduk WHERE id = :subject_id AND kk_id = :kk_id AND status_hidup = \'hidup\' AND deleted_at IS NULL',
                ['subject_id' => $subjectId, 'kk_id' => $applicant['kk_id'] ?? 0]
            );
            if (!$type || !$applicant || !$subject) {
                throw new RuntimeException('Jenis surat atau subjek tidak tersedia untuk akun Anda.');
            }
            if ($type['kategori'] === 'nikah' && self::inputText($input, 'nama_pasangan') === '') {
                throw new RuntimeException('Nama calon pasangan wajib diisi untuk surat nikah.');
            }
            if ($type['kategori'] === 'pindah' && self::inputText($input, 'alamat_tujuan') === '') {
                throw new RuntimeException('Alamat tujuan wajib diisi untuk surat pindah.');
            }

            $ticket = 'SR-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $slaDays = max(1, (int) $type['sla_hari']);
            $dueAt = (new \DateTimeImmutable())->modify('+' . $slaDays . ' days')->format('Y-m-d H:i:s');
            $statement = $pdo->prepare("INSERT INTO pengajuan_surat (nomor_tiket, pemohon_user_id, subjek_penduduk_id, jenis_surat_id, status, data_form, catatan_pemohon, sla_due_at) VALUES (:ticket, :user_id, :subject_id, :type_id, 'draft', :data_form, :reason, :due_at)");
            $statement->execute([
                'ticket' => $ticket,
                'user_id' => $userId,
                'subject_id' => $subjectId,
                'type_id' => $typeId,
                'data_form' => json_encode($formData, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'reason' => $reason,
                'due_at' => $dueAt,
            ]);
            $requestId = (int) $pdo->lastInsertId();
            $history = $pdo->prepare("INSERT INTO riwayat_status_surat (pengajuan_id, dari_status, ke_status, oleh_user_id, catatan) VALUES (:id, NULL, 'draft', :user_id, 'Draft pengajuan dibuat oleh warga.')");
            $history->execute(['id' => $requestId, 'user_id' => $userId]);
            return $requestId;
        });
    }

    public static function uploadLetterFile(int $userId, int $requestId, int $requirementId, array $file): void
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            throw new RuntimeException('Pilih berkas yang berhasil diunggah.');
        }
        $requirement = Database::fetch(
            'SELECT ps.id, ps.tipe_berkas, ps.maks_ukuran_kb FROM pengajuan_surat p JOIN persyaratan_surat ps ON ps.jenis_surat_id = p.jenis_surat_id WHERE p.id = :request_id AND p.pemohon_user_id = :user_id AND p.status IN (\'draft\', \'perlu_revisi\') AND ps.id = :requirement_id',
            ['request_id' => $requestId, 'user_id' => $userId, 'requirement_id' => $requirementId]
        );
        if (!$requirement) {
            throw new RuntimeException('Persyaratan berkas tidak sesuai dengan pengajuan ini.');
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size < 1 || $size > ((int) $requirement['maks_ukuran_kb'] * 1024)) {
            throw new RuntimeException('Ukuran berkas melebihi batas persyaratan.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        $allowed = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        $extension = is_string($mime) ? ($allowed[$mime] ?? null) : null;
        $allowedExtensions = array_filter(explode(',', str_replace(' ', '', (string) $requirement['tipe_berkas'])));
        if ($extension === null || !in_array($extension, $allowedExtensions, true)) {
            throw new RuntimeException('Jenis berkas tidak sesuai. Gunakan PDF, JPG, atau PNG sesuai persyaratan.');
        }

        $directory = dirname(__DIR__, 2) . '/storage/uploads/surat';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Folder penyimpanan berkas tidak dapat dibuat.');
        }
        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        $target = $directory . '/' . $storedName;
        if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
            throw new RuntimeException('Berkas gagal disimpan.');
        }
        try {
            Database::transaction(static function (PDO $pdo) use ($userId, $requestId, $requirementId, $file, $mime, $size, $target, $storedName): void {
                $editable = Database::fetch(
                    'SELECT id FROM pengajuan_surat WHERE id = :id AND pemohon_user_id = :user_id AND status IN (\'draft\', \'perlu_revisi\') FOR UPDATE',
                    ['id' => $requestId, 'user_id' => $userId]
                );
                if (!$editable) throw new RuntimeException('Pengajuan sudah dikirim dan tidak dapat diubah.');
                $statement = $pdo->prepare("INSERT INTO berkas_surat (pengajuan_id, persyaratan_id, nama_asli, path, mime, ukuran_bytes, sha256, diunggah_oleh) VALUES (:request_id, :requirement_id, :original_name, :path, :mime, :size, :hash, :user_id)");
                $statement->execute([
                    'request_id' => $requestId,
                    'requirement_id' => $requirementId,
                    'original_name' => mb_substr(basename(is_scalar($file['name'] ?? null) ? (string) $file['name'] : 'berkas'), 0, 255),
                    'path' => 'storage/uploads/surat/' . $storedName,
                    'mime' => (string) $mime,
                    'size' => $size,
                    'hash' => hash_file('sha256', $target),
                    'user_id' => $userId,
                ]);
            });
        } catch (\Throwable $exception) {
            @unlink($target);
            throw $exception;
        }
    }

    public static function submitLetter(int $userId, int $requestId): void
    {
        Database::transaction(static function (PDO $pdo) use ($userId, $requestId): void {
            $request = Database::fetch(
                'SELECT id, status FROM pengajuan_surat WHERE id = :id AND pemohon_user_id = :user_id FOR UPDATE',
                ['id' => $requestId, 'user_id' => $userId]
            );
            if (!$request || !in_array($request['status'], ['draft', 'perlu_revisi'], true)) {
                throw new RuntimeException('Pengajuan tidak ditemukan atau tidak dapat dikirim.');
            }
            $missing = Database::fetch(
                'SELECT ps.nama FROM pengajuan_surat p JOIN persyaratan_surat ps ON ps.jenis_surat_id = p.jenis_surat_id AND ps.wajib = 1 LEFT JOIN berkas_surat b ON b.pengajuan_id = p.id AND b.persyaratan_id = ps.id WHERE p.id = :id AND b.id IS NULL LIMIT 1',
                ['id' => $requestId]
            );
            if ($missing) {
                throw new RuntimeException('Berkas wajib belum lengkap: ' . $missing['nama'] . '.');
            }
            $statement = $pdo->prepare("UPDATE pengajuan_surat SET status = 'diajukan', diajukan_at = NOW() WHERE id = :id AND pemohon_user_id = :user_id");
            $statement->execute(['id' => $requestId, 'user_id' => $userId]);
            $history = $pdo->prepare("INSERT INTO riwayat_status_surat (pengajuan_id, dari_status, ke_status, oleh_user_id, catatan) VALUES (:id, :from_status, 'diajukan', :user_id, 'Pengajuan dikirim oleh warga.')");
            $history->execute(['id' => $requestId, 'from_status' => $request['status'], 'user_id' => $userId]);
        });
    }

    public static function createBenefitDraft(int $userId, array $input): int
    {
        $programId = filter_var($input['program_id'] ?? null, FILTER_VALIDATE_INT);
        $dependents = filter_var($input['jumlah_tanggungan'] ?? null, FILTER_VALIDATE_INT);
        $income = filter_var($input['penghasilan'] ?? null, FILTER_VALIDATE_FLOAT);
        $condition = self::inputText($input, 'kondisi_rumah');
        $reason = self::inputText($input, 'alasan');
        if (!$programId || $dependents === false || $dependents < 0 || $income === false || $income < 0 || $condition === '' || $reason === '') {
            throw new RuntimeException('Lengkapi program, jumlah tanggungan, penghasilan, kondisi rumah, dan alasan pengajuan dengan benar.');
        }
        if ($dependents > 30 || mb_strlen($condition) > 1000 || mb_strlen($reason) > 1000) {
            throw new RuntimeException('Nilai tanggungan atau panjang keterangan tidak valid.');
        }
        return Database::transaction(static function (PDO $pdo) use ($userId, $programId, $dependents, $income, $condition, $reason): int {
            $applicant = Database::fetch(
                'SELECT p.kk_id FROM users u JOIN penduduk p ON p.id = u.penduduk_id WHERE u.id = :user_id AND u.status = \'aktif\' AND u.deleted_at IS NULL',
                ['user_id' => $userId]
            );
            $program = Database::fetch(
                "SELECT id FROM program_bansos WHERE id = :id AND status = 'dibuka' AND deleted_at IS NULL AND buka_at <= NOW() AND tutup_at >= NOW()",
                ['id' => $programId]
            );
            if (!$applicant || !$program) {
                throw new RuntimeException('Program tidak sedang dibuka atau akun belum terhubung dengan data keluarga.');
            }
            $ticket = 'BS-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $data = json_encode([
                'jumlah_tanggungan' => $dependents,
                'penghasilan' => $income,
                'kondisi_rumah' => $condition,
                'alasan' => $reason,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $statement = $pdo->prepare("INSERT INTO pendaftaran_bansos (nomor_tiket, program_id, kk_id, pemohon_user_id, status, data_form) VALUES (:ticket, :program_id, :kk_id, :user_id, 'draft', :data_form)");
            try {
                $statement->execute(['ticket' => $ticket, 'program_id' => $programId, 'kk_id' => $applicant['kk_id'], 'user_id' => $userId, 'data_form' => $data]);
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    throw new RuntimeException('Kartu Keluarga Anda sudah memiliki pendaftaran untuk program ini.');
                }
                throw $exception;
            }
            $applicationId = (int) $pdo->lastInsertId();
            $history = $pdo->prepare("INSERT INTO riwayat_status_bansos (pendaftaran_id, dari_status, ke_status, oleh_user_id, catatan) VALUES (:id, NULL, 'draft', :user_id, 'Draft pendaftaran bantuan dibuat oleh warga.')");
            $history->execute(['id' => $applicationId, 'user_id' => $userId]);
            return $applicationId;
        });
    }

    public static function uploadBenefitFile(int $userId, int $applicationId, int $requirementId, array $file): void
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            throw new RuntimeException('Pilih berkas yang berhasil diunggah.');
        }
        $requirement = Database::fetch(
            'SELECT pb.id, pb.tipe_berkas, pb.maks_ukuran_kb FROM pendaftaran_bansos p JOIN persyaratan_bansos pb ON pb.program_id = p.program_id WHERE p.id = :application_id AND p.pemohon_user_id = :user_id AND p.status IN (\'draft\', \'perlu_revisi\') AND pb.id = :requirement_id',
            ['application_id' => $applicationId, 'user_id' => $userId, 'requirement_id' => $requirementId]
        );
        if (!$requirement) {
            throw new RuntimeException('Persyaratan berkas tidak sesuai dengan pendaftaran ini.');
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size < 1 || $size > ((int) $requirement['maks_ukuran_kb'] * 1024)) {
            throw new RuntimeException('Ukuran berkas melebihi batas persyaratan.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        $allowed = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        $extension = is_string($mime) ? ($allowed[$mime] ?? null) : null;
        $allowedExtensions = array_filter(explode(',', str_replace(' ', '', (string) $requirement['tipe_berkas'])));
        if ($extension === null || !in_array($extension, $allowedExtensions, true)) {
            throw new RuntimeException('Jenis berkas tidak sesuai dengan persyaratan program.');
        }
        $directory = dirname(__DIR__, 2) . '/storage/uploads/bansos';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Folder penyimpanan berkas tidak dapat dibuat.');
        }
        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        $target = $directory . '/' . $storedName;
        if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
            throw new RuntimeException('Berkas gagal disimpan.');
        }
        try {
            Database::transaction(static function (PDO $pdo) use ($userId, $applicationId, $requirementId, $file, $mime, $size, $target, $storedName): void {
                $editable = Database::fetch(
                    'SELECT id FROM pendaftaran_bansos WHERE id = :id AND pemohon_user_id = :user_id AND status IN (\'draft\', \'perlu_revisi\') FOR UPDATE',
                    ['id' => $applicationId, 'user_id' => $userId]
                );
                if (!$editable) throw new RuntimeException('Pendaftaran sudah dikirim dan tidak dapat diubah.');
                $statement = $pdo->prepare("INSERT INTO berkas_bansos (pendaftaran_id, persyaratan_id, jenis_berkas, nama_asli, path, mime, ukuran_bytes, sha256, diunggah_oleh) VALUES (:application_id, :requirement_id, 'persyaratan', :original_name, :path, :mime, :size, :hash, :user_id)");
                $statement->execute([
                    'application_id' => $applicationId,
                    'requirement_id' => $requirementId,
                    'original_name' => mb_substr(basename(is_scalar($file['name'] ?? null) ? (string) $file['name'] : 'berkas'), 0, 255),
                    'path' => 'storage/uploads/bansos/' . $storedName,
                    'mime' => (string) $mime,
                    'size' => $size,
                    'hash' => hash_file('sha256', $target),
                    'user_id' => $userId,
                ]);
            });
        } catch (\Throwable $exception) {
            @unlink($target);
            throw $exception;
        }
    }

    public static function submitBenefitApplication(int $userId, int $applicationId): void
    {
        Database::transaction(static function (PDO $pdo) use ($userId, $applicationId): void {
            $application = Database::fetch(
                'SELECT p.id, p.status, b.status AS program_status, (b.buka_at <= NOW() AND b.tutup_at >= NOW()) AS periode_aktif FROM pendaftaran_bansos p JOIN program_bansos b ON b.id = p.program_id WHERE p.id = :id AND p.pemohon_user_id = :user_id FOR UPDATE',
                ['id' => $applicationId, 'user_id' => $userId]
            );
            if (!$application || !in_array($application['status'], ['draft', 'perlu_revisi'], true) || $application['program_status'] !== 'dibuka' || !(bool) $application['periode_aktif']) {
                throw new RuntimeException('Pendaftaran tidak ditemukan atau tidak dapat dikirim.');
            }
            $missing = Database::fetch(
                'SELECT pb.nama FROM pendaftaran_bansos p JOIN persyaratan_bansos pb ON pb.program_id = p.program_id AND pb.wajib = 1 LEFT JOIN berkas_bansos b ON b.pendaftaran_id = p.id AND b.persyaratan_id = pb.id WHERE p.id = :id AND b.id IS NULL LIMIT 1',
                ['id' => $applicationId]
            );
            if ($missing) {
                throw new RuntimeException('Berkas wajib belum lengkap: ' . $missing['nama'] . '.');
            }
            $statement = $pdo->prepare("UPDATE pendaftaran_bansos SET status = 'diajukan', diajukan_at = NOW() WHERE id = :id AND pemohon_user_id = :user_id");
            $statement->execute(['id' => $applicationId, 'user_id' => $userId]);
            $history = $pdo->prepare("INSERT INTO riwayat_status_bansos (pendaftaran_id, dari_status, ke_status, oleh_user_id, catatan) VALUES (:id, :from_status, 'diajukan', :user_id, 'Pendaftaran bantuan dikirim oleh warga.')");
            $history->execute(['id' => $applicationId, 'from_status' => $application['status'], 'user_id' => $userId]);
        });
    }
}