<?php
// Anggota 4 mengerjakan interface A4.1 sampai A4.10.
// Renderer ini menyusun alur pengelolaan program bansos, verifikasi, survey, penilaian, dan penyaluran.
declare(strict_types=1);

return static function (array $interface, array $catalog, ?array $user): string {
    $id = (string) $interface['id'];
    $query = trim((string) \App\Core\Request::query('q', ''));
    $body = match ($id) {
        'A4.1' => interface_view_dashboard($interface, $catalog, interface_benefit_metrics()),
        'A4.2' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada pendaftar bantuan.'),
        'A4.3' => interface_view_detail($interface, 'Pilih pendaftar untuk meninjau data keluarga dan berkas persyaratan.'),
        'A4.4' => interface_view_form($interface, [['program', 'Program bantuan', 'select', []], ['opsi_kriteria', 'Hasil tiap kriteria', 'textarea'], ['catatan', 'Catatan penilaian', 'textarea']], 'Skor akhir harus dihitung server dari bobot dan pilihan kriteria.'),
        'A4.5' => interface_view_form($interface, [['jadwal_at', 'Jadwal survey', 'datetime-local'], ['kondisi_rumah', 'Kondisi rumah', 'select', ['permanen', 'semi_permanen', 'tidak_permanen']], ['hasil', 'Hasil kunjungan', 'textarea'], ['rekomendasi', 'Rekomendasi', 'select', ['layak', 'tidak_layak', 'perlu_kaji_ulang']]], 'Hasil survey dicatat bersama petugas dan waktu kunjungan.'),
        'A4.6' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada program bantuan.'),
        'A4.7' => interface_view_form($interface, [['kode', 'Kode program', 'text'], ['nama', 'Nama program', 'text'], ['kuota', 'Kuota penerima', 'number'], ['buka_at', 'Mulai pendaftaran', 'datetime-local'], ['tutup_at', 'Akhir pendaftaran', 'datetime-local'], ['kriteria', 'Kriteria dan bobot', 'textarea']], 'Total bobot kriteria harus 100 sebelum program dibuka.'),
        'A4.8' => interface_view_table($interface, interface_rows($id, $query), $query, 'Ranking tersedia setelah penilaian difinalkan.'),
        'A4.9' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada sanggahan yang masuk.'),
        'A4.10' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada data penyaluran.'),
        default => throw new RuntimeException('Interface bukan milik Anggota 4.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};

function interface_benefit_metrics(): array
{
    try {
        $counts = \App\Core\Database::fetch(
            "SELECT SUM(p.status IN ('diajukan','verifikasi_berkas')) AS pendaftar_baru, SUM(p.status = 'survey') AS perlu_survey, SUM(p.status = 'penilaian') AS penilaian_final, (SELECT COUNT(*) FROM program_bansos WHERE status = 'dibuka' AND deleted_at IS NULL AND buka_at <= NOW() AND tutup_at >= NOW()) AS program_aktif FROM pendaftaran_bansos p"
        ) ?? [];
        return [
            ['Pendaftar baru', (string) (int) ($counts['pendaftar_baru'] ?? 0), 'Menunggu pemeriksaan berkas'],
            ['Perlu survey', (string) (int) ($counts['perlu_survey'] ?? 0), 'Kunjungan lapangan'],
            ['Penilaian final', (string) (int) ($counts['penilaian_final'] ?? 0), 'Siap dirangking'],
            ['Program aktif', (string) (int) ($counts['program_aktif'] ?? 0), 'Pendaftaran dibuka'],
        ];
    } catch (\Throwable) {
        return [
            ['Pendaftar baru', '—', 'Data belum dapat dimuat'],
            ['Perlu survey', '—', 'Data belum dapat dimuat'],
            ['Penilaian final', '—', 'Data belum dapat dimuat'],
            ['Program aktif', '—', 'Data belum dapat dimuat'],
        ];
    }
}