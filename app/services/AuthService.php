<?php
// Anggota 1 — interface A1.2 sampai A1.5 serta keamanan akun A1.8.
// Service ini mengatur login, blokir percobaan, OTP, registrasi, reset kata sandi, dan unggahan identitas.
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use App\Core\Request;
use PDO;
use RuntimeException;

final class AuthService
{
    public static function loginBlocked(string $identifier, string $ip): bool
    {
        $counts = Database::fetch(
            'SELECT SUM(CASE WHEN identifier = :identifier THEN 1 ELSE 0 END) AS identifier_failures, SUM(CASE WHEN ip = :ip THEN 1 ELSE 0 END) AS ip_failures FROM percobaan_autentikasi WHERE berhasil = 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE) AND (identifier = :identifier_filter OR ip = :ip_filter)',
            ['identifier' => mb_strtolower($identifier), 'ip' => $ip, 'identifier_filter' => mb_strtolower($identifier), 'ip_filter' => $ip]
        );
        return (int) ($counts['identifier_failures'] ?? 0) >= 5 || (int) ($counts['ip_failures'] ?? 0) >= 20;
    }

    public static function recordLogin(string $identifier, string $ip, bool $success, ?int $userId = null, ?string $role = null): void
    {
        Database::query('INSERT INTO percobaan_autentikasi (identifier, ip, berhasil) VALUES (:identifier, :ip, :success)', [
            'identifier' => mb_strtolower($identifier), 'ip' => $ip, 'success' => $success ? 1 : 0,
        ]);
        if ($success) {
            Database::query('UPDATE users SET last_login_at = NOW(), last_login_ip = :ip WHERE id = :id', ['ip' => $ip, 'id' => $userId]);
            Database::query('INSERT INTO audit_log (user_id, peran, aksi, deskripsi, ip, user_agent) VALUES (:user_id, :role, :action, :description, :ip, :agent)', [
                'user_id' => $userId, 'role' => $role, 'action' => 'auth.login', 'description' => 'Pengguna berhasil masuk.', 'ip' => $ip, 'agent' => Request::userAgent(),
            ]);
        } else {
            Database::query('INSERT INTO audit_log (aksi, deskripsi, ip, user_agent) VALUES (:action, :description, :ip, :agent)', [
                'action' => 'auth.login_failed', 'description' => 'Percobaan masuk gagal.', 'ip' => $ip, 'agent' => Request::userAgent(),
            ]);
        }
    }

    public static function requestPasswordReset(string $identifier): void
    {
        $user = Database::fetch('SELECT id, email FROM users WHERE (nik = :nik OR LOWER(email) = :email) AND deleted_at IS NULL LIMIT 1', [
            'nik' => $identifier, 'email' => mb_strtolower($identifier),
        ]);
        if (!$user) return;
        $token = bin2hex(random_bytes(32));
        Database::query('INSERT INTO password_resets (user_id, token_hash, expires_at, ip) VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 60 MINUTE), :ip)', [
            'user_id' => $user['id'], 'token_hash' => hash_hmac('sha256', $token, (string) Env::get('APP_KEY', 'local-development-key-change-me')), 'ip' => Request::ip(),
        ]);
        $logDir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($logDir)) mkdir($logDir, 0750, true);
        file_put_contents($logDir . '/password-reset-' . date('Y-m-d') . '.log', date('c') . ' user=' . $user['id'] . ' token=' . $token . PHP_EOL, FILE_APPEND | LOCK_EX);
        if (Env::get('APP_DEBUG', '0') === '1') Session::flash('debug_reset_token', $token);
    }

    public static function resetPassword(string $token, string $password): bool
    {
        if (strlen($password) < 10 || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password)) {
            throw new RuntimeException('Kata sandi minimal 10 karakter dan memuat huruf besar, huruf kecil, serta angka.');
        }
        $hash = hash_hmac('sha256', $token, (string) Env::get('APP_KEY', 'local-development-key-change-me'));
        return Database::transaction(static function (PDO $pdo) use ($hash, $password): bool {
            $find = $pdo->prepare('SELECT id, user_id FROM password_resets WHERE token_hash = :hash AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE');
            $find->execute(['hash' => $hash]);
            $reset = $find->fetch();
            if (!$reset) return false;
            $update = $pdo->prepare('UPDATE users SET password_hash = :password_hash, password_changed_at = NOW(), session_version = session_version + 1 WHERE id = :user_id');
            $update->execute(['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'user_id' => $reset['user_id']]);
            $consume = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id');
            $consume->execute(['id' => $reset['id']]);
            return true;
        });
    }

    public static function register(array $input, array $files): int
    {
        $nik = trim((string) ($input['nik'] ?? ''));
        $noKk = trim((string) ($input['no_kk'] ?? ''));
        $name = trim((string) ($input['nama'] ?? ''));
        $birthDate = trim((string) ($input['tanggal_lahir'] ?? ''));
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['telepon'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $errors = [];

        if (!preg_match('/^\d{16}$/', $nik)) $errors['nik'] = 'NIK harus terdiri dari 16 digit.';
        if (!preg_match('/^\d{16}$/', $noKk)) $errors['no_kk'] = 'Nomor KK harus terdiri dari 16 digit.';
        if ($name === '' || mb_strlen($name) > 150) $errors['nama'] = 'Nama lengkap wajib diisi.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Alamat email tidak valid.';
        if ($phone !== '' && !preg_match('/^\+?\d{9,15}$/', $phone)) $errors['telepon'] = 'Nomor telepon harus 9–15 digit.';
        if (strlen($password) < 10 || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = 'Kata sandi minimal 10 karakter dan memuat huruf besar, huruf kecil, serta angka.';
        }
        if ($birthDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate) || strtotime($birthDate) === false || strtotime($birthDate) > time()) {
            $errors['tanggal_lahir'] = 'Tanggal lahir tidak valid.';
        }
        foreach (['foto_ktp', 'selfie_ktp'] as $field) {
            if (!isset($files[$field]) || !is_array($files[$field]) || (int) ($files[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $errors[$field] = 'Berkas wajib diunggah.';
            }
        }
        if ($errors !== []) {
            throw new RuntimeException(implode(' ', array_values($errors)));
        }

        $connection = Database::connection();
        $person = Database::fetch(
            'SELECT p.id, p.nik, p.nama, p.tanggal_lahir, p.kk_id, kk.no_kk FROM penduduk p JOIN kartu_keluarga kk ON kk.id = p.kk_id WHERE p.nik = :nik AND kk.no_kk = :no_kk AND p.deleted_at IS NULL AND kk.deleted_at IS NULL AND p.status_hidup = :status',
            ['nik' => $nik, 'no_kk' => $noKk, 'status' => 'hidup']
        );
        if (!$person || mb_strtolower(trim($person['nama'])) !== mb_strtolower($name) || $person['tanggal_lahir'] !== $birthDate) {
            throw new RuntimeException('Data NIK, Nomor KK, nama, atau tanggal lahir tidak cocok dengan data kependudukan desa.');
        }
        if (Database::fetch('SELECT id FROM users WHERE (nik = :nik OR email = :email OR penduduk_id = :person_id) AND deleted_at IS NULL LIMIT 1', ['nik' => $nik, 'email' => $email, 'person_id' => $person['id']])) {
            throw new RuntimeException('NIK atau email tersebut sudah terdaftar. Silakan masuk ke akun Anda.');
        }

        $stored = [];
        try {
            $ktpPath = self::storeUpload($files['foto_ktp']);
            $stored[] = $ktpPath;
            $selfiePath = self::storeUpload($files['selfie_ktp']);
            $stored[] = $selfiePath;
            $role = Database::fetch('SELECT id FROM roles WHERE kode = :role', ['role' => 'warga']);
            if (!$role) throw new RuntimeException('Role warga belum tersedia. Jalankan bin/seed.php.');
            [$userId, $otpCode] = Database::transaction(static function (PDO $pdo) use ($person, $role, $nik, $email, $phone, $name, $password, $ktpPath, $selfiePath): array {
                $insert = $pdo->prepare('INSERT INTO users (role_id, penduduk_id, nik, email, telepon, nama, password_hash, status, foto_ktp_path, selfie_ktp_path, password_changed_at) VALUES (:role_id, :penduduk_id, :nik, :email, :telepon, :nama, :password_hash, :status, :ktp, :selfie, NOW())');
                $insert->execute([
                    'role_id' => $role['id'], 'penduduk_id' => $person['id'], 'nik' => $nik, 'email' => $email,
                    'telepon' => $phone !== '' ? $phone : null, 'nama' => $name,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'status' => 'pending',
                    'ktp' => $ktpPath, 'selfie' => $selfiePath,
                ]);
                $userId = (int) $pdo->lastInsertId();
                $otpCode = self::createOtp($pdo, $userId);
                return [$userId, $otpCode];
            });
            self::writeOtpLog($email, $userId, $otpCode);
            return $userId;
        } catch (\Throwable $exception) {
            foreach ($stored as $path) {
                if (is_file($path)) unlink($path);
            }
            throw $exception;
        }
    }

    public static function verifyOtp(int $userId, string $code): bool
    {
        if (!preg_match('/^\d{6}$/', $code)) return false;
        return Database::transaction(static function (PDO $pdo) use ($userId, $code): bool {
            $statement = $pdo->prepare('SELECT id, kode_hash, percobaan FROM otp_codes WHERE user_id = :user_id AND tujuan = :tujuan AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1 FOR UPDATE');
            $statement->execute(['user_id' => $userId, 'tujuan' => 'verifikasi_email']);
            $otp = $statement->fetch();
            if (!$otp || (int) $otp['percobaan'] >= 5) return false;
            $key = Env::get('APP_KEY', 'local-development-key-change-me');
            $valid = hash_equals($otp['kode_hash'], hash_hmac('sha256', $code, (string) $key));
            if (!$valid) {
                $update = $pdo->prepare('UPDATE otp_codes SET percobaan = percobaan + 1 WHERE id = :id');
                $update->execute(['id' => $otp['id']]);
                return false;
            }
            $used = $pdo->prepare('UPDATE otp_codes SET used_at = NOW() WHERE id = :id');
            $used->execute(['id' => $otp['id']]);
            $setting = $pdo->prepare('SELECT nilai FROM pengaturan_sistem WHERE kunci = :key');
            $setting->execute(['key' => 'registrasi.perlu_verifikasi_admin']);
            $requiresAdmin = $setting->fetchColumn() === '1';
            $activate = $pdo->prepare('UPDATE users SET status = :status, email_verified_at = NOW() WHERE id = :id AND status = :pending');
            $activate->execute(['status' => $requiresAdmin ? 'pending' : 'aktif', 'id' => $userId, 'pending' => 'pending']);
            return $activate->rowCount() === 1;
        });
    }

    public static function resendOtp(int $userId): bool
    {
        $user = Database::fetch('SELECT email, status FROM users WHERE id = :id AND deleted_at IS NULL', ['id' => $userId]);
        if (!$user || $user['status'] !== 'pending') return false;
        $recent = Database::fetch('SELECT created_at FROM otp_codes WHERE user_id = :user_id AND tujuan = :tujuan ORDER BY id DESC LIMIT 1', ['user_id' => $userId, 'tujuan' => 'verifikasi_email']);
        if ($recent && strtotime((string) $recent['created_at']) > time() - 60) {
            throw new RuntimeException('Tunggu 60 detik sebelum meminta kode baru.');
        }
        $sentInHour = Database::fetch('SELECT COUNT(*) AS total FROM otp_codes WHERE user_id = :user_id AND tujuan = :tujuan AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)', ['user_id' => $userId, 'tujuan' => 'verifikasi_email']);
        if ((int) ($sentInHour['total'] ?? 0) >= 5) {
            throw new RuntimeException('Batas pengiriman kode per jam tercapai. Coba lagi nanti.');
        }
        $otpCode = Database::transaction(static fn(PDO $pdo): string => self::createOtp($pdo, $userId));
        self::writeOtpLog((string) $user['email'], $userId, $otpCode);
        return true;
    }

    private static function createOtp(PDO $pdo, int $userId): string
    {
        $code = (string) random_int(100000, 999999);
        $key = Env::get('APP_KEY', 'local-development-key-change-me');
        $insert = $pdo->prepare('INSERT INTO otp_codes (user_id, tujuan, kanal, kode_hash, expires_at, ip) VALUES (:user_id, :tujuan, :kanal, :kode_hash, DATE_ADD(NOW(), INTERVAL 5 MINUTE), :ip)');
        $insert->execute([
            'user_id' => $userId, 'tujuan' => 'verifikasi_email', 'kanal' => 'email',
            'kode_hash' => hash_hmac('sha256', $code, (string) $key), 'ip' => Request::ip(),
        ]);
        return $code;
    }

    private static function writeOtpLog(string $email, int $userId, string $code): void
    {
        $logDir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($logDir)) mkdir($logDir, 0750, true);
        $line = sprintf("%s registration_otp user=%d email=%s code=%s\n", date('Y-m-d H:i:s'), $userId, $email, $code);
        file_put_contents($logDir . '/otp-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
        if (Env::get('APP_DEBUG', '0') === '1') {
            \App\Core\Session::flash('debug_otp', $code);
        }
    }

    private static function storeUpload(array $file): string
    {
        if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024 || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            throw new RuntimeException('Ukuran berkas maksimal 2 MB.');
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file((string) $file['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($extensions[$mime])) throw new RuntimeException('Foto KTP dan selfie harus berupa JPG atau PNG yang valid.');
        $directory = dirname(__DIR__, 2) . '/storage/uploads/registrasi';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Penyimpanan berkas tidak tersedia.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $target = $directory . '/' . $name;
        if (!move_uploaded_file((string) $file['tmp_name'], $target)) throw new RuntimeException('Berkas gagal disimpan.');
        return $target;
    }
}