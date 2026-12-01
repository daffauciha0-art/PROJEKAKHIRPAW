<?php
// Layout bersama seluruh anggota (A1-A6).
// Berkas ini membungkus halaman workspace untuk semua role setelah proses autentikasi.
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
<body class="site site--app">
    <a class="skip-link" href="#main-content">Lewati ke konten</a>
    <main id="main-content"><?= $contentHtml ?></main>
</body>
</html>