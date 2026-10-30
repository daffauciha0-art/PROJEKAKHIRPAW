<?php
declare(strict_types=1);

return static function (array $interface, array $catalog, ?array $user): string {
    $id = (string) $interface['id'];
    $query = trim((string) \App\Core\Request::query('q', ''));
    $body = match ($id) {
        'A2.1' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada jenis surat yang aktif.'),
        'A2.2' => interface_view_form($interface, [['jenis_surat_id', 'Jenis surat', 'select', ['Surat Keterangan Domisili', 'Surat Keterangan Usaha', 'Surat Keterangan Tidak Mampu']], ['subjek', 'Nama warga dalam surat', 'text'], ['keperluan', 'Keperluan surat', 'textarea']], 'Pilih jenis surat dan lengkapi tujuan pengajuan.'),
        'A2.3' => interface_view_form($interface, [['jenis_pengajuan', 'Jenis pengajuan', 'select', ['Surat pengantar nikah', 'Surat keterangan pindah']], ['nama_pasangan', 'Nama pasangan atau kepala keluarga tujuan', 'text'], ['alamat_tujuan', 'Alamat tujuan', 'textarea'], ['catatan', 'Catatan pemohon', 'textarea']], 'Form khusus meminta data pasangan atau alamat tujuan sesuai jenis layanan.'),
        'A2.4' => interface_view_form($interface, [['berkas', 'Berkas persyaratan (PDF/JPG/PNG)', 'file'], ['catatan', 'Catatan untuk petugas', 'textarea']], 'Unggah berkas sesuai persyaratan dan batas ukuran yang ditetapkan.'),
        'A2.5' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada program bantuan yang dibuka.'),
        'A2.6' => interface_view_form($interface, [['program_id', 'Program bantuan', 'select', []], ['jumlah_tanggungan', 'Jumlah anggota keluarga', 'number'], ['penghasilan', 'Penghasilan keluarga per bulan', 'number'], ['kondisi_rumah', 'Kondisi rumah', 'textarea'], ['alasan', 'Alasan pengajuan', 'textarea']], 'Satu keluarga hanya dapat mengajukan satu kali untuk setiap program.'),
        'A2.7' => interface_view_table($interface, interface_rows($id, $query), $query, 'Belum ada pengajuan pada akun ini.'),
        'A2.8' => interface_view_detail($interface, 'Pilih pengajuan surat untuk melihat tahapan dan catatan petugas.'),
        'A2.9' => interface_view_detail($interface, 'Pilih pendaftaran bantuan untuk melihat status verifikasi, survey, dan penilaian.'),
        'A2.10' => interface_view_detail($interface, 'Dokumen digital tersedia setelah surat disetujui dan ditandatangani.'),
        default => throw new RuntimeException('Interface bukan milik Anggota 2.'),
    };

    return interface_view_page($interface, $catalog, $user, $body);
};