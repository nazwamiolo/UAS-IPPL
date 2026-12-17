<?php
/**
 * Konfigurasi koneksi database MySQL.
 *
 * Nilai bawaan sesuai Laragon (host 127.0.0.1, user root, tanpa password).
 * Nilai dapat diganti lewat environment variable tanpa mengubah kode.
 */

declare(strict_types=1);

return [
    'host'     => getenv('BBM_DB_HOST') ?: '127.0.0.1',
    'port'     => getenv('BBM_DB_PORT') ?: '3306',
    'database' => getenv('BBM_DB_NAME') ?: 'estimasi_biaya_bbm',
    'username' => getenv('BBM_DB_USER') ?: 'root',
    'password' => getenv('BBM_DB_PASS') !== false ? (string) getenv('BBM_DB_PASS') : '',
    'charset'  => 'utf8mb4',
];
