<?php
// Anggota 3 — katalog interface A3.1 sampai A3.10: operasional surat, template, laporan, dan agenda.
declare(strict_types=1);

return [
    'A3.1' => ['module' => 'operator', 'role' => 'operator_surat', 'path' => '/operator', 'title' => 'Dashboard Operator', 'description' => 'Antrean verifikasi surat dan ringkasan SLA.', 'kind' => 'dashboard'],
    'A3.2' => ['module' => 'operator', 'role' => 'operator_surat', 'path' => '/operator/pengajuan', 'title' => 'Pengajuan Surat Masuk', 'description' => 'Antrean surat berdasarkan status dan prioritas.', 'kind' => 'list'],
    'A3.3' => ['module' => 'operator', 'role' => 'operator_surat', 'path' => '/operator/pengajuan/detail', 'title' => 'Detail & Verifikasi Pengajuan', 'description' => 'Periksa identitas, persyaratan, dan riwayat.', 'kind' => 'detail'],
    'A3.4' => ['module' => 'operator', 'role' => 'operator_surat', 'path' => '/operator/pengajuan/revisi', 'title' => 'Penolakan / Permintaan Revisi', 'description' => 'Catat alasan dan berkas yang perlu diperbaiki.', 'kind' => 'form'],
    'A3.5' => ['module' => 'operator', 'role' => 'operator_surat', 'path' => '/operator/pengajuan/draft', 'title' => 'Editor Draft Surat', 'description' => 'Pratinjau naskah surat sebelum dikirim untuk TTD.', 'kind' => 'document'],
    'A3.6' => ['module' => 'operator', 'role' => 'operator_surat', 'path' => '/operator/jenis-surat', 'title' => 'Master Jenis Surat', 'description' => 'Daftar kategori dan status layanan surat.', 'kind' => 'list'],
    'A3.7' => ['module' => 'operator', 'role' => 'operator_surat', 'path' => '/operator/jenis-surat/buat', 'title' => 'Form Jenis Surat', 'description' => 'Konfigurasi dasar dan persyaratan layanan.', 'kind' => 'form'],
    'A3.8' => ['module' => 'operator', 'role' => 'operator_surat', 'path' => '/operator/template', 'title' => 'Template Configurator', 'description' => 'Editor template dan variabel dinamis surat.', 'kind' => 'template'],
    'A3.9' => ['module' => 'operator', 'role' => 'operator_surat', 'path' => '/operator/laporan', 'title' => 'Rekapitulasi Pelayanan Surat', 'description' => 'Laporan berdasarkan periode dan jenis layanan.', 'kind' => 'report'],
    'A3.10' => ['module' => 'operator', 'role' => 'operator_surat', 'path' => '/operator/agenda', 'title' => 'Buku Agenda Surat Keluar', 'description' => 'Register dokumen resmi yang telah diterbitkan.', 'kind' => 'report'],
];