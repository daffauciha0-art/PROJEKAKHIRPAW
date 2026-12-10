<?php
// Anggota 1 mengerjakan layout publik A1.1, A1.9, dan A1.10.
// Layout ini menyediakan kepala halaman, navigasi publik, isi utama, dan footer portal.
declare(strict_types=1); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f6f2">
    <title><?= $pageTitle ?> · Sukamaju Digital</title>
    <link rel="icon" href="<?= e(url('favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
    <script src="<?= e(url('js/app.js')) ?>" defer></script>
</head>
<body class="site site--public">
    <a class="skip-link" href="#main-content">Lewati ke konten</a>
    <?php
    $roleHome = match ((string) ($user['role_kode'] ?? '')) {
        'warga' => 'dashboard',
        'operator_surat' => 'operator',
        'pengelola_bansos' => 'pengelola',
        'kepala_desa' => 'kades',
        'super_admin' => 'admin',
        default => null,
    };
    ?>
    <header class="public-header">
        <a class="brand" href="<?= e(url()) ?>"><img class="brand__logo" src="<?= e(url('img/logo.svg')) ?>" alt=""><span><b>DESA SUKAMAJU</b><small>PORTAL PELAYANAN DIGITAL</small></span></a>
        <nav class="public-nav" aria-label="Navigasi utama"><a href="<?= e(url()) ?>">Beranda</a><a href="<?= e(url('bantuan')) ?>">Pusat bantuan</a><a href="<?= e(url('verifikasi')) ?>">Verifikasi surat</a></nav>
        <?php if ($roleHome !== null): ?>
            <a class="header-login" href="<?= e(url($roleHome)) ?>">Kembali ke ruang kerja <span aria-hidden="true">→</span></a>
        <?php else: ?>
            <a class="header-login" href="<?= e(url('login')) ?>">Masuk <span aria-hidden="true">→</span></a>
        <?php endif; ?>
    </header>
    <main id="main-content" class="public-main"><?= $contentHtml ?></main>
    <footer class="public-footer"><a class="brand brand--footer" href="<?= e(url()) ?>"><img class="brand__logo" src="<?= e(url('img/logo.svg')) ?>" alt=""><span><b>DESA SUKAMAJU</b><small>MELAYANI DENGAN HATI</small></span></a><span>© 2026 Pemerintah Desa Sukamaju</span><a href="<?= e(url('bantuan')) ?>">Bantuan & kontak</a></footer>
</body>
</html>