<?php
// Pembagian katalog interface:
// Anggota 1 mengerjakan A1.*, Anggota 2 mengerjakan A2.*, Anggota 3 mengerjakan A3.*,
// Anggota 4 mengerjakan A4.*, Anggota 5 mengerjakan A5.*, dan Anggota 6 mengerjakan A6.*.
// Berkas ini menggabungkan katalog kemudian memvalidasi agar ID interface tidak ada duplikat.
declare(strict_types=1);

$catalog = [];
for ($member = 1; $member <= 6; $member++) {
    $memberCatalog = require __DIR__ . '/interfaces/anggota_' . $member . '.php';
    foreach ($memberCatalog as $id => $interface) {
        if (isset($catalog[$id])) {
            throw new LogicException('ID interface duplikat: ' . $id);
        }
        $catalog[$id] = $interface;
    }
}

return $catalog;