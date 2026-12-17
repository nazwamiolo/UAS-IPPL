<?php
/**
 * Detail riwayat perhitungan.
 *
 * Bagian Read (detail), Update (ubah nama kendaraan), dan Delete (hapus)
 * dari CRUD riwayat.
 */

declare(strict_types=1);

require_once __DIR__ . '/lib/functions.php';

$id = ambil_id($_GET['id'] ?? null);
if ($id === null) {
    set_flash('error', 'ID riwayat tidak valid.');
    alihkan('riwayat.php');
}

$row     = null;
$dbError = '';

try {
    $row = riwayat_cari($id);
} catch (Throwable $exception) {
    $dbError = 'Detail riwayat belum dapat dimuat karena database tidak terhubung. Periksa kembali koneksi MySQL Anda.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('error', 'Sesi formulir tidak valid atau sudah berakhir. Silakan coba lagi.');
        alihkan('riwayat_detail.php?id=' . $id);
    }

    if ($row === null) {
        set_flash('error', $dbError !== '' ? $dbError : 'Riwayat tidak ditemukan atau sudah dihapus.');
        alihkan('riwayat.php');
    }

    $action = input_post('action');

    try {
        if ($action === 'perbarui_nama') {
            $validasi = validasi_nama_kendaraan(input_post('name'));

            if ($validasi['error'] !== null) {
                set_flash('error', $validasi['error']);
            } elseif ($validasi['value'] === (string) $row['nama_kendaraan']) {
                set_flash('info', 'Nama kendaraan tidak berubah.');
            } elseif (riwayat_perbarui_nama($id, $validasi['value'])) {
                set_flash('success', 'Nama kendaraan berhasil diperbarui.');
            } else {
                set_flash('error', 'Riwayat tidak ditemukan atau sudah dihapus.');
            }
        } elseif ($action === 'hapus') {
            if (riwayat_hapus($id)) {
                set_flash('success', 'Riwayat berhasil dihapus.');
                alihkan('riwayat.php');
            }
            set_flash('error', 'Riwayat tidak ditemukan atau sudah dihapus.');
        } else {
            set_flash('error', 'Aksi tidak dikenal.');
        }
    } catch (Throwable $exception) {
        set_flash('error', 'Perubahan belum dapat disimpan karena database tidak terhubung. Periksa kembali koneksi MySQL Anda.');
    }

    alihkan('riwayat_detail.php?id=' . $id);
}

$pageTitle  = $row !== null ? 'Detail Riwayat #' . $id . ' — Estimasi Biaya BBM' : 'Riwayat Tidak Ditemukan — Estimasi Biaya BBM';
$activePage = 'riwayat';
require __DIR__ . '/partials/header.php';
?>

<section class="page-hero">
    <div class="container page-hero-inner">
        <p class="eyebrow">Detail Riwayat</p>
        <h1><?= $row !== null ? e((string) $row['nama_kendaraan']) : 'Riwayat Tidak Ditemukan' ?></h1>
        <p class="hero-text">
            <?php if ($row !== null): ?>
                Perhitungan #<?= $id ?> · disimpan <?= e(format_tanggal((string) $row['dibuat_pada'])) ?>
            <?php else: ?>
                Data yang Anda cari tidak tersedia.
            <?php endif; ?>
        </p>
    </div>
</section>

<div class="container content">
    <?php if ($row === null): ?>
        <section class="card">
            <div class="empty-state">
                <span class="empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 8v4"/>
                        <path d="M12 16h.01"/>
                    </svg>
                </span>
                <h3>Riwayat tidak ditemukan</h3>
                <p><?= e($dbError !== '' ? $dbError : 'Riwayat mungkin sudah dihapus atau ID tidak sesuai.') ?></p>
                <a class="btn btn-primary" href="riwayat.php">Kembali ke Riwayat</a>
            </div>
        </section>
    <?php else: ?>
        <?php
        $trip          = (string) $row['jenis_perjalanan'];
        $jarakAwal     = (float) $row['jarak_awal'];
        $jarakTotal    = (float) $row['jarak_total'];
        $konsumsi      = (float) $row['konsumsi_bbm'];
        $harga         = (float) $row['harga_bbm'];
        $kebutuhan     = (float) $row['kebutuhan_bbm'];
        $biaya         = (float) $row['total_biaya'];
        $langkahJarak  = $trip === 'pulang'
            ? format_desimal($jarakAwal) . ' km × 2 = ' . format_desimal($jarakTotal) . ' km'
            : format_desimal($jarakAwal) . ' km';
        ?>

        <section class="card result-card detail-card" aria-labelledby="judul-detail">
            <div class="result-head">
                <div class="result-title">
                    <span class="result-check" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m20 6-11 11-5-5"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="judul-detail">Rincian Perhitungan</h2>
                        <p class="muted">Data lengkap yang tersimpan di database.</p>
                    </div>
                </div>
                <span class="badge">#<?= $id ?></span>
            </div>

            <div class="result-hero">
                <span class="result-hero-label">Total Estimasi Biaya BBM</span>
                <strong class="result-hero-value"><?= format_rupiah($biaya) ?></strong>
                <span class="result-hero-sub">
                    Kebutuhan bahan bakar ± <strong><?= format_liter($kebutuhan) ?> liter</strong>
                </span>
            </div>

            <dl class="result-grid">
                <div class="result-item">
                    <dt>Nama Kendaraan</dt>
                    <dd><?= e((string) $row['nama_kendaraan']) ?></dd>
                </div>
                <div class="result-item">
                    <dt>Jenis Kendaraan</dt>
                    <dd><?= e((string) $row['jenis_kendaraan']) ?></dd>
                </div>
                <div class="result-item">
                    <dt>Jarak Perjalanan Awal</dt>
                    <dd><?= format_desimal($jarakAwal) ?> km</dd>
                </div>
                <div class="result-item">
                    <dt>Jenis Perjalanan</dt>
                    <dd><?= e(label_perjalanan($trip)) ?></dd>
                </div>
                <div class="result-item">
                    <dt>Jarak Total</dt>
                    <dd><?= format_desimal($jarakTotal) ?> km</dd>
                </div>
                <div class="result-item">
                    <dt>Konsumsi BBM</dt>
                    <dd><?= format_desimal($konsumsi) ?> km/liter</dd>
                </div>
                <div class="result-item">
                    <dt>Harga BBM per Liter</dt>
                    <dd><?= format_rupiah($harga) ?></dd>
                </div>
                <div class="result-item">
                    <dt>Estimasi Kebutuhan BBM</dt>
                    <dd><?= format_liter($kebutuhan) ?> liter</dd>
                </div>
                <div class="result-item result-item-total">
                    <dt>Total Estimasi Biaya</dt>
                    <dd><?= format_rupiah($biaya) ?></dd>
                </div>
                <div class="result-item">
                    <dt>Terakhir Diperbarui</dt>
                    <dd>
                        <?= !empty($row['diperbarui_pada'])
                            ? e(format_tanggal((string) $row['diperbarui_pada']))
                            : 'Belum pernah diubah' ?>
                    </dd>
                </div>
            </dl>

            <div class="formula-box">
                <h3>Langkah Perhitungan</h3>
                <ol>
                    <li><span>Jarak total</span><code><?= e($langkahJarak) ?></code></li>
                    <li><span>Kebutuhan BBM</span><code><?= format_desimal($jarakTotal) ?> km ÷ <?= format_desimal($konsumsi) ?> km/liter = <?= format_liter($kebutuhan) ?> liter</code></li>
                    <li><span>Total biaya</span><code><?= format_liter($kebutuhan) ?> liter × <?= format_rupiah($harga) ?> = <?= format_rupiah($biaya) ?></code></li>
                </ol>
                <p class="hint">Nilai liter ditampilkan maksimal 2 desimal. Total biaya dihitung dari nilai liter penuh sebelum pembulatan tampilan.</p>
            </div>
        </section>

        <div class="detail-actions">
            <section class="card" aria-labelledby="judul-ubah-nama">
                <h2 id="judul-ubah-nama" class="card-title-sm">Ubah Nama Kendaraan</h2>
                <p class="muted card-desc">Perbarui nama kendaraan pada riwayat ini. Data perhitungan lain tidak berubah.</p>
                <form method="post" action="riwayat_detail.php?id=<?= $id ?>" class="stack-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="perbarui_nama">
                    <div class="field">
                        <label for="name">Nama Kendaraan</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            maxlength="<?= BBM_NAMA_MAKS ?>"
                            value="<?= e((string) $row['nama_kendaraan']) ?>"
                            required
                        >
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/>
                            <path d="M17 21v-8H7v8"/>
                            <path d="M7 3v5h8"/>
                        </svg>
                        Simpan Perubahan
                    </button>
                </form>
            </section>

            <section class="card danger-card" aria-labelledby="judul-hapus">
                <h2 id="judul-hapus" class="card-title-sm">Hapus Riwayat</h2>
                <p class="muted card-desc">Riwayat ini akan dihapus permanen dari database dan tidak dapat dikembalikan.</p>
                <div class="actions">
                    <form method="post" action="riwayat_detail.php?id=<?= $id ?>" data-confirm="Hapus riwayat &quot;<?= e((string) $row['nama_kendaraan']) ?>&quot;? Tindakan ini tidak dapat dibatalkan.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="hapus">
                        <button type="submit" class="btn btn-danger">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 6h18"/>
                                <path d="M8 6V4h8v2"/>
                                <path d="M19 6l-1 14H6L5 6"/>
                                <path d="M10 11v5M14 11v5"/>
                            </svg>
                            Hapus Riwayat
                        </button>
                    </form>
                    <a class="btn btn-ghost" href="riwayat.php">Kembali ke Riwayat</a>
                </div>
            </section>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
