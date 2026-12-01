<?php
// Anggota 1 — katalog interface A1.1 sampai A1.10: portal, autentikasi, akun, dan bantuan.
declare(strict_types=1);

return [
    'A1.1' => ['module' => 'publik', 'role' => null, 'path' => '/', 'title' => 'Homepage / Landing', 'description' => 'Ringkasan layanan publik Desa Sukamaju.', 'kind' => 'public'],
    'A1.2' => ['module' => 'publik', 'role' => null, 'path' => '/login', 'title' => 'Login Warga', 'description' => 'Masuk dengan NIK atau email.', 'kind' => 'auth'],
    'A1.3' => ['module' => 'publik', 'role' => null, 'path' => '/daftar', 'title' => 'Registrasi Warga', 'description' => 'Pendaftaran tervalidasi master kependudukan.', 'kind' => 'auth'],
    'A1.4' => ['module' => 'publik', 'role' => null, 'path' => '/lupa-password', 'title' => 'Lupa / Reset Password', 'description' => 'Pulihkan akses akun dengan token sekali pakai.', 'kind' => 'auth'],
    'A1.5' => ['module' => 'publik', 'role' => null, 'path' => '/verifikasi-otp', 'title' => 'Verifikasi OTP', 'description' => 'Konfirmasi alamat email sebelum akun aktif.', 'kind' => 'auth'],
    'A1.6' => ['module' => 'warga', 'role' => 'warga', 'path' => '/dashboard', 'title' => 'Dashboard Warga', 'description' => 'Ringkasan layanan dan aktivitas pengajuan Anda.', 'kind' => 'dashboard'],
    'A1.7' => ['module' => 'akun', 'role' => 'any', 'path' => '/akun/profil', 'title' => 'Profil Akun', 'description' => 'Data kependudukan dan informasi kontak.', 'kind' => 'form'],
    'A1.8' => ['module' => 'akun', 'role' => 'any', 'path' => '/akun/keamanan', 'title' => 'Keamanan Akun', 'description' => 'Kata sandi dan sesi perangkat.', 'kind' => 'form'],
    'A1.9' => ['module' => 'publik', 'role' => null, 'path' => '/bantuan', 'title' => 'Pusat Bantuan & FAQ', 'description' => 'Panduan layanan untuk warga.', 'kind' => 'public'],
    'A1.10' => ['module' => 'publik', 'role' => null, 'path' => '/syarat-ketentuan', 'title' => 'Syarat & Kebijakan Privasi', 'description' => 'Ketentuan penggunaan portal.', 'kind' => 'public'],
];