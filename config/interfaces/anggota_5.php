<?php
// Anggota 5 — katalog interface A5.1 sampai A5.10: dashboard Kepala Desa dan persetujuan final.
declare(strict_types=1);

return [
    'A5.1' => ['module' => 'kades', 'role' => 'kepala_desa', 'path' => '/kades', 'title' => 'Dashboard Eksekutif', 'description' => 'Ringkasan persetujuan dan capaian layanan.', 'kind' => 'dashboard'],
    'A5.2' => ['module' => 'kades', 'role' => 'kepala_desa', 'path' => '/kades/surat', 'title' => 'Antrean Approval Surat', 'description' => 'Dokumen yang menunggu tanda tangan elektronik.', 'kind' => 'list'],
    'A5.3' => ['module' => 'kades', 'role' => 'kepala_desa', 'path' => '/kades/surat/detail', 'title' => 'Approval & TTD Digital', 'description' => 'Tinjau dokumen dan tandatangani dengan passphrase.', 'kind' => 'signature'],
    'A5.4' => ['module' => 'kades', 'role' => 'kepala_desa', 'path' => '/kades/bansos', 'title' => 'Antrean Approval Bansos', 'description' => 'Usulan surat keputusan yang perlu ditinjau.', 'kind' => 'list'],
    'A5.5' => ['module' => 'kades', 'role' => 'kepala_desa', 'path' => '/kades/bansos/detail', 'title' => 'Review & Approval SK', 'description' => 'Tinjau daftar calon penerima dan usulan SK.', 'kind' => 'detail'],
    'A5.6' => ['module' => 'kades', 'role' => 'kepala_desa', 'path' => '/kades/riwayat', 'title' => 'Riwayat Surat Ter-TTD', 'description' => 'Dokumen bertanda tangan dan status verifikasi.', 'kind' => 'list'],
    'A5.7' => ['module' => 'publik', 'role' => null, 'path' => '/verifikasi', 'title' => 'Public Verifier QR', 'description' => 'Pemeriksaan status keaslian surat digital.', 'kind' => 'public'],
    'A5.8' => ['module' => 'kades', 'role' => 'kepala_desa', 'path' => '/kades/analytics', 'title' => 'Analytics Pelayanan', 'description' => 'Grafik tren dan ringkasan kinerja layanan.', 'kind' => 'report'],
    'A5.9' => ['module' => 'kades', 'role' => 'kepala_desa', 'path' => '/kades/bansos-ringkasan', 'title' => 'Executive Summary Bansos', 'description' => 'Ringkasan sebaran penerima per wilayah.', 'kind' => 'map'],
    'A5.10' => ['module' => 'kades', 'role' => 'kepala_desa', 'path' => '/kades/lpj', 'title' => 'Laporan Pertanggungjawaban', 'description' => 'Ringkasan layanan dan bansos per periode.', 'kind' => 'report'],
];