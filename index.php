<?php
/**
 * Fitur 1 - Kalkulator Estimasi Biaya BBM
 *
 * Alur:
 * 1. Form dikirim (POST). Semua input divalidasi di server dengan aturan
 *    yang sama seperti validasi JavaScript (termasuk jarak 1-1.000 km).
 * 2. Jika valid, kebutuhan BBM dan total biaya dihitung.
 * 3. Hasil ditampilkan di bawah form dan dapat disimpan ke riwayat (MySQL).
 */

declare(strict_types=1);

require_once __DIR__ . '/lib/functions.php';

$form = [
    'name'        => '',
    'vehicle'     => 'matic',
    'distance'    => '',
    'trip'        => 'sekali',
    'consumption' => (string) BBM_VEHICLES['matic']['consumption'],
    'price'       => '',
];

$errors    = [];
$formError = '';
$result    = null;
$bvaMode   = null;

// Mode persiapan uji BVA (hanya lewat tautan GET, tetap dihitung lewat form).
$bvaNilai = ['0', '1', '2'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && in_array(input_get('bva'), $bvaNilai, true)) {
    $bvaMode = input_get('bva');
    $form    = [
        'name'        => 'Uji BVA',
        'vehicle'     => 'matic',
        'distance'    => $bvaMode,
        'trip'        => 'sekali',
        'consumption' => '40',
        'price'       => '10000',
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'name'        => input_post('name'),
        'vehicle'     => input_post('vehicle'),
        'distance'    => input_post('distance'),
        'trip'        => input_post('trip'),
        'consumption' => input_post('consumption'),
        'price'       => input_post('price'),
    ];
    $action = input_post('action');

    if (!csrf_valid()) {
        $formError = 'Sesi formulir tidak valid atau sudah berakhir. Muat ulang halaman lalu coba lagi.';
    }

    $vNama        = validasi_nama_kendaraan($form['name']);
    $vKendaraan   = validasi_jenis_kendaraan($form['vehicle']);
    $vJarak       = validasi_jarak($form['distance']);
    $vPerjalanan  = validasi_perjalanan($form['trip']);
    $vKonsumsi    = validasi_konsumsi($form['consumption']);
    $vHarga       = validasi_harga($form['price']);

    $errors = [
        'name'        => $vNama['error'],
        'vehicle'     => $vKendaraan['error'],
        'distance'    => $vJarak['error'],
        'trip'        => $vPerjalanan['error'],
        'consumption' => $vKonsumsi['error'],
        'price'       => $vHarga['error'],
    ];
    $errors = array_filter($errors, static fn ($pesan): bool => $pesan !== null);

    if ($errors === [] && $formError === '') {
        $result = hitung_perjalanan([
            'name'        => $vNama['value'],
            'vehicle'     => $vKendaraan['value'],
            'trip'        => $vPerjalanan['value'],
            'distance'    => $vJarak['value'],
            'consumption' => $vKonsumsi['value'],
            'price'       => $vHarga['value'],
        ]);

        // Tombol "Simpan ke Riwayat" mengirim action=simpan.
        if ($action === 'simpan') {
            try {
                $idBaru = riwayat_simpan($result);
                set_flash('success', 'Hasil perhitungan "' . $result['name'] . '" berhasil disimpan ke riwayat.');
                alihkan('riwayat_detail.php?id=' . $idBaru);
            } catch (Throwable $exception) {
                set_flash('error', 'Hasil belum dapat disimpan karena database tidak terhubung. Periksa kembali koneksi MySQL Anda.');
            }
        }
    }
}

$pageTitle  = 'Estimasi Biaya BBM — Kalkulator Perjalanan';
$activePage = 'kalkulator';
require __DIR__ . '/partials/header.php';
?>

<!-- ================= HERO ================= -->
<section class="hero" id="beranda">
    <div class="container hero-inner">
        <p class="eyebrow">Kalkulator perjalanan</p>
        <h1>Hitung Biaya BBM Perjalananmu</h1>
        <p class="hero-text">
            Perkirakan kebutuhan bahan bakar dan biaya bensin sebelum berangkat.
            Simpan hasil ke riwayat, lalu bandingkan kendaraan mana yang lebih hemat.
        </p>
        <a class="btn btn-primary hero-cta" href="#kalkulator">
            Mulai Menghitung
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14"/>
                <path d="m13 6 6 6-6 6"/>
            </svg>
        </a>
    </div>
</section>

<div class="container content">
    <!-- ================= KARTU KALKULATOR ================= -->
    <section class="card calculator-card" id="kalkulator" aria-labelledby="judul-kalkulator">
        <div class="card-head">
            <div>
                <h2 id="judul-kalkulator">Kalkulator Estimasi BBM</h2>
                <p class="muted">Isi data perjalanan, lalu tekan <strong>Hitung Estimasi</strong>.</p>
            </div>
            <span class="badge">Tanpa login</span>
        </div>

        <?php if ($bvaMode !== null): ?>
            <?= render_alert('info', 'Mode persiapan BVA ' . ((int) $bvaMode + 1) . ': input sudah diisi untuk jarak ' . $bvaMode . ' km. Tekan "Hitung Estimasi" untuk melihat hasilnya.') ?>
        <?php endif; ?>

        <?php if ($formError !== ''): ?>
            <?= render_alert('error', $formError) ?>
        <?php elseif ($errors !== []): ?>
            <div class="alert alert-error" role="alert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 8v4"/>
                    <path d="M12 16h.01"/>
                </svg>
                <span>Periksa kembali isian Anda. Hasil belum dapat dihitung.</span>
            </div>
        <?php endif; ?>

        <form id="bbm-form" method="post" action="index.php#kalkulator" novalidate>
            <?= csrf_field() ?>

            <div class="alert alert-error js-form-alert" role="alert" hidden>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 8v4"/>
                    <path d="M12 16h.01"/>
                </svg>
                <span>Periksa kembali isian Anda. Hasil belum dapat dihitung.</span>
            </div>

            <div class="grid-2">
                <!-- ---------- Nama kendaraan ---------- -->
                <div class="field">
                    <label for="name">Nama Kendaraan</label>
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
                            id="name"
                            name="name"
                            placeholder="Contoh: Honda Beat"
                            maxlength="<?= BBM_NAMA_MAKS ?>"
                            autocomplete="off"
                            value="<?= e($form['name']) ?>"
                            required
                        >
                    </div>
                    <p class="hint">Nama atau merek kendaraan, misalnya Honda Beat atau Avanza.</p>
                    <?php if (isset($errors['name'])): ?>
                        <p class="field-error" data-error-for="name"><?= e($errors['name']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- ---------- Jenis kendaraan ---------- -->
                <div class="field">
                    <label for="vehicle">Jenis Kendaraan</label>
                    <div class="select-wrap">
                        <select id="vehicle" name="vehicle" required>
                            <?php foreach (BBM_VEHICLES as $key => $vehicle): ?>
                                <option
                                    value="<?= e($key) ?>"
                                    data-consumption="<?= $vehicle['consumption'] !== null ? (int) $vehicle['consumption'] : '' ?>"
                                    <?= $form['vehicle'] === $key ? 'selected' : '' ?>
                                >
                                    <?= e($vehicle['label']) ?>
                                    <?php if ($vehicle['consumption'] !== null): ?>
                                        (<?= (int) $vehicle['consumption'] ?> km/liter)
                                    <?php else: ?>
                                        (isi manual)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <svg class="select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </div>
                    <p class="hint">Konsumsi BBM otomatis terisi sesuai kendaraan dan tetap bisa diubah.</p>
                    <?php if (isset($errors['vehicle'])): ?>
                        <p class="field-error" data-error-for="vehicle"><?= e($errors['vehicle']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid-2">
                <!-- ---------- Jarak perjalanan ---------- -->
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
                            placeholder="Contoh: 60"
                            min="1"
                            max="1000"
                            step="any"
                            inputmode="decimal"
                            value="<?= e($form['distance']) ?>"
                            required
                        >
                        <span class="input-suffix">km</span>
                    </div>
                    <p class="hint">Jarak yang diizinkan 1–1.000 km.</p>
                    <?php if (isset($errors['distance'])): ?>
                        <p class="field-error" data-error-for="distance"><?= e($errors['distance']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- ---------- Konsumsi BBM ---------- -->
                <div class="field">
                    <label for="consumption">Konsumsi BBM (km/liter)</label>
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
                            id="consumption"
                            name="consumption"
                            placeholder="Contoh: 45"
                            min="0"
                            step="any"
                            inputmode="decimal"
                            value="<?= e($form['consumption']) ?>"
                            required
                        >
                        <span class="input-suffix">km/L</span>
                    </div>
                    <?php if (isset($errors['consumption'])): ?>
                        <p class="field-error" data-error-for="consumption"><?= e($errors['consumption']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid-2">
                <!-- ---------- Jenis perjalanan ---------- -->
                <div class="field">
                    <label for="trip-sekali">Jenis Perjalanan</label>
                    <div class="radio-group" role="radiogroup" aria-label="Jenis perjalanan">
                        <label class="radio-pill">
                            <input
                                type="radio"
                                id="trip-sekali"
                                name="trip"
                                value="sekali"
                                <?= $form['trip'] === 'sekali' ? 'checked' : '' ?>
                            >
                            <span>Sekali Jalan</span>
                        </label>
                        <label class="radio-pill">
                            <input
                                type="radio"
                                id="trip-pulang"
                                name="trip"
                                value="pulang"
                                <?= $form['trip'] === 'pulang' ? 'checked' : '' ?>
                            >
                            <span>Pulang-Pergi</span>
                        </label>
                    </div>
                    <p class="hint">Pulang-pergi berarti jarak dihitung dua kali.</p>
                    <?php if (isset($errors['trip'])): ?>
                        <p class="field-error" data-error-for="trip"><?= e($errors['trip']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- ---------- Harga BBM ---------- -->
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

            <div class="actions">
                <button type="submit" name="action" value="hitung" class="btn btn-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="3" width="16" height="18" rx="2"/>
                        <path d="M8 7h8"/>
                        <path d="M8 12h.01M12 12h.01M16 12h.01M8 16h.01M12 16h.01M16 16h.01"/>
                    </svg>
                    Hitung Estimasi
                </button>
                <button type="reset" class="btn btn-ghost" id="reset-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 12a9 9 0 1 0 3-6.7"/>
                        <path d="M3 4v5h5"/>
                    </svg>
                    Reset
                </button>
            </div>
        </form>
    </section>

    <!-- ================= HASIL PERHITUNGAN ================= -->
    <?php if ($result !== null): ?>
        <section class="card result-card" id="hasil" aria-labelledby="judul-hasil" tabindex="-1">
            <div class="result-head">
                <div class="result-title">
                    <span class="result-check" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m20 6-11 11-5-5"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="judul-hasil">Hasil Estimasi</h2>
                        <p class="muted">Perkiraan kebutuhan BBM dan biaya perjalanan Anda.</p>
                    </div>
                </div>
            </div>

            <div class="result-hero">
                <span class="result-hero-label">Total Estimasi Biaya BBM</span>
                <strong class="result-hero-value"><?= format_rupiah($result['cost']) ?></strong>
                <span class="result-hero-sub">
                    Kebutuhan bahan bakar ± <strong><?= format_liter($result['liters']) ?> liter</strong>
                </span>
            </div>

            <dl class="result-grid">
                <div class="result-item">
                    <dt>Nama Kendaraan</dt>
                    <dd><?= e($result['name']) ?></dd>
                </div>
                <div class="result-item">
                    <dt>Jenis Kendaraan</dt>
                    <dd>
                        <?= e($result['vehicle_label']) ?>
                        <?php if ($result['manual']): ?>
                            <span class="tag">manual</span>
                        <?php endif; ?>
                    </dd>
                </div>
                <div class="result-item">
                    <dt>Jarak Perjalanan Awal</dt>
                    <dd><?= format_desimal($result['distance']) ?> km</dd>
                </div>
                <div class="result-item">
                    <dt>Jenis Perjalanan</dt>
                    <dd><?= e($result['trip_label']) ?></dd>
                </div>
                <div class="result-item">
                    <dt>Jarak Total</dt>
                    <dd><?= format_desimal($result['total_distance']) ?> km</dd>
                </div>
                <div class="result-item">
                    <dt>Konsumsi BBM</dt>
                    <dd><?= format_desimal($result['consumption']) ?> km/liter</dd>
                </div>
                <div class="result-item">
                    <dt>Harga BBM per Liter</dt>
                    <dd><?= format_rupiah($result['price']) ?></dd>
                </div>
                <div class="result-item">
                    <dt>Estimasi Kebutuhan BBM</dt>
                    <dd><?= format_liter($result['liters']) ?> liter</dd>
                </div>
                <div class="result-item result-item-total">
                    <dt>Total Estimasi Biaya</dt>
                    <dd><?= format_rupiah($result['cost']) ?></dd>
                </div>
            </dl>

            <div class="result-actions">
                <form method="post" action="index.php#hasil" class="save-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="simpan">
                    <input type="hidden" name="name" value="<?= e($form['name']) ?>">
                    <input type="hidden" name="vehicle" value="<?= e($form['vehicle']) ?>">
                    <input type="hidden" name="distance" value="<?= e($form['distance']) ?>">
                    <input type="hidden" name="trip" value="<?= e($form['trip']) ?>">
                    <input type="hidden" name="consumption" value="<?= e($form['consumption']) ?>">
                    <input type="hidden" name="price" value="<?= e($form['price']) ?>">
                    <button type="submit" class="btn btn-primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/>
                            <path d="M17 21v-8H7v8"/>
                            <path d="M7 3v5h8"/>
                        </svg>
                        Simpan ke Riwayat
                    </button>
                </form>
                <a class="btn btn-ghost" href="riwayat.php">
                    Lihat Riwayat
                </a>
            </div>

            <p class="result-note">
                Hasil ini hanya perkiraan. Biaya sebenarnya dapat berbeda tergantung kondisi jalan,
                gaya berkendara, dan harga BBM di tempat Anda. Total biaya dihitung dari kebutuhan BBM
                sebelum pembulatan tampilan.
            </p>
        </section>
    <?php endif; ?>

    <!-- ================= CARA KERJA RUMUS ================= -->
    <section class="section" id="cara-kerja" aria-labelledby="judul-cara-kerja">
        <div class="section-head">
            <h2 id="judul-cara-kerja">Bagaimana Perhitungannya?</h2>
            <p class="muted">Tiga langkah sederhana yang dipakai aplikasi ini.</p>
        </div>

        <div class="steps">
            <article class="step-card">
                <span class="step-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19V5"/>
                        <path d="M4 19h16"/>
                        <path d="M8 19v-4"/>
                        <path d="M12 19V9"/>
                        <path d="M16 19v-6"/>
                    </svg>
                </span>
                <span class="step-no">Langkah 1</span>
                <h3>Tentukan Jarak Total</h3>
                <p>Sekali jalan memakai jarak yang diisi. Pulang-pergi mengalikan jarak dengan 2.</p>
                <code>Jarak Total = Jarak × 2 (jika pulang-pergi)</code>
            </article>

            <article class="step-card">
                <span class="step-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 4H6a1 1 0 0 0-1 1v15h10V5a1 1 0 0 0-1-1Z"/>
                        <path d="M5 9h10"/>
                        <path d="M15 8h2a2 2 0 0 1 2 2v6a1.5 1.5 0 0 0 3 0v-5l-2-2"/>
                    </svg>
                </span>
                <span class="step-no">Langkah 2</span>
                <h3>Hitung Kebutuhan BBM</h3>
                <p>Bagi jarak total dengan konsumsi BBM kendaraan (km/liter).</p>
                <code>Liter = Jarak Total ÷ Konsumsi BBM</code>
            </article>

            <article class="step-card">
                <span class="step-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="6" width="20" height="12" rx="2"/>
                        <circle cx="12" cy="12" r="2.5"/>
                        <path d="M6 12h.01M18 12h.01"/>
                    </svg>
                </span>
                <span class="step-no">Langkah 3</span>
                <h3>Kalikan dengan Harga</h3>
                <p>Kalikan kebutuhan liter dengan harga BBM per liter yang Anda isi.</p>
                <code>Biaya = Liter × Harga per Liter</code>
            </article>
        </div>
    </section>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
