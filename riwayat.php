<?php
/**
 * Fitur 2 - Riwayat Perhitungan BBM
 *
 * Menampilkan daftar riwayat, serta menangani hapus satu data dan hapus semua.
 * Detail dan ubah nama kendaraan ada di riwayat_detail.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/lib/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('error', 'Sesi formulir tidak valid atau sudah berakhir. Silakan coba lagi.');
        alihkan('riwayat.php');
    }

    $action = input_post('action');

    try {
        if ($action === 'hapus') {
            $id = ambil_id(input_post('id'));
            if ($id === null) {
                set_flash('error', 'Data riwayat tidak ditemukan.');
            } elseif (riwayat_hapus($id)) {
                set_flash('success', 'Riwayat berhasil dihapus.');
            } else {
                set_flash('error', 'Riwayat tidak ditemukan atau sudah dihapus.');
            }
        } elseif ($action === 'hapus_semua') {
            $jumlah = riwayat_hapus_semua();
            if ($jumlah > 0) {
                set_flash('success', $jumlah . ' riwayat berhasil dihapus.');
            } else {
                set_flash('info', 'Belum ada riwayat yang perlu dihapus.');
            }
        } else {
            set_flash('error', 'Aksi tidak dikenal.');
        }
    } catch (Throwable $exception) {
        set_flash('error', 'Riwayat belum dapat diproses karena database tidak terhubung. Periksa kembali koneksi MySQL Anda.');
    }

    alihkan('riwayat.php');
}

$rows    = [];
$dbError = '';

try {
    $rows = riwayat_semua();
} catch (Throwable $exception) {
    $dbError = 'Daftar riwayat belum dapat dimuat karena database tidak terhubung. Periksa kembali koneksi MySQL Anda.';
}

$totalBiaya = array_sum(array_map(
    static fn (array $row): float => (float) $row['total_biaya'],
    $rows
));

$pageTitle  = 'Riwayat Perhitungan — Estimasi Biaya BBM';
$activePage = 'riwayat';
require __DIR__ . '/partials/header.php';
?>

<section class="page-hero">
    <div class="container page-hero-inner">
        <p class="eyebrow">Riwayat</p>
        <h1>Riwayat Perhitungan BBM</h1>
        <p class="hero-text">Semua hasil kalkulator yang Anda simpan tersimpan di database MySQL.</p>
    </div>
</section>

<div class="container content">
    <?php if ($dbError !== ''): ?>
        <?= render_alert('error', $dbError) ?>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-label">Jumlah Riwayat</span>
            <strong class="stat-value"><?= count($rows) ?></strong>
            <span class="stat-sub">perhitungan tersimpan</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Total Estimasi Biaya</span>
            <strong class="stat-value stat-value-sm"><?= format_rupiah($totalBiaya) ?></strong>
            <span class="stat-sub">dari seluruh riwayat</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Riwayat Terakhir</span>
            <strong class="stat-value stat-value-sm">
                <?= $rows !== [] ? e(format_tanggal((string) $rows[0]['dibuat_pada'])) : '—' ?>
            </strong>
            <span class="stat-sub">waktu perhitungan terbaru</span>
        </div>
    </div>

    <section class="card" aria-labelledby="judul-daftar-riwayat">
        <div class="card-head">
            <div>
                <h2 id="judul-daftar-riwayat">Daftar Riwayat</h2>
                <p class="muted">Pilih <strong>Detail</strong> untuk melihat rincian, atau <strong>Hapus</strong> untuk membuang riwayat.</p>
            </div>
            <div class="head-actions">
                <a class="btn btn-primary btn-sm" href="index.php#kalkulator">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14"/>
                        <path d="M5 12h14"/>
                    </svg>
                    Hitung Baru
                </a>
            </div>
        </div>

        <?php if ($rows === []): ?>
            <div class="empty-state">
                <span class="empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 12a9 9 0 1 0 3-6.7"/>
                        <path d="M3 4v5h5"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
                <h3>Belum ada riwayat</h3>
                <p>Hitung estimasi biaya BBM di kalkulator, lalu tekan <strong>Simpan ke Riwayat</strong>.</p>
                <a class="btn btn-primary" href="index.php#kalkulator">Buka Kalkulator</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th scope="col">Nama Kendaraan</th>
                            <th scope="col">Jarak</th>
                            <th scope="col">Harga BBM</th>
                            <th scope="col">Konsumsi</th>
                            <th scope="col">Kebutuhan BBM</th>
                            <th scope="col">Total Biaya</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $id       = (int) $row['id'];
                            $trip     = (string) $row['jenis_perjalanan'];
                            $nama     = (string) $row['nama_kendaraan'];
                            ?>
                            <tr>
                                <td data-label="Nama Kendaraan">
                                    <strong><?= e($nama) ?></strong>
                                    <span class="cell-sub"><?= e((string) $row['jenis_kendaraan']) ?> · #<?= $id ?></span>
                                </td>
                                <td data-label="Jarak">
                                    <strong><?= format_desimal((float) $row['jarak_awal']) ?> km</strong>
                                    <span class="cell-sub">
                                        <?= e(label_perjalanan($trip)) ?> · total <?= format_desimal((float) $row['jarak_total']) ?> km
                                    </span>
                                </td>
                                <td data-label="Harga BBM"><?= format_rupiah((float) $row['harga_bbm']) ?>/L</td>
                                <td data-label="Konsumsi"><?= format_desimal((float) $row['konsumsi_bbm']) ?> km/L</td>
                                <td data-label="Kebutuhan BBM"><?= format_liter((float) $row['kebutuhan_bbm']) ?> liter</td>
                                <td data-label="Total Biaya"><strong class="text-emerald"><?= format_rupiah((float) $row['total_biaya']) ?></strong></td>
                                <td data-label="Tanggal"><?= e(format_tanggal((string) $row['dibuat_pada'])) ?></td>
                                <td data-label="Aksi">
                                    <div class="row-actions">
                                        <a class="btn btn-ghost btn-xs" href="riwayat_detail.php?id=<?= $id ?>">Detail</a>
                                        <form method="post" action="riwayat.php" class="inline-form" data-confirm="Hapus riwayat &quot;<?= e($nama) ?>&quot;? Tindakan ini tidak dapat dibatalkan.">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="hapus">
                                            <input type="hidden" name="id" value="<?= $id ?>">
                                            <button type="submit" class="btn btn-danger-ghost btn-xs">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="danger-zone">
                <div>
                    <strong>Hapus semua riwayat</strong>
                    <p class="muted">Seluruh data riwayat di database akan dihapus permanen.</p>
                </div>
                <form method="post" action="riwayat.php" data-confirm="Hapus SEMUA riwayat perhitungan? Tindakan ini tidak dapat dibatalkan.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="hapus_semua">
                    <button type="submit" class="btn btn-danger-ghost">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 6h18"/>
                            <path d="M8 6V4h8v2"/>
                            <path d="M19 6l-1 14H6L5 6"/>
                            <path d="M10 11v5M14 11v5"/>
                        </svg>
                        Hapus Semua
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
