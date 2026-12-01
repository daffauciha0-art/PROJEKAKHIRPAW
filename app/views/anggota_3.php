<?php
// Anggota 3 mengerjakan interface A3.1 sampai A3.10.
// Renderer ini menyusun dashboard operator, verifikasi surat, jenis surat, template, laporan, dan agenda.
declare(strict_types=1);

return static function (array $interface, array $catalog, ?array $user): string {
    $id = (string) $interface['id'];
    $query = trim((string) \App\Core\Request::query('q', ''));
    $body = match ($id) {
        'A3.1' => interface_view_dashboard($interface, $catalog, [['Antrean baru', '0', 'Pengajuan menunggu verifikasi'], ['Perlu revisi', '0', 'Menunggu kelengkapan warga'], ['Draft surat', '0', 'Perlu diperiksa'], ['SLA hari ini', '0', 'Target penyelesaian']]),
        'A3.2' => interface_view_table($interface, interface_rows($id, $query), $query, 'Antrean surat masih kosong.'),
        'A3.3' => interface_view_detail($interface, 'Pilih pengajuan untuk meninjau identitas, berkas, dan riwayat status.'),
        'A3.4' => interface_view_form($interface, [['keputusan', 'Keputusan verifikasi', 'select', ['Minta revisi', 'Tolak pengajuan']], ['alasan', 'Alasan dan berkas yang perlu diperbaiki', 'textarea']], 'Catatan keputusan menjadi bagian dari riwayat pengajuan.'),
        'A3.5' => interface_view_form($interface, [['judul', 'Judul dokumen', 'text'], ['konten_html', 'Isi draft surat', 'textarea'], ['catatan', 'Catatan untuk Kepala Desa', 'textarea']], 'Draft surat harus ditinjau sebelum diteruskan untuk tanda tangan.'),
        'A3.6' => interface_view_table($interface, interface_rows($id, $query), $query, 'Master jenis surat belum diisi.'),
        'A3.7' => interface_view_form($interface, [['kode', 'Kode layanan', 'text'], ['nama', 'Nama jenis surat', 'text'], ['kategori', 'Kategori', 'select', ['umum', 'nikah', 'pindah']], ['sla_hari', 'Target penyelesaian (hari)', 'number'], ['deskripsi', 'Deskripsi dan persyaratan', 'textarea']], 'Jenis surat aktif akan tersedia pada katalog layanan warga.'),
        'A3.8' => interface_view_form($interface, [['nama_template', 'Nama template', 'text'], ['jenis_surat', 'Jenis surat', 'select', []], ['konten_html', 'Isi template dengan variabel surat', 'textarea']], 'Gunakan variabel data yang disediakan sistem dan simpan versi template.'),
        'A3.9' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada data pelayanan untuk periode ini.'),
        'A3.10' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada surat keluar yang terdaftar.'),
        default => throw new RuntimeException('Interface bukan milik Anggota 3.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};