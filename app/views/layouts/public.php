<?php
// Layout halaman publik (Beranda, Pusat Bantuan, Verifikasi Surat, Syarat & Kebijakan Privasi).
declare(strict_types=1);

$destinations = [
    'warga' => 'dashboard',
    'operator_surat' => 'operator',
    'pengelola_bansos' => 'pengelola',
    'kepala_desa' => 'kades',
    'super_admin' => 'admin',
];
$workspacePath = $user ? ($destinations[$user['role_kode'] ?? ''] ?? 'dashboard') : 'login';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $pageTitle ?> · <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
</head>
<body>
  <div class="site">
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <header class="public-header">
      <a class="brand" href="<?= e(url()) ?>">
        <img class="brand__logo" src="<?= e(url('img/logo.svg')) ?>" alt="">
        <span><b>DESA SUKAMAJU</b><small>PORTAL PELAYANAN DIGITAL</small></span>
      </a>

      <nav class="public-nav" aria-label="Navigasi utama">
        <a href="<?= e(url()) ?>">Beranda</a>
        <a href="<?= e(url('bantuan')) ?>">Pusat bantuan</a>
        <a href="<?= e(url('verifikasi')) ?>">Verifikasi surat</a>
        <a href="<?= e(url('syarat-ketentuan')) ?>">Syarat &amp; Kebijakan</a>
      </nav>

      <?php if ($user): ?>
        <a class="header-login" href="<?= e(url($workspacePath)) ?>">Kembali ke ruang kerja <span aria-hidden="true">→</span></a>
      <?php else: ?>
        <a class="header-login" href="<?= e(url('login')) ?>">Masuk <span aria-hidden="true">→</span></a>
      <?php endif; ?>
    </header>

    <main class="public-main" id="main-content">
      <?= $contentHtml ?>
    </main>

    <footer class="public-footer">
      <a class="brand brand--footer" href="<?= e(url()) ?>">
        <img class="brand__logo" src="<?= e(url('img/logo.svg')) ?>" alt="">
        <span><b>DESA SUKAMAJU</b><small>KABUPATEN NUSANTARA</small></span>
      </a>
      <span>© <?= date('Y') ?> Pemerintah Desa Sukamaju · Portal Pelayanan Digital</span>
      <span><a href="<?= e(url('syarat-ketentuan')) ?>">Syarat &amp; Kebijakan Privasi</a> · <a href="<?= e(url('bantuan')) ?>">Pusat Bantuan</a></span>
    </footer>
  </div>

  <script src="<?= e(url('js/app.js')) ?>" defer></script>
</body>
</html>