<?php
/**
 * Fitur 3 - Perbandingan Biaya BBM Dua Kendaraan
 *
 * Jarak perjalanan, jenis perjalanan, dan harga BBM dipakai bersama
 * (adil untuk kedua kendaraan). Konsumsi BBM masing-masing kendaraan dihitung
 * terpisah, lalu biaya dan selisihnya ditampilkan berdampingan.
 */

declare(strict_types=1);

require_once __DIR__ . '/lib/functions.php';

$form = [
    'name_a'        => '',
    'vehicle_a'     => 'matic',
    'consumption_a' => (string) BBM_VEHICLES['matic']['consumption'],
    'name_b'        => '',
    'vehicle_b'     => 'bebek',
    'consumption_b' => (string) BBM_VEHICLES['bebek']['consumption'],
    'distance'      => '',
    'trip'          => 'sekali',
    'price'         => '',
];

$errors    = [];
$formError = '';
$result    = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($form) as $key) {
        $form[$key] = input_post($key);
    }

    if (!csrf_valid()) {
        $formError = 'Sesi formulir tidak valid atau sudah berakhir. Muat ulang halaman lalu coba lagi.';
    }

    $vNamaA      = validasi_nama_kendaraan($form['name_a']);
    $vKendaraanA = validasi_jenis_kendaraan($form['vehicle_a']);
    $vKonsumsiA  = validasi_konsumsi($form['consumption_a']);
    $vNamaB      = validasi_nama_kendaraan($form['name_b']);
    $vKendaraanB = validasi_jenis_kendaraan($form['vehicle_b']);
    $vKonsumsiB  = validasi_konsumsi($form['consumption_b']);
    $vJarak      = validasi_jarak($form['distance']);
    $vPerjalanan = validasi_perjalanan($form['trip']);
    $vHarga      = validasi_harga($form['price']);

    $awalan = static fn (?string $pesan, string $label): ?string => $pesan === null ? null : $label . ': ' . $pesan;

    $errors = [
        'name_a'        => $awalan($vNamaA['error'], 'Kendaraan A'),
        'vehicle_a'     => $awalan($vKendaraanA['error'], 'Kendaraan A'),
        'consumption_a' => $awalan($vKonsumsiA['error'], 'Kendaraan A'),
        'name_b'        => $awalan($vNamaB['error'], 'Kendaraan B'),
        'vehicle_b'     => $awalan($vKendaraanB['error'], 'Kendaraan B'),
        'consumption_b' => $awalan($vKonsumsiB['error'], 'Kendaraan B'),
        'distance'      => $vJarak['error'],
        'trip'          => $vPerjalanan['error'],
        'price'         => $vHarga['error'],
    ];
    $errors = array_filter($errors, static fn (?string $pesan): bool => $pesan !== null);

    if ($errors === [] && $formError === '') {
        $hasilA = hitung_perjalanan([
            'name'        => $vNamaA['value'],
            'vehicle'     => $vKendaraanA['value'],
            'trip'        => $vPerjalanan['value'],
            'distance'    => $vJarak['value'],
            'consumption' => $vKonsumsiA['value'],
            'price'       => $vHarga['value'],
        ]);
        $hasilB = hitung_perjalanan([
            'name'        => $vNamaB['value'],
            'vehicle'     => $vKendaraanB['value'],
            'trip'        => $vPerjalanan['value'],
            'distance'    => $vJarak['value'],
            'consumption' => $vKonsumsiB['value'],
            'price'       => $vHarga['value'],
        ]);

        $biayaA = round($hasilA['cost']);
        $biayaB = round($hasilB['cost']);

        if ($biayaA === $biayaB) {
            $pemenang = 'sama';
            $selisih  = 0.0;
        } else {
            $pemenang = $biayaA < $biayaB ? 'a' : 'b';
            $selisih  = abs($biayaA - $biayaB);
        }

        $result = [
            'a'          => $hasilA,
            'b'          => $hasilB,
            'winner'     => $pemenang,
            'difference' => $selisih,
        ];
    }
}

/**
 * Cetak opsi jenis kendaraan untuk salah satu panel perbandingan.
 */
$cetakOpsiKendaraan = static function (string $terpilih): void {
    foreach (BBM_VEHICLES as $key => $vehicle) {
        $konsumsi = $vehicle['consumption'] !== null ? (string) $vehicle['consumption'] : '';
        echo '<option value="' . e($key) . '" data-consumption="' . e($konsumsi) . '"' . ($terpilih === $key ? ' selected' : '') . '>';
        echo e($vehicle['label']);
        echo $vehicle['consumption'] !== null ? ' (' . (int) $vehicle['consumption'] . ' km/liter)' : ' (isi manual)';
        echo '</option>';
    }
};

$pageTitle  = 'Bandingkan Kendaraan — Estimasi Biaya BBM';
$activePage = 'bandingkan';
require __DIR__ . '/partials/header.php';
?>

<section class="page-hero">
    <div class="container page-hero-inner">
        <p class="eyebrow">Perbandingan</p>
        <h1>Kendaraan Mana yang Lebih Hemat?</h1>
        <p class="hero-text">
            Bandingkan dua kendaraan untuk perjalanan yang sama. Jarak, jenis perjalanan,
            dan harga BBM dipakai bersama agar hasilnya adil.
        </p>
    </div>
</section>

<div class="container content">
    <section class="card" id="form-perbandingan" aria-labelledby="judul-form-banding">
        <div class="card-head">
            <div>
                <h2 id="judul-form-banding">Perbandingan Dua Kendaraan</h2>
                <p class="muted">Lengkapi data kedua kendaraan, lalu tekan <strong>Bandingkan Sekarang</strong>.</p>
            </div>
            <span class="badge">Perjalanan sama</span>
        </div>

        <?php if ($formError !== ''): ?>
            <?= render_alert('error', $formError) ?>
        <?php elseif ($errors !== []): ?>
            <div class="alert alert-error" role="alert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 8v4"/>
                    <path d="M12 16h.01"/>
                </svg>
                <span>Periksa kembali isian Anda. Perbandingan belum dapat dihitung.</span>
            </div>
        <?php endif; ?>

        <form id="compare-form" method="post" action="bandingkan.php#form-perbandingan" novalidate>
            <?= csrf_field() ?>

            <div class="alert alert-error js-form-alert" role="alert" hidden>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 8v4"/>
                    <path d="M12 16h.01"/>
                </svg>
                <span>Periksa kembali isian Anda. Perbandingan belum dapat dihitung.</span>
            </div>

            <!-- ---------- Data perjalanan yang sama ---------- -->
            <div class="shared-panel">
                <h3 class="panel-title">Perjalanan yang Sama</h3>
                <p class="muted panel-desc">Tiga data ini berlaku untuk Kendaraan A dan Kendaraan B.</p>

                <div class="grid-3">
                    <div class="field">
                        <label for="distance">Jarak Perjalanan (km)</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 19V5"/>
                                    <path d="M4 19h16"/>
                                    <path d="M8 19v-4"/>
                                    <path d="M12 19V9"/>
                                    <path d="M16 19v-6"/>
                                </svg>
                            </span>
                            <input
                                type="number"
                                id="distance"
                                name="distance"
                                placeholder="Contoh: 100"
                                min="1"
                                max="1000"
                                step="any"
                                inputmode="decimal"
                                value="<?= e($form['distance']) ?>"
                                required
                            >
                            <span class="input-suffix">km</span>
                        </div>
                        <p class="hint">Rentang 1–1.000 km.</p>
                        <?php if (isset($errors['distance'])): ?>
                            <p class="field-error" data-error-for="distance"><?= e($errors['distance']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="banding-trip-sekali">Jenis Perjalanan</label>
                        <div class="radio-group" role="radiogroup" aria-label="Jenis perjalanan">
                            <label class="radio-pill">
                                <input
                                    type="radio"
                                    id="banding-trip-sekali"
                                    name="trip"
                                    value="sekali"
                                    <?= $form['trip'] === 'sekali' ? 'checked' : '' ?>
                                >
                                <span>Sekali Jalan</span>
                            </label>
                            <label class="radio-pill">
                                <input
                                    type="radio"
                                    id="banding-trip-pulang"
                                    name="trip"
                                    value="pulang"
                                    <?= $form['trip'] === 'pulang' ? 'checked' : '' ?>
                                >
                                <span>Pulang-Pergi</span>
                            </label>
                        </div>
                        <?php if (isset($errors['trip'])): ?>
                            <p class="field-error" data-error-for="trip"><?= e($errors['trip']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="price">Harga BBM per Liter (Rp)</label>
                        <div class="input-wrap">
                            <span class="input-icon input-icon-text" aria-hidden="true">Rp</span>
                            <input
                                type="number"
                                id="price"
                                name="price"
                                placeholder="Contoh: 10000"
                                min="0"
                                step="any"
                                inputmode="decimal"
                                value="<?= e($form['price']) ?>"
                                required
                            >
                            <span class="input-suffix">/L</span>
                        </div>
                        <p class="hint" id="price-preview" aria-live="polite">Masukkan harga, misalnya 10000.</p>
                        <?php if (isset($errors['price'])): ?>
                            <p class="field-error" data-error-for="price"><?= e($errors['price']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ---------- Dua kendaraan ---------- -->
            <div class="compare-form-grid">
                <?php foreach (['a' => 'A', 'b' => 'B'] as $sisi => $huruf): ?>
                    <fieldset class="vehicle-panel">
                        <legend>
                            <span class="vehicle-letter"><?= $huruf ?></span>
                            Kendaraan <?= $huruf ?>
                        </legend>

                        <div class="field">
                            <label for="name_<?= $sisi ?>">Nama Kendaraan <?= $huruf ?></label>
                            <div class="input-wrap">
                                <span class="input-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 17h14l-1.2-5.2A2 2 0 0 0 15.85 10H8.15a2 2 0 0 0-1.95 1.8L5 17Z"/>
                                        <path d="M4 17v2h3v-2M17 17v2h3v-2"/>
                                        <circle cx="7.5" cy="17" r="0.8"/>
                                        <circle cx="16.5" cy="17" r="0.8"/>
                                        <path d="M9 10V7h6v3"/>
                                    </svg>
                                </span>
                                <input
                                    type="text"
                                    id="name_<?= $sisi ?>"
                                    name="name_<?= $sisi ?>"
                                    placeholder="<?= $sisi === 'a' ? 'Contoh: Honda Beat' : 'Contoh: Yamaha Jupiter' ?>"
                                    maxlength="<?= BBM_NAMA_MAKS ?>"
                                    autocomplete="off"
                                    value="<?= e($form['name_' . $sisi]) ?>"
                                    required
                                >
                            </div>
                            <?php if (isset($errors['name_' . $sisi])): ?>
                                <p class="field-error" data-error-for="name_<?= $sisi ?>"><?= e($errors['name_' . $sisi]) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label for="vehicle_<?= $sisi ?>">Jenis Kendaraan <?= $huruf ?></label>
                            <div class="select-wrap">
                                <select id="vehicle_<?= $sisi ?>" name="vehicle_<?= $sisi ?>" required>
                                    <?php $cetakOpsiKendaraan($form['vehicle_' . $sisi]); ?>
                                </select>
                                <svg class="select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6"/>
                                </svg>
                            </div>
                            <?php if (isset($errors['vehicle_' . $sisi])): ?>
                                <p class="field-error" data-error-for="vehicle_<?= $sisi ?>"><?= e($errors['vehicle_' . $sisi]) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label for="consumption_<?= $sisi ?>">Konsumsi BBM <?= $huruf ?> (km/liter)</label>
                            <div class="input-wrap">
                                <span class="input-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 4H6a1 1 0 0 0-1 1v15h10V5a1 1 0 0 0-1-1Z"/>
                                        <path d="M5 9h10"/>
                                        <path d="M15 8h2a2 2 0 0 1 2 2v6a1.5 1.5 0 0 0 3 0v-5l-2-2"/>
                                    </svg>
                                </span>
                                <input
                                    type="number"
                                    id="consumption_<?= $sisi ?>"
                                    name="consumption_<?= $sisi ?>"
                                    placeholder="Contoh: 45"
                                    min="0"
                                    step="any"
                                    inputmode="decimal"
                                    value="<?= e($form['consumption_' . $sisi]) ?>"
                                    required
                                >
                                <span class="input-suffix">km/L</span>
                            </div>
                            <p class="hint">Terisi otomatis dari jenis kendaraan, tetap bisa diubah manual.</p>
                            <?php if (isset($errors['consumption_' . $sisi])): ?>
                                <p class="field-error" data-error-for="consumption_<?= $sisi ?>"><?= e($errors['consumption_' . $sisi]) ?></p>
                            <?php endif; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M8 3H5a2 2 0 0 0-2 2v3"/>
                        <path d="M16 3h3a2 2 0 0 1 2 2v3"/>
                        <path d="M8 21H5a2 2 0 0 1-2-2v-3"/>
                        <path d="M16 21h3a2 2 0 0 0 2-2v-3"/>
                        <path d="M9 12h6"/>
                        <path d="M12 9v6"/>
                    </svg>
                    Bandingkan Sekarang
                </button>
                <button type="button" class="btn btn-ghost" id="compare-reset-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 12a9 9 0 1 0 3-6.7"/>
                        <path d="M3 4v5h5"/>
                    </svg>
                    Reset
                </button>
            </div>
        </form>
    </section>

    <!-- ================= HASIL PERBANDINGAN ================= -->
    <?php if ($result !== null): ?>
        <?php
        $hasilA          = $result['a'];
        $hasilB          = $result['b'];
        $pemenang        = $result['winner'];
        $pemenangHasil   = $pemenang === 'sama' ? null : $result[$pemenang];
        $kalahHasil      = $pemenang === 'a' ? $hasilB : ($pemenang === 'b' ? $hasilA : null);
        ?>
        <section class="card result-card compare-result" id="hasil-perbandingan" aria-labelledby="judul-hasil-banding" tabindex="-1">
            <div class="result-head">
                <div class="result-title">
                    <span class="result-check" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m20 6-11 11-5-5"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="judul-hasil-banding">Hasil Perbandingan</h2>
                        <p class="muted">
                            Perjalanan sama: <?= format_desimal($hasilA['distance']) ?> km
                            (<?= e($hasilA['trip_label']) ?>), jarak total <?= format_desimal($hasilA['total_distance']) ?> km,
                            harga <?= format_rupiah($hasilA['price']) ?>/liter.
                        </p>
                    </div>
                </div>
            </div>

            <?php if ($pemenang === 'sama' || $pemenangHasil === null || $kalahHasil === null): ?>
                <div class="winner-banner is-tie">
                    <span class="winner-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M8 7h8"/>
                            <path d="M12 7v10"/>
                            <path d="M5 17h14"/>
                        </svg>
                    </span>
                    <div>
                        <span class="winner-eyebrow">Hasil Perbandingan</span>
                        <strong>Kedua kendaraan sama hemat</strong>
                        <p>Kebutuhan BBM dan total biaya keduanya sama. Selisih biaya: <strong>Rp0</strong>.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="winner-banner">
                    <span class="winner-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3l2.6 5.3 5.9.9-4.2 4.1 1 5.8L12 16.4 6.7 19.1l1-5.8L3.5 9.2l5.9-.9L12 3Z"/>
                        </svg>
                    </span>
                    <div>
                        <span class="winner-eyebrow">Lebih Hemat BBM</span>
                        <strong><?= e($pemenangHasil['name']) ?> (<?= e($pemenangHasil['vehicle_label']) ?>)</strong>
                        <p>
                            Lebih hemat <strong><?= format_rupiah($result['difference']) ?></strong>
                            dibanding <?= e($kalahHasil['name']) ?> untuk perjalanan yang sama.
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="compare-grid">
                <?php foreach (['a' => $hasilA, 'b' => $hasilB] as $sisi => $hasil): ?>
                    <?php $menang = $pemenang === $sisi; ?>
                    <article class="compare-card<?= $menang ? ' is-winner' : '' ?>">
                        <div class="compare-card-head">
                            <span class="compare-label">Kendaraan <?= strtoupper($sisi) ?></span>
                            <?php if ($menang): ?>
                                <span class="badge badge-win">Lebih Hemat</span>
                            <?php endif; ?>
                        </div>
                        <h3><?= e($hasil['name']) ?></h3>
                        <p class="muted"><?= e($hasil['vehicle_label']) ?> · <?= format_desimal($hasil['consumption']) ?> km/liter</p>

                        <div class="compare-cost"><?= format_rupiah($hasil['cost']) ?></div>
                        <p class="compare-liter">± <strong><?= format_liter($hasil['liters']) ?> liter</strong> untuk perjalanan ini</p>

                        <dl class="compare-detail">
                            <div>
                                <dt>Jarak total</dt>
                                <dd><?= format_desimal($hasil['total_distance']) ?> km</dd>
                            </div>
                            <div>
                                <dt>Kebutuhan BBM</dt>
                                <dd><?= format_liter($hasil['liters']) ?> liter</dd>
                            </div>
                            <div>
                                <dt>Harga per liter</dt>
                                <dd><?= format_rupiah($hasil['price']) ?></dd>
                            </div>
                        </dl>
                    </article>
                <?php endforeach; ?>
            </div>

            <p class="result-note">
                Perbandingan memakai jarak perjalanan, jenis perjalanan, dan harga BBM yang sama.
                Kendaraan dengan konsumsi km/liter lebih besar membutuhkan lebih sedikit BBM dan biaya lebih rendah.
                Selisih dihitung dari total biaya yang sudah dibulatkan ke rupiah terdekat.
            </p>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
