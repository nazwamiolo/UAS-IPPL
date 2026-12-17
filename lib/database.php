<?php
/**
 * Koneksi PDO MySQL dan operasi CRUD tabel riwayat_perhitungan.
 */

declare(strict_types=1);

/**
 * Koneksi database bersama (satu koneksi per request).
 * Database dan tabel dibuat otomatis bila belum tersedia.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require __DIR__ . '/../config/database.php';

    if (!preg_match('/^[A-Za-z0-9_]+$/', $config['database'])) {
        throw new RuntimeException('Nama database tidak valid.');
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $serverDsn = sprintf(
        'mysql:host=%s;port=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['charset']
    );

    $server = new PDO($serverDsn, $config['username'], $config['password'], $options);
    $server->exec(
        'CREATE DATABASE IF NOT EXISTS `' . $config['database'] . '` '
        . 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['database'],
        $config['charset']
    );

    $pdo = new PDO($dsn, $config['username'], $config['password'], $options);
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS riwayat_perhitungan (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            nama_kendaraan VARCHAR(60) NOT NULL,
            kode_kendaraan VARCHAR(20) NOT NULL,
            jenis_kendaraan VARCHAR(100) NOT NULL,
            jarak_awal DECIMAL(10,2) NOT NULL,
            jenis_perjalanan ENUM('sekali', 'pulang') NOT NULL,
            jarak_total DECIMAL(12,2) NOT NULL,
            konsumsi_bbm DECIMAL(10,2) NOT NULL,
            harga_bbm DECIMAL(14,2) NOT NULL,
            kebutuhan_bbm DECIMAL(12,4) NOT NULL,
            total_biaya DECIMAL(16,2) NOT NULL,
            dibuat_pada DATETIME NOT NULL,
            diperbarui_pada DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_riwayat_dibuat_pada (dibuat_pada)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    return $pdo;
}

/**
 * Semua riwayat, terbaru lebih dulu.
 *
 * @return array<int, array<string, mixed>>
 */
function riwayat_semua(): array
{
    $sql = 'SELECT id, nama_kendaraan, kode_kendaraan, jenis_kendaraan, jarak_awal,
                   jenis_perjalanan, jarak_total, konsumsi_bbm, harga_bbm,
                   kebutuhan_bbm, total_biaya, dibuat_pada, diperbarui_pada
            FROM riwayat_perhitungan
            ORDER BY dibuat_pada DESC, id DESC';

    return db()->query($sql)->fetchAll();
}

/**
 * Cari satu riwayat berdasarkan ID.
 *
 * @return array<string, mixed>|null
 */
function riwayat_cari(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT id, nama_kendaraan, kode_kendaraan, jenis_kendaraan, jarak_awal,
                jenis_perjalanan, jarak_total, konsumsi_bbm, harga_bbm,
                kebutuhan_bbm, total_biaya, dibuat_pada, diperbarui_pada
         FROM riwayat_perhitungan
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $id]);

    $row = $stmt->fetch();

    return $row === false ? null : $row;
}

/**
 * Simpan hasil perhitungan baru. Mengembalikan ID riwayat.
 *
 * @param array<string, mixed> $result Hasil dari hitung_perjalanan().
 */
function riwayat_simpan(array $result): int
{
    $stmt = db()->prepare(
        'INSERT INTO riwayat_perhitungan
            (nama_kendaraan, kode_kendaraan, jenis_kendaraan, jarak_awal,
             jenis_perjalanan, jarak_total, konsumsi_bbm, harga_bbm,
             kebutuhan_bbm, total_biaya, dibuat_pada)
         VALUES
            (:nama, :kode, :jenis, :jarak_awal,
             :perjalanan, :jarak_total, :konsumsi, :harga,
             :kebutuhan, :biaya, :dibuat)'
    );

    $stmt->execute([
        'nama'        => $result['name'],
        'kode'        => $result['vehicle_key'],
        'jenis'       => $result['vehicle_label'],
        'jarak_awal'  => $result['distance'],
        'perjalanan'  => $result['trip'],
        'jarak_total' => $result['total_distance'],
        'konsumsi'    => $result['consumption'],
        'harga'       => $result['price'],
        'kebutuhan'   => round($result['liters'], 4),
        'biaya'       => round($result['cost'], 2),
        'dibuat'      => date('Y-m-d H:i:s'),
    ]);

    return (int) db()->lastInsertId();
}

/**
 * Perbarui nama kendaraan pada satu riwayat (bagian Update dari CRUD).
 */
function riwayat_perbarui_nama(int $id, string $nama): bool
{
    $stmt = db()->prepare(
        'UPDATE riwayat_perhitungan
         SET nama_kendaraan = :nama, diperbarui_pada = :diperbarui
         WHERE id = :id'
    );
    $stmt->execute([
        'nama'       => $nama,
        'diperbarui' => date('Y-m-d H:i:s'),
        'id'         => $id,
    ]);

    return $stmt->rowCount() > 0;
}

/**
 * Hapus satu riwayat.
 */
function riwayat_hapus(int $id): bool
{
    $stmt = db()->prepare('DELETE FROM riwayat_perhitungan WHERE id = :id');
    $stmt->execute(['id' => $id]);

    return $stmt->rowCount() > 0;
}

/**
 * Hapus seluruh riwayat. Mengembalikan jumlah baris yang dihapus.
 */
function riwayat_hapus_semua(): int
{
    return (int) db()->exec('DELETE FROM riwayat_perhitungan');
}
