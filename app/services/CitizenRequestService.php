<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use App\Core\Request;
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
            'SELECT id, kode, nama, kategori FROM jenis_surat WHERE kategori = :kategori AND aktif = 1 AND deleted_at IS NULL ORDER BY urutan, nama LIMIT 6',
            ['kategori' => $category]
        );
    }

    public static function letterCatalog(): array
    {
        $types = Database::fetchAll(
            'SELECT id, kode, nama, kategori, skema_form FROM jenis_surat WHERE aktif = 1 AND deleted_at IS NULL ORDER BY urutan, nama LIMIT 6'
        );
        foreach ($types as &$type) {
            $schema = json_decode((string) ($type['skema_form'] ?? ''), true);
            $type['fields'] = is_array($schema['fields'] ?? null) ? $schema['fields'] : self::defaultLetterFields((string) $type['kode']);
        }
        unset($type);
        return $types;
    }

    private static function defaultLetterFields(string $code): array
    {
        return match ($code) {
            'SKU' => [['name' => 'nama_usaha', 'label' => 'Nama usaha', 'type' => 'text', 'required' => true], ['name' => 'alamat_usaha', 'label' => 'Alamat usaha', 'type' => 'textarea', 'required' => true], ['name' => 'bidang_usaha', 'label' => 'Bidang usaha', 'type' => 'text', 'required' => true]],
            'SKTM' => [['name' => 'penghasilan', 'label' => 'Penghasilan keluarga per bulan (rupiah)', 'type' => 'number', 'required' => true], ['name' => 'jumlah_tanggungan', 'label' => 'Jumlah tanggungan', 'type' => 'number', 'required' => true]],
            'NIKAH' => [['name' => 'nama_pasangan', 'label' => 'Nama calon pasangan', 'type' => 'text', 'required' => true], ['name' => 'nik_pasangan', 'label' => 'NIK calon pasangan', 'type' => 'text', 'required' => true], ['name' => 'tempat_lahir_pasangan', 'label' => 'Tempat lahir calon pasangan', 'type' => 'text', 'required' => true], ['name' => 'tanggal_lahir_pasangan', 'label' => 'Tanggal lahir calon pasangan', 'type' => 'date', 'required' => true], ['name' => 'agama_pasangan', 'label' => 'Agama calon pasangan', 'type' => 'text', 'required' => true], ['name' => 'pekerjaan_pasangan', 'label' => 'Pekerjaan calon pasangan', 'type' => 'text', 'required' => true], ['name' => 'alamat_pasangan', 'label' => 'Alamat calon pasangan', 'type' => 'textarea', 'required' => true]],
            'PINDAH' => [['name' => 'alamat_tujuan', 'label' => 'Alamat tujuan pindah', 'type' => 'textarea', 'required' => true], ['name' => 'alasan_pindah', 'label' => 'Alasan pindah', 'type' => 'textarea', 'required' => true], ['name' => 'anggota_pindah', 'label' => 'Anggota keluarga yang ikut pindah', 'type' => 'text', 'required' => true]],
            default => [],
        };
    }

    public static function letterTypeRequirements(int $typeId): array
    {
        return Database::fetchAll(
            'SELECT ps.id, ps.nama, ps.wajib, ps.tipe_berkas, ps.maks_ukuran_kb FROM persyaratan_surat ps JOIN jenis_surat js ON js.id = ps.jenis_surat_id WHERE js.id = :type_id AND js.aktif = 1 AND js.deleted_at IS NULL AND js.id IN (SELECT allowed.id FROM (SELECT id FROM jenis_surat WHERE aktif = 1 AND deleted_at IS NULL ORDER BY urutan, nama LIMIT 6) AS allowed) ORDER BY ps.urutan, ps.id',
            ['type_id' => $typeId]
        );
    }

    public static function citizenLetterRows(int $userId, string $query = '', string $period = 'semua', string $status = ''): array
    {
        $allowedPeriods = ['semua', 'minggu', 'bulan'];
        $period = in_array($period, $allowedPeriods, true) ? $period : 'semua';
        $from = match ($period) {
            'minggu' => (new \DateTimeImmutable('-7 days'))->format('Y-m-d H:i:s'),
            'bulan' => (new \DateTimeImmutable('-1 month'))->format('Y-m-d H:i:s'),
            default => '1970-01-01 00:00:00',
        };
        $search = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $query) . '%';
        $validStatuses = ['draft', 'diajukan', 'verifikasi', 'verifikasi_berkas', 'perlu_revisi', 'ditolak', 'draft_surat', 'menunggu_ttd', 'dikembalikan', 'ditandatangani', 'selesai', 'survey', 'penilaian', 'menunggu_penetapan', 'layak_ditetapkan', 'tidak_layak', 'ditetapkan', 'disalurkan', 'dibatalkan'];
        if (!in_array($status, $validStatuses, true)) $status = '';
        $letters = Database::fetchAll(
            'SELECT p.id, p.nomor_tiket, p.status, p.created_at, p.updated_at, js.kode AS kode_jenis, js.nama AS jenis_surat FROM pengajuan_surat p JOIN jenis_surat js ON js.id = p.jenis_surat_id WHERE p.pemohon_user_id = :user_id AND p.created_at >= :from_date AND (:status = \'\' OR p.status = :status_filter) AND (:empty = \'\' OR p.nomor_tiket LIKE :ticket OR js.nama LIKE :jenis) ORDER BY p.created_at DESC, p.id DESC LIMIT 100',
            ['user_id' => $userId, 'from_date' => $from, 'status' => $status, 'status_filter' => $status, 'empty' => $query, 'ticket' => $search, 'jenis' => $search]
        );
        $benefits = Database::fetchAll(
            'SELECT p.id, p.nomor_tiket, p.status, p.created_at, p.updated_at, pr.nama AS jenis_surat FROM pendaftaran_bansos p JOIN program_bansos pr ON pr.id = p.program_id WHERE p.pemohon_user_id = :user_id AND p.created_at >= :from_date AND (:status = \'\' OR p.status = :status_filter) AND (:empty = \'\' OR p.nomor_tiket LIKE :ticket OR pr.nama LIKE :program) ORDER BY p.created_at DESC, p.id DESC LIMIT 100',
            ['user_id' => $userId, 'from_date' => $from, 'status' => $status, 'status_filter' => $status, 'empty' => $query, 'ticket' => $search, 'program' => $search]
        );
        foreach ($letters as &$row) $row['jenis_layanan'] = 'surat';
        unset($row);
        foreach ($benefits as &$row) $row['jenis_layanan'] = 'bansos';
        unset($row);
        $rows = array_merge($letters, $benefits);
        usort($rows, static fn (array $left, array $right): int => strcmp((string) $right['created_at'], (string) $left['created_at']));
        return array_slice($rows, 0, 100);
    }

    public static function citizenLetterTracking(int $userId, int $requestId): ?array
    {
        $request = Database::fetch(
            'SELECT p.id, p.nomor_tiket, p.status, p.data_form, p.catatan_petugas, p.created_at, p.diajukan_at, js.kode, js.nama AS jenis_surat FROM pengajuan_surat p JOIN jenis_surat js ON js.id = p.jenis_surat_id WHERE p.id = :id AND p.pemohon_user_id = :user_id',
            ['id' => $requestId, 'user_id' => $userId]
        );
        if (!$request) return null;
        $request['riwayat'] = Database::fetchAll(
            'SELECT dari_status, ke_status, catatan, created_at FROM riwayat_status_surat WHERE pengajuan_id = :id ORDER BY created_at, id',
            ['id' => $requestId]
        );
        $request['persyaratan'] = Database::fetchAll(
            'SELECT ps.id, ps.nama, ps.wajib, COUNT(b.id) AS jumlah_berkas, MAX(b.nama_asli) AS berkas_terakhir FROM pengajuan_surat p JOIN persyaratan_surat ps ON ps.jenis_surat_id = p.jenis_surat_id LEFT JOIN berkas_surat b ON b.pengajuan_id = p.id AND b.persyaratan_id = ps.id WHERE p.id = :id AND p.pemohon_user_id = :user_id GROUP BY ps.id, ps.nama, ps.wajib, ps.urutan ORDER BY ps.urutan, ps.id',
            ['id' => $requestId, 'user_id' => $userId]
        );
        return $request;
    }

    public static function citizenBenefitTracking(int $userId, int $applicationId): ?array
    {
        $application = Database::fetch(
            'SELECT p.id, p.nomor_tiket, p.status, p.catatan_petugas, p.created_at, pr.nama AS program FROM pendaftaran_bansos p JOIN program_bansos pr ON pr.id = p.program_id WHERE p.id = :id AND p.pemohon_user_id = :user_id',
            ['id' => $applicationId, 'user_id' => $userId]
        );
        if (!$application) return null;
        $application['riwayat'] = Database::fetchAll(
            'SELECT dari_status, ke_status, catatan, created_at FROM riwayat_status_bansos WHERE pendaftaran_id = :id ORDER BY created_at, id',
            ['id' => $applicationId]
        );
        $application['persyaratan'] = Database::fetchAll(
            'SELECT pb.id, pb.nama, pb.wajib, COUNT(b.id) AS jumlah_berkas, MAX(b.nama_asli) AS berkas_terakhir FROM pendaftaran_bansos p JOIN persyaratan_bansos pb ON pb.program_id = p.program_id LEFT JOIN berkas_bansos b ON b.pendaftaran_id = p.id AND b.persyaratan_id = pb.id AND b.jenis_berkas = \'persyaratan\' WHERE p.id = :id AND p.pemohon_user_id = :user_id GROUP BY pb.id, pb.nama, pb.wajib, pb.urutan ORDER BY pb.urutan, pb.id',
            ['id' => $applicationId, 'user_id' => $userId]
        );
        $benefitSchedule = self::citizenBenefitSchedule($userId, $applicationId);
        $application['survey'] = $benefitSchedule['survey'] ?? null;
        $application['penilaian'] = $benefitSchedule['penilaian'] ?? null;
        $application['dokumen'] = $benefitSchedule['dokumen'] ?? null;
        return $application;
    }

    public static function householdMembers(int $userId): array
    {
        return Database::fetchAll(
            'SELECT p.id, p.nama, p.nik, p.tempat_lahir, p.tanggal_lahir, p.jenis_kelamin, p.agama, p.pekerjaan, kk.alamat FROM users u JOIN penduduk pemohon ON pemohon.id = u.penduduk_id JOIN penduduk p ON p.kk_id = pemohon.kk_id JOIN kartu_keluarga kk ON kk.id = p.kk_id WHERE u.id = :user_id AND p.status_hidup = \'hidup\' AND p.deleted_at IS NULL ORDER BY p.id = pemohon.id DESC, p.nama',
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
            'SELECT ps.id, ps.nama, ps.wajib, ps.tipe_berkas, ps.maks_ukuran_kb, COUNT(b.id) AS jumlah_berkas, MAX(b.nama_asli) AS berkas_terakhir FROM pengajuan_surat p JOIN persyaratan_surat ps ON ps.jenis_surat_id = p.jenis_surat_id LEFT JOIN berkas_surat b ON b.pengajuan_id = p.id AND b.persyaratan_id = ps.id WHERE p.id = :request_id AND p.pemohon_user_id = :user_id GROUP BY ps.id, ps.nama, ps.wajib, ps.tipe_berkas, ps.maks_ukuran_kb, ps.urutan ORDER BY ps.urutan, ps.id',
            ['request_id' => $requestId, 'user_id' => $userId]
        );
    }

    public static function operatorLetterMetrics(): array
    {
        return Database::fetch(
            "SELECT COUNT(*) AS total, SUM(status IN ('diajukan','verifikasi')) AS menunggu, SUM(status = 'perlu_revisi') AS revisi, SUM(status = 'ditolak') AS ditolak, SUM(status IN ('selesai','ditandatangani')) AS selesai, SUM(status = 'draft_surat') AS draft FROM pengajuan_surat"
        ) ?? [];
    }

    public static function operatorLetterTemplates(): array
    {
        return Database::fetchAll(
            'SELECT js.id, js.kode, js.nama AS jenis_surat, ts.id AS template_id, ts.versi, ts.judul, ts.konten_html
             FROM jenis_surat js
             LEFT JOIN template_surat ts ON ts.jenis_surat_id = js.id AND ts.aktif = 1
             WHERE js.aktif = 1 AND js.deleted_at IS NULL
             ORDER BY js.urutan, js.nama'
        );
    }

    public static function saveLetterTemplate(int $operatorId, int $typeId, string $title, string $content): int
    {
        $title = trim($title);
        $content = trim($content);
        if ($operatorId < 1 || $typeId < 1) {
            throw new RuntimeException('Pilih jenis surat yang valid.');
        }
        if ($title === '' || mb_strlen($title) > 180) {
            throw new RuntimeException('Judul template wajib diisi dan maksimal 180 karakter.');
        }
        if ($content === '' || mb_strlen($content) > 100000) {
            throw new RuntimeException('Isi template wajib diisi dan maksimal 100.000 karakter.');
        }
        $content = self::sanitizeLetterTemplate($content);

        return Database::transaction(static function (PDO $pdo) use ($operatorId, $typeId, $title, $content): int {
            $type = Database::fetch(
                'SELECT id FROM jenis_surat WHERE id = :id AND aktif = 1 AND deleted_at IS NULL FOR UPDATE',
                ['id' => $typeId]
            );
            if (!$type) {
                throw new RuntimeException('Jenis surat tidak ditemukan atau sedang nonaktif.');
            }

            $version = Database::fetch(
                'SELECT COALESCE(MAX(versi), 0) + 1 AS next_version FROM template_surat WHERE jenis_surat_id = :id',
                ['id' => $typeId]
            );
            $nextVersion = (int) ($version['next_version'] ?? 1);
            Database::query('UPDATE template_surat SET aktif = 0 WHERE jenis_surat_id = :id AND aktif = 1', ['id' => $typeId]);
            $insert = $pdo->prepare(
                'INSERT INTO template_surat (jenis_surat_id, versi, judul, konten_html, aktif, dibuat_oleh)
                 VALUES (:type_id, :version, :title, :content, 1, :user_id)'
            );
            $insert->execute([
                'type_id' => $typeId,
                'version' => $nextVersion,
                'title' => $title,
                'content' => $content,
                'user_id' => $operatorId,
            ]);

            return $nextVersion;
        });
    }

    private static function sanitizeLetterTemplate(string $html): string
    {
        if (!class_exists(\DOMDocument::class)) {
            throw new RuntimeException('Editor template membutuhkan dukungan DOM pada PHP.');
        }

        $previousErrorMode = libxml_use_internal_errors(true);
        $document = new \DOMDocument('1.0', 'UTF-8');
        try {
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8"><html><body><div id="template-root">' . $html . '</div></body></html>',
                LIBXML_HTML_NODEFDTD | LIBXML_NONET
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }
        $root = $loaded ? $document->getElementById('template-root') : null;
        if (!$root) {
            throw new RuntimeException('Isi template tidak dapat dibaca. Periksa kembali format HTML.');
        }

        $markup = '';
        foreach ($root->childNodes as $child) {
            $markup .= self::sanitizeLetterTemplateNode($child);
        }
        if (trim($markup) === '') {
            throw new RuntimeException('Isi template tidak berisi elemen surat yang dapat digunakan.');
        }

        return trim($markup);
    }

    private static function sanitizeLetterTemplateNode(\DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return htmlspecialchars($node->nodeValue ?? '', ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return '';
        }

        $tag = strtolower($node->nodeName);
        $allowedTags = ['article', 'header', 'div', 'span', 'h1', 'h2', 'h3', 'p', 'small', 'b', 'strong', 'i', 'em', 'br', 'hr', 'ul', 'ol', 'li', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'img'];
        $removedTags = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'svg', 'math'];
        if (in_array($tag, $removedTags, true)) {
            return '';
        }
        if (!in_array($tag, $allowedTags, true)) {
            $children = '';
            foreach ($node->childNodes as $child) {
                $children .= self::sanitizeLetterTemplateNode($child);
            }
            return $children;
        }

        $attributes = '';
        if ($node->hasAttributes()) {
            foreach ($node->attributes as $attribute) {
                $name = strtolower($attribute->nodeName);
                $value = trim($attribute->nodeValue ?? '');
                if ($name === 'class' && preg_match('/^[a-zA-Z0-9 _-]{1,120}$/D', $value) === 1) {
                    $attributes .= ' class="' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
                } elseif ($tag === 'img' && $name === 'src' && $value === '{{logo_desa}}') {
                    $attributes .= ' src="{{logo_desa}}"';
                } elseif ($tag === 'img' && $name === 'alt') {
                    $attributes .= ' alt="' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
                } elseif (in_array($tag, ['th', 'td'], true) && in_array($name, ['colspan', 'rowspan'], true) && preg_match('/^[1-9][0-9]{0,2}$/D', $value) === 1) {
                    $attributes .= ' ' . $name . '="' . $value . '"';
                }
            }
        }

        if (in_array($tag, ['br', 'hr', 'img'], true)) {
            return '<' . $tag . $attributes . '>';
        }

        $children = '';
        foreach ($node->childNodes as $child) {
            $children .= self::sanitizeLetterTemplateNode($child);
        }
        return '<' . $tag . $attributes . '>' . $children . '</' . $tag . '>';
    }

    public static function operatorLetterRows(string $query = ''): array
    {
        $search = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $query) . '%';
        return Database::fetchAll(
            "SELECT p.id, p.nomor_tiket AS kode_surat, u.nama AS nama_pemohon, js.nama AS jenis_surat, p.status, DATE_FORMAT(COALESCE(p.diajukan_at, p.created_at), '%Y-%m-%d %H:%i') AS diajukan_at FROM pengajuan_surat p JOIN users u ON u.id = p.pemohon_user_id JOIN jenis_surat js ON js.id = p.jenis_surat_id WHERE p.status NOT IN ('draft','dibatalkan') AND (:empty = '' OR p.nomor_tiket LIKE :ticket OR u.nama LIKE :nama OR js.nama LIKE :jenis) ORDER BY FIELD(p.status, 'diajukan','verifikasi','perlu_revisi','draft_surat','menunggu_ttd','dikembalikan','ditandatangani','selesai','ditolak'), p.diajukan_at ASC, p.id DESC LIMIT 100",
            ['empty' => $query, 'ticket' => $search, 'nama' => $search, 'jenis' => $search]
        );
    }

    public static function operatorLetterDetail(int $requestId): ?array
    {
        $request = Database::fetch(
            'SELECT p.id, p.nomor_tiket, p.status, p.data_form, p.catatan_pemohon, p.catatan_petugas, p.diajukan_at, p.created_at, js.kode AS kode_jenis, js.nama AS jenis_surat, u.nama AS nama_pemohon, u.nik AS nik_akun, pend.nama AS nama_subjek, pend.nik, kk.alamat FROM pengajuan_surat p JOIN jenis_surat js ON js.id = p.jenis_surat_id JOIN users u ON u.id = p.pemohon_user_id LEFT JOIN penduduk pend ON pend.id = p.subjek_penduduk_id LEFT JOIN kartu_keluarga kk ON kk.id = pend.kk_id WHERE p.id = :id',
            ['id' => $requestId]
        );
        if (!$request) return null;
        $request['berkas'] = Database::fetchAll(
            'SELECT b.id, b.nama_asli, b.mime, b.ukuran_bytes, b.status_verifikasi, b.catatan, ps.nama AS persyaratan, ps.wajib FROM berkas_surat b LEFT JOIN persyaratan_surat ps ON ps.id = b.persyaratan_id WHERE b.pengajuan_id = :id ORDER BY b.created_at, b.id',
            ['id' => $requestId]
        );
        $request['persyaratan'] = Database::fetchAll(
            'SELECT ps.nama, ps.wajib, (SELECT COUNT(*) FROM berkas_surat b WHERE b.pengajuan_id = :id AND b.persyaratan_id = ps.id) AS jumlah_berkas FROM persyaratan_surat ps WHERE ps.jenis_surat_id = (SELECT jenis_surat_id FROM pengajuan_surat WHERE id = :request_id) ORDER BY ps.urutan, ps.id',
            ['id' => $requestId, 'request_id' => $requestId]
        );
        return $request;
    }

    public static function operatorLetterFile(int $fileId): ?array
    {
        return Database::fetch(
            'SELECT b.path, b.nama_asli, b.mime FROM berkas_surat b JOIN pengajuan_surat p ON p.id = b.pengajuan_id WHERE b.id = :id',
            ['id' => $fileId]
        );
    }

    public static function reviewLetter(int $operatorId, int $requestId, string $decision, string $reasonCategory, string $notes): void
    {
        $transitions = ['setujui' => 'draft_surat', 'revisi' => 'perlu_revisi', 'tolak' => 'ditolak'];
        if (!isset($transitions[$decision])) throw new RuntimeException('Pilih keputusan verifikasi yang valid.');
        $categories = ['nama_tidak_sesuai', 'ktp_buram', 'dokumen_rusak', 'berkas_tidak_lengkap', 'lainnya'];
        if ($decision !== 'setujui' && !in_array($reasonCategory, $categories, true)) {
            throw new RuntimeException('Pilih kategori alasan revisi atau penolakan.');
        }
        $notes = mb_substr(trim($notes), 0, 2000);
        if ($decision !== 'setujui' && $notes === '') throw new RuntimeException('Keterangan perbaikan wajib diisi.');

        Database::transaction(static function (PDO $pdo) use ($operatorId, $requestId, $decision, $reasonCategory, $notes, $transitions): void {
            $request = Database::fetch(
                'SELECT p.id, p.nomor_tiket, p.status, p.data_form, p.catatan_pemohon, p.jenis_surat_id, u.nama AS nama_pemohon, COALESCE(pend.nik, u.nik, "") AS nik, COALESCE(pend.nama, u.nama) AS nama_subjek, pend.tempat_lahir, pend.tanggal_lahir, pend.jenis_kelamin, pend.agama, pend.pekerjaan, js.kode, js.nama AS jenis_surat, (SELECT kepala.nama FROM users kepala JOIN roles peran ON peran.id = kepala.role_id WHERE peran.kode = \'kepala_desa\' AND kepala.status = \'aktif\' AND kepala.deleted_at IS NULL ORDER BY kepala.id LIMIT 1) AS nama_kepala_desa FROM pengajuan_surat p JOIN users u ON u.id = p.pemohon_user_id JOIN jenis_surat js ON js.id = p.jenis_surat_id LEFT JOIN penduduk pend ON pend.id = p.subjek_penduduk_id WHERE p.id = :id FOR UPDATE',
                ['id' => $requestId]
            );
            if (!$request || !in_array($request['status'], ['diajukan', 'verifikasi'], true)) {
                throw new RuntimeException('Pengajuan tidak ditemukan atau sudah diproses.');
            }
            if ($decision === 'setujui') {
                $missing = Database::fetch(
                    'SELECT ps.nama FROM persyaratan_surat ps LEFT JOIN berkas_surat b ON b.pengajuan_id = :id AND b.persyaratan_id = ps.id WHERE ps.jenis_surat_id = :type_id AND ps.wajib = 1 AND b.id IS NULL LIMIT 1',
                    ['id' => $requestId, 'type_id' => $request['jenis_surat_id']]
                );
                if ($missing) throw new RuntimeException('Berkas wajib belum lengkap: ' . $missing['nama'] . '.');

                $template = Database::fetch('SELECT id, konten_html FROM template_surat WHERE jenis_surat_id = :id AND aktif = 1 ORDER BY versi DESC LIMIT 1', ['id' => $request['jenis_surat_id']]);
                if (!$template) {
                    $templateHtml = '<article><h1>{{jenis_surat}}</h1><p>Nomor: {{kode_surat}}</p><p>Yang bertanda tangan menerangkan bahwa:</p><p>Nama: {{nama}}</p><p>NIK: {{nik}}</p><p>Alamat: {{alamat}}</p><p>Keperluan: {{keperluan}}</p><p>Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p><div class="signature"><p>Kepala Desa Sukamaju</p><p class="signature-space"></p><b>________________________</b></div></article>';
                    $version = Database::fetch('SELECT COALESCE(MAX(versi), 0) + 1 AS next_version FROM template_surat WHERE jenis_surat_id = :id', ['id' => $request['jenis_surat_id']]);
                    $insertTemplate = $pdo->prepare('INSERT INTO template_surat (jenis_surat_id, versi, judul, konten_html, aktif, dibuat_oleh) VALUES (:type_id, :version, :title, :content, 1, :user_id)');
                    $insertTemplate->execute(['type_id' => $request['jenis_surat_id'], 'version' => (int) $version['next_version'], 'title' => 'Template Sistem - ' . $request['jenis_surat'], 'content' => $templateHtml, 'user_id' => $operatorId]);
                    $templateId = (int) $pdo->lastInsertId();
                } else {
                    $templateId = (int) $template['id'];
                }
                $form = json_decode((string) $request['data_form'], true);
                $form = is_array($form) ? $form : [];
                $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $values = [
                    '{{jenis_surat}}' => $escape($request['jenis_surat']),
                    '{{kode_surat}}' => $escape($request['kode']),
                    '{{nama}}' => $escape($request['nama_subjek']),
                    '{{nik}}' => $escape($request['nik']),
                    '{{tempat_lahir}}' => $escape($request['tempat_lahir'] ?? ''),
                    '{{tanggal_lahir}}' => $escape($request['tanggal_lahir'] ?? ''),
                    '{{jenis_kelamin}}' => $escape($request['jenis_kelamin'] ?? ''),
                    '{{agama}}' => $escape($request['agama'] ?? ''),
                    '{{pekerjaan}}' => $escape($form['pekerjaan'] ?? $request['pekerjaan'] ?? ''),
                    '{{alamat}}' => $escape($request['alamat'] ?? ''),
                    '{{nama_kepala_desa}}' => $escape($request['nama_kepala_desa'] ?? 'Kepala Desa Sukamaju'),
                    '{{keperluan}}' => $escape($form['keperluan'] ?? $request['catatan_pemohon'] ?? ''),
                ];
                $content = strtr((string) ($template['konten_html'] ?? $templateHtml), $values);
                $content = preg_replace_callback(
                    '/\{\{field:([a-z0-9_]+)\}\}/',
                    static fn (array $match): string => $escape($form[$match[1]] ?? ''),
                    $content
                ) ?? $content;
                $latest = Database::fetch('SELECT COALESCE(MAX(versi), 0) + 1 AS next_version FROM dokumen_surat WHERE pengajuan_id = :id', ['id' => $requestId]);
                $insertDocument = $pdo->prepare("INSERT INTO dokumen_surat (pengajuan_id, versi, template_id, konten_html, hash_sha256, status, dibuat_oleh) VALUES (:request_id, :version, :template_id, :content, :hash, 'draft', :user_id)");
                $insertDocument->execute(['request_id' => $requestId, 'version' => (int) $latest['next_version'], 'template_id' => $templateId, 'content' => $content, 'hash' => hash('sha256', $content), 'user_id' => $operatorId]);
            }
            $newStatus = $transitions[$decision];
            $categoryText = $decision === 'setujui' ? 'Disetujui' : str_replace('_', ' ', $reasonCategory);
            $comment = $decision === 'setujui' ? 'Disetujui; draft surat otomatis dibuat.' : ucfirst($categoryText) . ': ' . $notes;
            $update = $pdo->prepare('UPDATE pengajuan_surat SET status = :status, catatan_petugas = :notes, ditangani_oleh = :operator_id WHERE id = :id');
            $update->execute(['status' => $newStatus, 'notes' => $comment, 'operator_id' => $operatorId, 'id' => $requestId]);
            $history = $pdo->prepare('INSERT INTO riwayat_status_surat (pengajuan_id, dari_status, ke_status, oleh_user_id, catatan) VALUES (:id, :old_status, :new_status, :user_id, :note)');
            $history->execute(['id' => $requestId, 'old_status' => $request['status'], 'new_status' => $newStatus, 'user_id' => $operatorId, 'note' => $comment]);
        });
    }

    public static function operatorLetterDraft(int $requestId): ?array
    {
        return Database::fetch(
            'SELECT d.id, d.versi, d.konten_html, p.nomor_tiket, p.status, js.nama AS jenis_surat, u.nama AS nama_pemohon FROM dokumen_surat d JOIN pengajuan_surat p ON p.id = d.pengajuan_id JOIN jenis_surat js ON js.id = p.jenis_surat_id JOIN users u ON u.id = p.pemohon_user_id WHERE p.id = :id ORDER BY d.versi DESC LIMIT 1',
            ['id' => $requestId]
        );
    }

    public static function forwardLetterDraft(int $operatorId, int $requestId): void
    {
        Database::transaction(static function (PDO $pdo) use ($operatorId, $requestId): void {
            $request = Database::fetch('SELECT id, status FROM pengajuan_surat WHERE id = :id FOR UPDATE', ['id' => $requestId]);
            $document = Database::fetch('SELECT id, status FROM dokumen_surat WHERE pengajuan_id = :id ORDER BY versi DESC LIMIT 1 FOR UPDATE', ['id' => $requestId]);
            if (!$request || $request['status'] !== 'draft_surat' || !$document || $document['status'] !== 'draft') {
                throw new RuntimeException('Draft tidak tersedia untuk diteruskan ke Kepala Desa.');
            }
            Database::query("UPDATE dokumen_surat SET status = 'menunggu_ttd' WHERE id = :id", ['id' => $document['id']]);
            Database::query("UPDATE pengajuan_surat SET status = 'menunggu_ttd' WHERE id = :id", ['id' => $requestId]);
            $history = $pdo->prepare("INSERT INTO riwayat_status_surat (pengajuan_id, dari_status, ke_status, oleh_user_id, catatan) VALUES (:id, 'draft_surat', 'menunggu_ttd', :user_id, 'Draft diperiksa operator dan diteruskan ke Kepala Desa.')");
            $history->execute(['id' => $requestId, 'user_id' => $operatorId]);
        });
    }

    public static function headLetterRows(string $query = ''): array
    {
        $search = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $query) . '%';
        return Database::fetchAll(
            "SELECT p.id, p.nomor_tiket, u.nama AS nama_pemohon, js.nama AS jenis_surat, d.id AS dokumen_id, d.versi, d.created_at FROM pengajuan_surat p JOIN users u ON u.id = p.pemohon_user_id JOIN jenis_surat js ON js.id = p.jenis_surat_id JOIN dokumen_surat d ON d.pengajuan_id = p.id AND d.status = 'menunggu_ttd' WHERE p.status = 'menunggu_ttd' AND (:empty = '' OR p.nomor_tiket LIKE :ticket OR u.nama LIKE :nama OR js.nama LIKE :jenis) ORDER BY d.created_at, d.id LIMIT 100",
            ['empty' => $query, 'ticket' => $search, 'nama' => $search, 'jenis' => $search]
        );
    }

    public static function headLetterDetail(int $requestId): ?array
    {
        return Database::fetch(
            "SELECT p.id, p.nomor_tiket, p.status, u.nama AS nama_pemohon, js.kode, js.nama AS jenis_surat, d.id AS dokumen_id, d.versi, d.konten_html, d.hash_sha256, d.status AS dokumen_status FROM pengajuan_surat p JOIN users u ON u.id = p.pemohon_user_id JOIN jenis_surat js ON js.id = p.jenis_surat_id JOIN dokumen_surat d ON d.pengajuan_id = p.id AND d.status = 'menunggu_ttd' WHERE p.id = :id AND p.status = 'menunggu_ttd' ORDER BY d.versi DESC LIMIT 1",
            ['id' => $requestId]
        );
    }

    public static function signLetter(int $headId, int $requestId, string $passphrase, string $ip, string $userAgent): string
    {
        $user = Database::fetch('SELECT nama, ttd_passphrase_hash FROM users WHERE id = :id AND status = \'aktif\' AND deleted_at IS NULL', ['id' => $headId]);
        if (!$user || !is_string($user['ttd_passphrase_hash']) || !password_verify($passphrase, $user['ttd_passphrase_hash'])) {
            throw new RuntimeException('Passphrase tanda tangan tidak sesuai.');
        }
        $secret = base64_decode((string) Env::get('APP_KEY', ''), true);
        if (!is_string($secret) || strlen($secret) !== 32) {
            throw new RuntimeException('Kunci aplikasi belum siap untuk tanda tangan digital. Jalankan bin/generate-key.php.');
        }

        return Database::transaction(static function (PDO $pdo) use ($headId, $requestId, $ip, $userAgent, $secret, $user): string {
            $document = Database::fetch(
            "SELECT d.id, d.hash_sha256, d.konten_html, p.nomor_tiket, js.kode, js.kode_klasifikasi FROM pengajuan_surat p JOIN jenis_surat js ON js.id = p.jenis_surat_id JOIN dokumen_surat d ON d.pengajuan_id = p.id WHERE p.id = :id AND p.status = 'menunggu_ttd' AND d.status = 'menunggu_ttd' ORDER BY d.versi DESC LIMIT 1 FOR UPDATE",
                ['id' => $requestId]
            );
            if (!$document) throw new RuntimeException('Draft tidak ditemukan atau sudah ditandatangani.');
            $draftHash = hash('sha256', (string) $document['konten_html']);
            if (!hash_equals((string) $document['hash_sha256'], $draftHash)) {
                throw new RuntimeException('Isi draft berubah setelah diperiksa; minta operator membuat ulang draft.');
            }

            $year = (int) date('Y');
            $counterKey = 'surat_' . $year;
            $counter = $pdo->prepare('INSERT INTO penomoran (kunci, nilai) VALUES (:key, LAST_INSERT_ID(1)) ON DUPLICATE KEY UPDATE nilai = LAST_INSERT_ID(nilai + 1)');
            $counter->execute(['key' => $counterKey]);
            $sequence = (int) $pdo->lastInsertId();
            $romanMonths = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
            $number = sprintf('%03d/%s/%s/%s/%d', $sequence, $document['kode_klasifikasi'], $document['kode'], $romanMonths[(int) date('n')], $year);
            $token = bin2hex(random_bytes(16));
            $draftContent = (string) $document['konten_html'];
            $draftContent = preg_replace('/<p class="letter-number">\s*Nomor:\s*[^<]*<\/p>/u', '<p class="letter-number">Nomor: ' . htmlspecialchars($number, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>', $draftContent) ?? $draftContent;
            $draftContent = preg_replace('/<p>Nomor:\s*(?:SKD|SKU|SKTM|NIKAH|PINDAH)<\/p>/u', '<p>Nomor: ' . htmlspecialchars($number, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>', $draftContent) ?? $draftContent;
            $draftContent = str_replace(htmlspecialchars((string) $document['nomor_tiket'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), htmlspecialchars($number, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), $draftContent);
            $finalContent = $draftContent . '<div class="digital-signature"><p>Ditandatangani secara digital oleh ' . htmlspecialchars((string) $user['nama'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '.</p><p>Kode verifikasi: ' . $token . '</p></div>';
            $actualHash = hash('sha256', $finalContent);
            $updateDocument = $pdo->prepare("UPDATE dokumen_surat SET nomor_surat = :number, konten_html = :content, hash_sha256 = :hash, status = 'final' WHERE id = :id AND status = 'menunggu_ttd'");
            $updateDocument->execute(['number' => $number, 'content' => $finalContent, 'hash' => $actualHash, 'id' => $document['id']]);
            if ($updateDocument->rowCount() !== 1) throw new RuntimeException('Draft sudah diproses oleh pengguna lain.');

            $signature = hash_hmac('sha256', $actualHash, $secret);
            $insert = $pdo->prepare("INSERT INTO tanda_tangan_digital (dokumen_surat_id, penandatangan_user_id, hash_dokumen, signature, verify_token, status, ditandatangani_at, ip, user_agent) VALUES (:document_id, :user_id, :hash, :signature, :token, 'valid', NOW(), :ip, :user_agent)");
            $insert->execute(['document_id' => $document['id'], 'user_id' => $headId, 'hash' => $actualHash, 'signature' => $signature, 'token' => $token, 'ip' => $ip, 'user_agent' => mb_substr($userAgent, 0, 255)]);
            return $token;
        });
    }

    public static function verifyLetter(string $token): ?array
    {
        if (preg_match('/^[a-f0-9]{32}$/D', $token) !== 1) return null;
        $record = Database::fetch(
            "SELECT t.status AS signature_status, t.hash_dokumen, t.signature, t.ditandatangani_at, d.id AS document_id, d.nomor_surat, d.hash_sha256, d.konten_html, p.nomor_tiket, u.nama AS nama_pemohon, js.nama AS jenis_surat FROM tanda_tangan_digital t JOIN dokumen_surat d ON d.id = t.dokumen_surat_id JOIN pengajuan_surat p ON p.id = d.pengajuan_id JOIN users u ON u.id = p.pemohon_user_id JOIN jenis_surat js ON js.id = p.jenis_surat_id WHERE t.verify_token = :token LIMIT 1",
            ['token' => $token]
        );
        if (!$record) return null;
        $secret = base64_decode((string) Env::get('APP_KEY', ''), true);
        $contentHash = hash('sha256', (string) $record['konten_html']);
        $expected = is_string($secret) ? hash_hmac('sha256', (string) $record['hash_dokumen'], $secret) : '';
        $record['valid'] = $record['signature_status'] === 'valid'
            && is_string($secret) && strlen($secret) === 32
            && hash_equals((string) $record['hash_sha256'], $contentHash)
            && hash_equals((string) $record['hash_dokumen'], $contentHash)
            && hash_equals((string) $record['signature'], $expected);
        return $record;
    }

    public static function citizenIssuedLetters(int $userId): array
    {
        return Database::fetchAll(
            "SELECT p.id, p.nomor_tiket, js.nama AS jenis_surat, d.nomor_surat, t.verify_token, t.ditandatangani_at FROM pengajuan_surat p JOIN jenis_surat js ON js.id = p.jenis_surat_id JOIN dokumen_surat d ON d.pengajuan_id = p.id AND d.status = 'final' JOIN tanda_tangan_digital t ON t.dokumen_surat_id = d.id AND t.status = 'valid' JOIN users head_user ON head_user.id = t.penandatangan_user_id JOIN roles head_role ON head_role.id = head_user.role_id WHERE p.pemohon_user_id = :user_id AND head_role.kode = 'kepala_desa' ORDER BY t.ditandatangani_at DESC, d.id DESC",
            ['user_id' => $userId]
        );
    }

    public static function citizenIssuedLetter(int $userId, int $requestId): ?array
    {
        $record = Database::fetch(
            "SELECT p.id, p.nomor_tiket, d.nomor_surat, d.konten_html, t.verify_token, t.ditandatangani_at FROM pengajuan_surat p JOIN dokumen_surat d ON d.pengajuan_id = p.id AND d.status = 'final' JOIN tanda_tangan_digital t ON t.dokumen_surat_id = d.id AND t.status = 'valid' WHERE p.id = :id AND p.pemohon_user_id = :user_id ORDER BY d.versi DESC LIMIT 1",
            ['id' => $requestId, 'user_id' => $userId]
        );
        if (!$record) return null;
        $verified = self::verifyLetter((string) $record['verify_token']);
        return $verified && !empty($verified['valid']) ? array_merge($record, ['valid' => true]) : null;
    }

    public static function citizenIssuedBenefits(int $userId): array
    {
        return Database::fetchAll(
            "SELECT p.id, p.nomor_tiket, pr.nama AS jenis_surat, sk.nomor_sk, sk.konten_html, t.verify_token, t.ditandatangani_at FROM pendaftaran_bansos p JOIN program_bansos pr ON pr.id = p.program_id JOIN sk_bansos_penerima sp ON sp.pendaftaran_id = p.id JOIN sk_bansos sk ON sk.id = sp.sk_id JOIN tanda_tangan_digital t ON t.sk_bansos_id = sk.id AND t.status = 'valid' JOIN users head_user ON head_user.id = t.penandatangan_user_id JOIN roles head_role ON head_role.id = head_user.role_id WHERE p.pemohon_user_id = :user_id AND sk.status = 'disetujui' AND head_role.kode = 'kepala_desa' ORDER BY t.ditandatangani_at DESC, sk.id DESC",
            ['user_id' => $userId]
        );
    }

    public static function citizenIssuedBenefit(int $userId, int $applicationId): ?array
    {
        $record = Database::fetch(
            "SELECT p.id, p.nomor_tiket, pr.nama AS jenis_surat, sk.nomor_sk, sk.konten_html, t.verify_token, t.ditandatangani_at FROM pendaftaran_bansos p JOIN program_bansos pr ON pr.id = p.program_id JOIN sk_bansos_penerima sp ON sp.pendaftaran_id = p.id JOIN sk_bansos sk ON sk.id = sp.sk_id JOIN tanda_tangan_digital t ON t.sk_bansos_id = sk.id AND t.status = 'valid' JOIN users head_user ON head_user.id = t.penandatangan_user_id JOIN roles head_role ON head_role.id = head_user.role_id WHERE p.id = :id AND p.pemohon_user_id = :user_id AND sk.status = 'disetujui' AND head_role.kode = 'kepala_desa' LIMIT 1",
            ['id' => $applicationId, 'user_id' => $userId]
        );
        if (!$record) return null;
        $verified = self::verifyBenefitSk((string) $record['verify_token']);
        return $verified && !empty($verified['valid']) ? array_merge($record, ['nomor_surat' => $record['nomor_sk'], 'valid' => true]) : null;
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
        $occupation = self::inputText($input, 'pekerjaan');
        if ($occupation === '' || mb_strlen($occupation) > 150) {
            throw new RuntimeException('Pekerjaan wajib diisi maksimal 150 karakter.');
        }
        return Database::transaction(static function (PDO $pdo) use ($userId, $typeId, $subjectId, $allowedCategories, $reason, $input): int {
            $categoryPlaceholders = implode(',', array_fill(0, count($allowedCategories), '?'));
            $type = Database::fetch(
                'SELECT id, kode, kategori, sla_hari, skema_form FROM jenis_surat WHERE id = ? AND kategori IN (' . $categoryPlaceholders . ') AND aktif = 1 AND deleted_at IS NULL AND id IN (SELECT allowed.id FROM (SELECT id FROM jenis_surat WHERE aktif = 1 AND deleted_at IS NULL ORDER BY urutan, nama LIMIT 6) AS allowed)',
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
            $schema = json_decode((string) ($type['skema_form'] ?? ''), true);
            $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : self::defaultLetterFields((string) $type['kode']);
            $formData = ['keperluan' => $reason, 'pekerjaan' => mb_substr(self::inputText($input, 'pekerjaan'), 0, 150)];
            foreach ($fields as $field) {
                $key = is_array($field) ? (string) ($field['name'] ?? '') : '';
                if ($key === '' || preg_match('/^[a-z][a-z0-9_]{1,49}$/D', $key) !== 1 || $key === 'keperluan') continue;
                $value = self::inputText($input, $key);
                if (!empty($field['required']) && $value === '') {
                    throw new RuntimeException('Lengkapi isian: ' . (string) ($field['label'] ?? $key) . '.');
                }
                if ($value === '') continue;
                if (($field['type'] ?? '') === 'number' && (!is_numeric($value) || (float) $value < 0)) {
                    throw new RuntimeException('Nilai pada isian ' . (string) ($field['label'] ?? $key) . ' harus berupa angka nol atau lebih.');
                }
                if ($key === 'nik_pasangan' && preg_match('/^\d{16}$/D', $value) !== 1) {
                    throw new RuntimeException('NIK calon pasangan harus terdiri dari 16 angka.');
                }
                $formData[$key] = mb_substr($value, 0, 1000);
            }
            $note = self::inputText($input, 'catatan');
            if ($note !== '') $formData['catatan'] = mb_substr($note, 0, 1000);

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
            if (!$application || !in_array($application['status'], ['draft', 'perlu_revisi'], true) || ($application['status'] === 'draft' && ($application['program_status'] !== 'dibuka' || !(bool) $application['periode_aktif']))) {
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

    public static function citizenBenefitSchedule(int $userId, int $applicationId): ?array
    {
        $application = Database::fetch(
            'SELECT p.id, p.nomor_tiket, p.status, p.catatan_petugas, pr.nama AS program FROM pendaftaran_bansos p JOIN program_bansos pr ON pr.id = p.program_id WHERE p.id = :id AND p.pemohon_user_id = :user_id',
            ['id' => $applicationId, 'user_id' => $userId]
        );
        if (!$application) return null;
        $application['survey'] = Database::fetch(
            'SELECT jadwal_at, status, hasil_ringkasan, kondisi_rumah, rekomendasi, selesai_at FROM survey_bansos WHERE pendaftaran_id = :id ORDER BY jadwal_at DESC LIMIT 1',
            ['id' => $applicationId]
        );
        $application['penilaian'] = Database::fetch(
            'SELECT total_skor, hasil, catatan, status, final_at FROM penilaian_bansos WHERE pendaftaran_id = :id ORDER BY id DESC LIMIT 1',
            ['id' => $applicationId]
        );
        $application['dokumen'] = Database::fetch(
            "SELECT sk.id, sk.nomor_sk, sk.status, sk.konten_html, sk.tanggal_sk, t.verify_token, t.ditandatangani_at FROM sk_bansos sk JOIN sk_bansos_penerima sp ON sp.sk_id = sk.id LEFT JOIN tanda_tangan_digital t ON t.sk_bansos_id = sk.id AND t.status = 'valid' WHERE sp.pendaftaran_id = :id AND sk.status = 'disetujui' ORDER BY sk.updated_at DESC, sk.id DESC LIMIT 1",
            ['id' => $applicationId]
        );
        return $application;
    }

    public static function processBenefitUnified(int $managerId, int $applicationId, array $input): int
    {
        $decision = self::inputText($input, 'keputusan');
        if (!in_array($decision, ['setujui', 'revisi', 'tolak'], true)) {
            throw new RuntimeException('Pilih keputusan verifikasi yang valid.');
        }
        $notes = self::inputText($input, 'catatan');
        if ($notes === '' || mb_strlen($notes) > 2000) {
            throw new RuntimeException('Catatan verifikasi wajib diisi maksimal 2.000 karakter.');
        }

        return Database::transaction(static function (PDO $pdo) use ($managerId, $applicationId, $decision, $notes, $input): int {
            $application = Database::fetch(
                'SELECT p.id, p.nomor_tiket, p.status, p.program_id, pr.nama AS program, pr.ambang_kelayakan, u.nama AS nama_pemohon FROM pendaftaran_bansos p JOIN program_bansos pr ON pr.id = p.program_id JOIN users u ON u.id = p.pemohon_user_id WHERE p.id = :id FOR UPDATE',
                ['id' => $applicationId]
            );
            if (!$application) throw new RuntimeException('Pendaftaran bansos tidak ditemukan.');

            $oldStatus = (string) $application['status'];
            if ($decision === 'revisi') {
                $pdo->prepare("UPDATE pendaftaran_bansos SET status = 'perlu_revisi', catatan_petugas = :notes WHERE id = :id")->execute(['notes' => $notes, 'id' => $applicationId]);
                $pdo->prepare("INSERT INTO riwayat_status_bansos (pendaftaran_id, dari_status, ke_status, oleh_user_id, catatan) VALUES (:id, :old, 'perlu_revisi', :user, :notes)")->execute(['id' => $applicationId, 'old' => $oldStatus, 'user' => $managerId, 'notes' => $notes]);
                return 0;
            }
            if ($decision === 'tolak') {
                $pdo->prepare("UPDATE pendaftaran_bansos SET status = 'ditolak', catatan_petugas = :notes WHERE id = :id")->execute(['notes' => $notes, 'id' => $applicationId]);
                $pdo->prepare("INSERT INTO riwayat_status_bansos (pendaftaran_id, dari_status, ke_status, oleh_user_id, catatan) VALUES (:id, :old, 'ditolak', :user, :notes)")->execute(['id' => $applicationId, 'old' => $oldStatus, 'user' => $managerId, 'notes' => $notes]);
                return 0;
            }

            $schedule = self::inputText($input, 'jadwal_at');
            $houseCondition = self::inputText($input, 'kondisi_rumah');
            $result = self::inputText($input, 'hasil_survey');
            $recommendation = self::inputText($input, 'rekomendasi');
            $passphrase = self::inputText($input, 'passphrase_pengelola');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $schedule) || !in_array($houseCondition, ['permanen', 'semi_permanen', 'tidak_permanen'], true) || mb_strlen($result) < 10 || mb_strlen($result) > 2000 || !in_array($recommendation, ['layak', 'tidak_layak', 'perlu_kaji_ulang'], true) || $passphrase === '') {
                throw new RuntimeException('Lengkapi jadwal, kondisi rumah, hasil survey, rekomendasi, dan passphrase pengelola.');
            }

            $manager = Database::fetch('SELECT nama, ttd_passphrase_hash FROM users WHERE id = :id AND status = \'aktif\' AND deleted_at IS NULL', ['id' => $managerId]);
            if (!$manager || !is_string($manager['ttd_passphrase_hash']) || !password_verify($passphrase, $manager['ttd_passphrase_hash'])) {
                throw new RuntimeException('Passphrase tanda tangan pengelola tidak sesuai.');
            }

            $pdo->prepare("UPDATE berkas_bansos SET status_verifikasi = 'valid', catatan = NULL WHERE pendaftaran_id = :id")->execute(['id' => $applicationId]);
            $scheduleValue = str_replace('T', ' ', $schedule) . ':00';
            $survey = $pdo->prepare("INSERT INTO survey_bansos (pendaftaran_id, petugas_user_id, jadwal_at, status, hasil_ringkasan, kondisi_rumah, rekomendasi, selesai_at) VALUES (:id, :manager, :schedule, 'selesai', :result, :condition, :recommendation, NOW()) ON DUPLICATE KEY UPDATE petugas_user_id = VALUES(petugas_user_id), jadwal_at = VALUES(jadwal_at), status = 'selesai', hasil_ringkasan = VALUES(hasil_ringkasan), kondisi_rumah = VALUES(kondisi_rumah), rekomendasi = VALUES(rekomendasi), selesai_at = NOW()");
            $survey->execute(['id' => $applicationId, 'manager' => $managerId, 'schedule' => $scheduleValue, 'result' => $result, 'condition' => $houseCondition, 'recommendation' => $recommendation]);

            $criteria = Database::fetchAll('SELECT id, nama, bobot FROM kriteria_bansos WHERE program_id = :program ORDER BY urutan, id', ['program' => (int) $application['program_id']]);
            $total = 0.0;
            $detailRows = [];
            foreach ($criteria as $criterion) {
                $optionId = filter_var($input['opsi_' . (int) $criterion['id']] ?? null, FILTER_VALIDATE_INT);
                if (!$optionId) throw new RuntimeException('Lengkapi penilaian untuk semua kriteria.');
                $option = Database::fetch('SELECT id, label, skor FROM opsi_kriteria_bansos WHERE id = :id AND kriteria_id = :criterion', ['id' => $optionId, 'criterion' => (int) $criterion['id']]);
                if (!$option) throw new RuntimeException('Pilihan kriteria tidak valid.');
                $weighted = ((float) $option['skor'] / 100) * (float) $criterion['bobot'];
                $total += $weighted;
                $detailRows[] = [$criterion['id'], $optionId, (float) $option['skor'], $weighted, (string) $criterion['nama'] . ': ' . (string) $option['label']];
            }
            $eligible = $criteria === []
                ? $recommendation === 'layak'
                : ($recommendation === 'layak' && $total >= (float) $application['ambang_kelayakan']);
            $assessmentResult = $eligible ? 'layak' : 'tidak_layak';

            $insertAssessment = $pdo->prepare("INSERT INTO penilaian_bansos (pendaftaran_id, penilai_user_id, total_skor, hasil, catatan, status, final_at) VALUES (:id, :manager, :total, :hasil, :notes, 'final', NOW()) ON DUPLICATE KEY UPDATE penilai_user_id = VALUES(penilai_user_id), total_skor = VALUES(total_skor), hasil = VALUES(hasil), catatan = VALUES(catatan), status = 'final', final_at = NOW()");
            $insertAssessment->execute(['id' => $applicationId, 'manager' => $managerId, 'total' => $total, 'hasil' => $assessmentResult, 'notes' => $notes]);
            $assessmentId = (int) Database::fetch('SELECT id FROM penilaian_bansos WHERE pendaftaran_id = :id', ['id' => $applicationId])['id'];
            $pdo->prepare('DELETE FROM penilaian_bansos_detail WHERE penilaian_id = :id')->execute(['id' => $assessmentId]);
                                                                                                                                                         $detailInsert = $pdo->prepare('INSERT INTO penilaian_bansos_detail (penilaian_id, kriteria_id, opsi_id, skor, nilai_terbobot, catatan) VALUES (:assessment, :criterion, :option, :score, :weighted, :note)');
            foreach ($detailRows as [$criterionId, $optionId, $score, $weighted, $note]) {
                $detailInsert->execute(['assessment' => $assessmentId, 'criterion' => $criterionId, 'option' => $optionId, 'score' => $score, 'weighted' => $weighted, 'note' => mb_substr($note, 0, 255)]);
            }

            $newStatus = $eligible ? 'layak_ditetapkan' : 'tidak_layak';
            $pdo->prepare('UPDATE pendaftaran_bansos SET status = :status, catatan_petugas = :notes WHERE id = :id')->execute(['status' => $newStatus, 'notes' => $notes, 'id' => $applicationId]);
            $pdo->prepare("INSERT INTO riwayat_status_bansos (pendaftaran_id, dari_status, ke_status, oleh_user_id, catatan) VALUES (:id, :old, :new, :user, :notes)")->execute(['id' => $applicationId, 'old' => $oldStatus, 'new' => $newStatus, 'user' => $managerId, 'notes' => $notes]);

            $sk = $pdo->prepare("INSERT INTO sk_bansos (program_id, judul, status, diajukan_oleh, catatan_kades, konten_html) VALUES (:program, :title, 'menunggu_approval', :manager, NULL, :content)");
            $months = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
            $month = $months[date('m')] ?? date('m');
            $skContent = '<article class="official-letter"><header class="letter-kop"><img src="/img/logo.svg" alt="Lambang Desa Sukamaju"><div><p><b>PEMERINTAH KABUPATEN BANDUNG</b></p><p><b>KECAMATAN MAJALAYA</b></p><p><b>DESA SUKAMAJU</b></p><small>Alamat: Jl. Raya Sukamaju</small></div></header><div class="letter-rule"></div><h1>SURAT KEPUTUSAN BANTUAN SOSIAL</h1><p class="letter-number">Nomor: Menunggu penomoran</p><table class="letter-identity"><tbody><tr><th>Nomor Tiket</th><td>:</td><td>' . htmlspecialchars((string) $application['nomor_tiket'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td></tr><tr><th>Pemohon</th><td>:</td><td>' . htmlspecialchars((string) $application['nama_pemohon'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td></tr><tr><th>Program</th><td>:</td><td>' . htmlspecialchars((string) $application['program'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td></tr><tr><th>Jadwal Survey</th><td>:</td><td>' . htmlspecialchars($scheduleValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td></tr><tr><th>Kondisi Rumah</th><td>:</td><td>' . htmlspecialchars($houseCondition, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td></tr><tr><th>Rekomendasi</th><td>:</td><td>' . htmlspecialchars($recommendation, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td></tr><tr><th>Skor Akhir</th><td>:</td><td>' . number_format($total, 2, ',', '.') . ' (' . $assessmentResult . ')</td></tr></tbody></table><p><b>Hasil Survey:</b><br>' . nl2br(htmlspecialchars($result, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p><p>Dokumen ini ditetapkan berdasarkan hasil verifikasi, survey lapangan, dan penilaian program bantuan sosial.</p><div class="letter-signature"><p>{{tanggal_surat}}</p><p>Pengelola Bansos</p><div class="signature-space"></div><p><b>' . htmlspecialchars((string) $manager['nama'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</b></p></div></article>';
            $sk->execute(['program' => (int) $application['program_id'], 'title' => 'Jadwal & Hasil Survey - ' . (string) $application['nomor_tiket'], 'manager' => $managerId, 'content' => $skContent]);
            $skId = (int) $pdo->lastInsertId();
            $ranking = (int) $pdo->query('SELECT COUNT(*) + 1 FROM sk_bansos_penerima sp JOIN sk_bansos sk ON sk.id = sp.sk_id WHERE sk.program_id = ' . (int) $application['program_id'])->fetchColumn();
            $recipient = $pdo->prepare('INSERT INTO sk_bansos_penerima (sk_id, pendaftaran_id, peringkat, total_skor) VALUES (:sk, :pendaftaran, :rank, :total)');
            $recipient->execute(['sk' => $skId, 'pendaftaran' => $applicationId, 'rank' => $ranking, 'total' => $total]);

            $secret = base64_decode((string) Env::get('APP_KEY', ''), true);
            if (is_string($secret) && strlen($secret) === 32) {
                $hash = hash('sha256', $skContent);
                $pdo->prepare('UPDATE sk_bansos SET hash_sha256 = :hash WHERE id = :id')->execute(['hash' => $hash, 'id' => $skId]);
                $token = bin2hex(random_bytes(16));
                $signature = hash_hmac('sha256', $hash, $secret);
                $pdo->prepare("INSERT INTO tanda_tangan_digital (sk_bansos_id, penandatangan_user_id, hash_dokumen, signature, verify_token, status, ditandatangani_at, ip, user_agent) VALUES (:sk, :manager, :hash, :signature, :token, 'valid', NOW(), :ip, :agent)")->execute(['sk' => $skId, 'manager' => $managerId, 'hash' => $hash, 'signature' => $signature, 'token' => $token, 'ip' => (string) Request::ip(), 'agent' => mb_substr((string) Request::userAgent(), 0, 255)]);
            }
            return $skId;
        });
    }

    public static function headBenefitRows(string $query = ''): array
    {
        $search = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $query) . '%';
        return Database::fetchAll(
            'SELECT sk.id, sk.nomor_sk, sk.judul, sk.status, sk.created_at, pr.nama AS program, u.nama AS diajukan_oleh FROM sk_bansos sk JOIN program_bansos pr ON pr.id = sk.program_id JOIN users u ON u.id = sk.diajukan_oleh WHERE sk.status = \'menunggu_approval\' AND (:empty = \'\' OR sk.judul LIKE :judul OR pr.nama LIKE :program OR u.nama LIKE :user) ORDER BY sk.created_at, sk.id LIMIT 100',
            ['empty' => $query, 'judul' => $search, 'program' => $search, 'user' => $search]
        );
    }

    public static function headBenefitDetail(int $skId): ?array
    {
        return Database::fetch(
            'SELECT sk.*, pr.nama AS program, u.nama AS diajukan_oleh FROM sk_bansos sk JOIN program_bansos pr ON pr.id = sk.program_id JOIN users u ON u.id = sk.diajukan_oleh WHERE sk.id = :id AND sk.status = \'menunggu_approval\'',
            ['id' => $skId]
        );
    }

    public static function signBenefitSk(int $headId, int $skId, string $passphrase, string $ip, string $userAgent): string
    {
        $user = Database::fetch('SELECT nama, ttd_passphrase_hash FROM users WHERE id = :id AND status = \'aktif\' AND deleted_at IS NULL', ['id' => $headId]);
        if (!$user || !is_string($user['ttd_passphrase_hash']) || !password_verify($passphrase, $user['ttd_passphrase_hash'])) throw new RuntimeException('Passphrase tanda tangan Kepala Desa tidak sesuai.');
        $secret = base64_decode((string) Env::get('APP_KEY', ''), true);
        if (!is_string($secret) || strlen($secret) !== 32) throw new RuntimeException('Kunci aplikasi belum siap untuk tanda tangan digital.');
        return Database::transaction(static function (PDO $pdo) use ($headId, $skId, $ip, $userAgent, $secret, $user): string {
            $sk = Database::fetch("SELECT * FROM sk_bansos WHERE id = :id AND status = 'menunggu_approval' FOR UPDATE", ['id' => $skId]);
            if (!$sk) throw new RuntimeException('Dokumen tidak ditemukan atau sudah diproses.');
            $year = (int) date('Y');
            $counter = $pdo->prepare('INSERT INTO penomoran (kunci, nilai) VALUES (:key, LAST_INSERT_ID(1)) ON DUPLICATE KEY UPDATE nilai = LAST_INSERT_ID(nilai + 1)');
            $counter->execute(['key' => 'sk_bansos_' . $year]);
            $sequence = (int) $pdo->lastInsertId();
            $number = sprintf('470/%03d/SKBANSOS/%d', $sequence, $year);
            $token = bin2hex(random_bytes(16));
            $months = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
            $month = $months[date('m')] ?? date('m');
            $content = (string) $sk['konten_html'];
            $content = preg_replace('/<p class="letter-number">\s*Nomor:\s*[^<]*<\/p>/u', '<p class="letter-number">Nomor: ' . htmlspecialchars($number, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>', $content) ?? $content;
            $content = str_replace('{{tanggal_surat}}', 'Sukamaju, ' . date('d') . ' ' . $month . ' ' . date('Y'), $content);
            $hash = hash('sha256', $content);
            $pdo->prepare("UPDATE sk_bansos SET nomor_sk = :number, status = 'disetujui', tanggal_sk = CURDATE(), hash_sha256 = :hash, konten_html = :content, updated_at = NOW() WHERE id = :id")->execute(['number' => $number, 'hash' => $hash, 'content' => $content, 'id' => $skId]);
            $signature = hash_hmac('sha256', $hash, $secret);
            $pdo->prepare("INSERT INTO tanda_tangan_digital (sk_bansos_id, penandatangan_user_id, hash_dokumen, signature, verify_token, status, ditandatangani_at, ip, user_agent) VALUES (:sk, :head, :hash, :signature, :token, 'valid', NOW(), :ip, :agent)")->execute(['sk' => $skId, 'head' => $headId, 'hash' => $hash, 'signature' => $signature, 'token' => $token, 'ip' => $ip, 'agent' => mb_substr($userAgent, 0, 255)]);
            $history = $pdo->prepare("INSERT INTO riwayat_status_bansos (pendaftaran_id, dari_status, ke_status, oleh_user_id, catatan) SELECT sp.pendaftaran_id, p.status, 'ditetapkan', :head, 'SK bansos disetujui dan ditandatangani Kepala Desa.' FROM sk_bansos_penerima sp JOIN pendaftaran_bansos p ON p.id = sp.pendaftaran_id WHERE sp.sk_id = :sk");
            $history->execute(['sk' => $skId, 'head' => $headId]);
            $pdo->prepare("UPDATE pendaftaran_bansos p JOIN sk_bansos_penerima sp ON sp.pendaftaran_id = p.id SET p.status = 'ditetapkan', p.selesai_at = NOW() WHERE sp.sk_id = :sk")->execute(['sk' => $skId]);
            return $token;
        });
    }

    public static function verifyBenefitSk(string $token): ?array
    {
        if (preg_match('/^[a-f0-9]{32}$/D', $token) !== 1) return null;
        $record = Database::fetch(
            "SELECT t.status AS signature_status, t.hash_dokumen, t.signature, t.ditandatangani_at, sk.id AS document_id, sk.nomor_sk, sk.hash_sha256, sk.konten_html, p.nomor_tiket, u.nama AS nama_pemohon, pr.nama AS jenis_surat FROM tanda_tangan_digital t JOIN sk_bansos sk ON sk.id = t.sk_bansos_id JOIN sk_bansos_penerima sp ON sp.sk_id = sk.id JOIN pendaftaran_bansos p ON p.id = sp.pendaftaran_id JOIN users u ON u.id = p.pemohon_user_id JOIN program_bansos pr ON pr.id = sk.program_id WHERE t.verify_token = :token AND sk.status = 'disetujui' LIMIT 1",
            ['token' => $token]
        );
        if (!$record) return null;
        $secret = base64_decode((string) Env::get('APP_KEY', ''), true);
        $contentHash = hash('sha256', (string) $record['konten_html']);
        $expected = is_string($secret) ? hash_hmac('sha256', (string) $record['hash_dokumen'], $secret) : '';
        $record['nomor_surat'] = $record['nomor_sk'];
        $record['valid'] = $record['signature_status'] === 'valid'
            && is_string($secret) && strlen($secret) === 32
            && hash_equals((string) $record['hash_sha256'], $contentHash)
            && hash_equals((string) $record['hash_dokumen'], $contentHash)
            && hash_equals((string) $record['signature'], $expected);
        return $record;
    }
}