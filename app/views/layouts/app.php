<?php
// Layout utama ruang kerja (Dashboard & Modul Warga, Operator, Pengelola Bansos, Kepala Desa, Super Admin).
declare(strict_types=1);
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
  <?= $contentHtml ?>
  <script src="<?= e(url('js/app.js')) ?>" defer></script>
</body>
</html>