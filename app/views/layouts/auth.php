<?php
// Anggota 1 mengerjakan layout autentikasi untuk A1.2 sampai A1.5.
// Layout ini menampilkan halaman login, registrasi, OTP, dan pemulihan akun.
declare(strict_types=1); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f6f2">
    <title><?= $pageTitle ?> · Sukamaju Digital</title>
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
    <script src="<?= e(url('js/app.js')) ?>" defer></script>
</head>
<body class="site site--auth">
    <a class="skip-link" href="#main-content">Lewati ke konten</a>
    <main id="main-content" class="auth-main"><?= $contentHtml ?></main>
    <footer class="auth-footer"><span>© 2026 Pemerintah Desa Sukamaju</span><span>Privasi & keamanan data warga</span></footer>
</body>
</html>