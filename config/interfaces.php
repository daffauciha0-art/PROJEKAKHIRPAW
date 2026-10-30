<?php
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