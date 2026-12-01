<?php
// Anggota 2 — katalog interface A2.1 sampai A2.10: layanan warga, surat, bansos, dan tracking.
declare(strict_types=1);

return [
    'A2.1' => ['module' => 'warga', 'role' => 'warga', 'path' => '/warga/surat', 'title' => 'Katalog Layanan Surat', 'description' => 'Pilih layanan surat yang dibutuhkan.', 'kind' => 'catalog'],
    'A2.2' => ['module' => 'warga', 'role' => 'warga', 'path' => '/warga/surat/ajukan-umum', 'title' => 'Form Pengajuan Surat Umum', 'description' => 'Data subjek dan keperluan surat.', 'kind' => 'form'],
    'A2.3' => ['module' => 'warga', 'role' => 'warga', 'path' => '/warga/surat/ajukan-khusus', 'title' => 'Form Nikah / Pindah', 'description' => 'Form khusus dengan data pasangan atau alamat tujuan.', 'kind' => 'form'],
    'A2.4' => ['module' => 'warga', 'role' => 'warga', 'path' => '/warga/pengajuan/berkas', 'title' => 'Upload Berkas Surat', 'description' => 'Persyaratan dan pemeriksaan kelengkapan berkas.', 'kind' => 'files'],
    'A2.5' => ['module' => 'warga', 'role' => 'warga', 'path' => '/warga/bansos', 'title' => 'Katalog Program Bansos', 'description' => 'Program bantuan yang tersedia untuk warga.', 'kind' => 'catalog'],
    'A2.6' => ['module' => 'warga', 'role' => 'warga', 'path' => '/warga/bansos/daftar', 'title' => 'Pendaftaran Bansos', 'description' => 'Formulir kondisi sosial ekonomi keluarga.', 'kind' => 'form'],
    'A2.7' => ['module' => 'warga', 'role' => 'warga', 'path' => '/warga/pengajuan', 'title' => 'Histori Pengajuan Saya', 'description' => 'Daftar pengajuan surat dan bansos Anda.', 'kind' => 'list'],
    'A2.8' => ['module' => 'warga', 'role' => 'warga', 'path' => '/warga/surat/tracking', 'title' => 'Tracking Status Surat', 'description' => 'Linimasa proses dan catatan petugas.', 'kind' => 'detail'],
    'A2.9' => ['module' => 'warga', 'role' => 'warga', 'path' => '/warga/bansos/tracking', 'title' => 'Tracking Status Bansos', 'description' => 'Tahapan verifikasi, survey, penilaian, dan penyaluran.', 'kind' => 'detail'],
    'A2.10' => ['module' => 'warga', 'role' => 'warga', 'path' => '/warga/surat/dokumen', 'title' => 'Dokumen Surat Digital', 'description' => 'Pratinjau dan cetak dokumen A4.', 'kind' => 'document'],
];