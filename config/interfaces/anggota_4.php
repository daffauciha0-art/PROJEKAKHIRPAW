<?php
// Anggota 4 — katalog interface A4.1 sampai A4.10: pengelolaan verifikasi dan penyaluran bansos.
declare(strict_types=1);

return [
    'A4.1' => ['module' => 'pengelola', 'role' => 'pengelola_bansos', 'path' => '/pengelola', 'title' => 'Dashboard Pengelola Bansos', 'description' => 'Ringkasan pendaftar dan tugas pengelolaan.', 'kind' => 'dashboard'],
    'A4.2' => ['module' => 'pengelola', 'role' => 'pengelola_bansos', 'path' => '/pengelola/pendaftar', 'title' => 'Data Pendaftar Bansos', 'description' => 'Pencarian dan pemilahan pendaftar program.', 'kind' => 'list'],
    'A4.3' => ['module' => 'pengelola', 'role' => 'pengelola_bansos', 'path' => '/pengelola/pendaftar/verifikasi', 'title' => 'Verifikasi, Survey & Scoring Bansos', 'description' => 'Tinjau berkas, jadwal survey, hasil kunjungan, dan penilaian dalam satu proses.', 'kind' => 'detail'],
    'A4.4' => ['module' => 'pengelola', 'role' => 'pengelola_bansos', 'path' => '/pengelola/penilaian', 'title' => 'Penilaian & Scoring', 'description' => 'Matriks kriteria kelayakan berbobot.', 'kind' => 'scoring'],
    'A4.5' => ['module' => 'pengelola', 'role' => 'pengelola_bansos', 'path' => '/pengelola/survey', 'title' => 'Jadwal & Hasil Survey', 'description' => 'Penjadwalan kunjungan dan pencatatan hasil.', 'kind' => 'form'],
    'A4.6' => ['module' => 'pengelola', 'role' => 'pengelola_bansos', 'path' => '/pengelola/program', 'title' => 'Master Program Bansos', 'description' => 'Kelola periode, kuota, dan status program.', 'kind' => 'list'],
    'A4.7' => ['module' => 'pengelola', 'role' => 'pengelola_bansos', 'path' => '/pengelola/program/buat', 'title' => 'Form Program Bansos', 'description' => 'Konfigurasi program, kriteria, dan bobot.', 'kind' => 'form'],
    'A4.8' => ['module' => 'pengelola', 'role' => 'pengelola_bansos', 'path' => '/pengelola/program/ranking', 'title' => 'Ranking Penerima', 'description' => 'Urutan calon berdasarkan skor kelayakan.', 'kind' => 'report'],
    'A4.9' => ['module' => 'pengelola', 'role' => 'pengelola_bansos', 'path' => '/pengelola/sanggah', 'title' => 'Sanggah / Komplain Bansos', 'description' => 'Tinjau pengajuan keberatan dan keputusan.', 'kind' => 'list'],
    'A4.10' => ['module' => 'pengelola', 'role' => 'pengelola_bansos', 'path' => '/pengelola/penyaluran', 'title' => 'Laporan Penyaluran Bansos', 'description' => 'Rekap penerima dan tahapan penyaluran.', 'kind' => 'report'],
];