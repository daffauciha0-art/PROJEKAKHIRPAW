<?php
// Anggota 5 mengerjakan interface A5.1 sampai A5.10.
// Renderer ini menyusun keputusan Kepala Desa, persetujuan surat/SK, tanda tangan, dan ringkasan eksekutif.
declare(strict_types=1);

return static function (array $interface, array $catalog, ?array $user): string {
    $id = (string) $interface['id'];
    $query = trim((string) \App\Core\Request::query('q', ''));
    $body = match ($id) {
        'A5.1' => interface_view_dashboard($interface, $catalog, [['Surat menunggu persetujuan', '0', 'Periksa dokumen final'], ['SK bantuan', '0', 'Menunggu keputusan'], ['Ditandatangani', '0', 'Periode berjalan'], ['Layanan selesai', '0', 'Ringkasan periode']]),
        'A5.2' => interface_view_table($interface, interface_rows($id, $query), $query, 'Tidak ada surat yang menunggu persetujuan.'),
        'A5.3' => interface_view_form($interface, [['nomor_surat', 'Nomor surat', 'text'], ['pratinjau', 'Pratinjau dan pemeriksaan dokumen', 'textarea'], ['passphrase', 'Passphrase tanda tangan', 'password']], 'Tanda tangan hanya dapat dilakukan setelah dokumen diverifikasi.'),
        'A5.4' => interface_view_table($interface, interface_rows($id, $query), $query, 'Tidak ada usulan bantuan yang menunggu persetujuan.'),
        'A5.5' => interface_view_detail($interface, 'Pilih usulan SK untuk meninjau daftar calon penerima dan hasil penilaian.'),
        'A5.6' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada dokumen bertanda tangan.'),
        'A5.7' => interface_view_form($interface, [['verify_token', 'Kode verifikasi dokumen', 'text']], 'Halaman pemeriksaan publik hanya menampilkan data keaslian yang tidak sensitif.'),
        'A5.8' => interface_view_table($interface, interface_rows($id, $query), $query, 'Data analitik belum tersedia.'),
        'A5.9' => interface_view_table($interface, interface_rows($id, $query), $query, 'Data sebaran penerima belum tersedia.'),
        'A5.10' => interface_view_table($interface, interface_rows($id, $query), $query, 'Laporan belum dibuat untuk periode ini.'),
        default => throw new RuntimeException('Interface bukan milik Anggota 5.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};