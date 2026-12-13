<?php
/**
 * Estimasi Biaya BBM
 * Aplikasi kalkulator sederhana berbasis PHP Native (tanpa database).
 *
 * Alur:
 * 1. Data kendaraan contoh disimpan di array $vehicles.
 * 2. Saat form dikirim (POST), nilai diambil lalu divalidasi.
 * 3. Jika valid, kebutuhan BBM dan estimasi biaya dihitung.
 * 4. Hasil ditampilkan di bawah form. Jika tidak valid, muncul pesan error.
 */

declare(strict_types=1);

// ------------------------------------------------------------------
// Data kendaraan contoh (km/liter)
// ------------------------------------------------------------------
$vehicles = [
    'matic'   => ['label' => 'Motor Matic',        'consumption' => 45],
    'bebek'   => ['label' => 'Motor Bebek',        'consumption' => 55],
    'mobil'   => ['label' => 'Mobil Kecil',        'consumption' => 14],
    'lainnya' => ['label' => 'Kendaraan Lainnya',  'consumption' => null],
];

// Nilai awal form (default saat halaman pertama kali dibuka)
$form = [
    'vehicle'     => 'matic',
    'distance'    => '',
    'trip'        => 'sekali',
    'consumption' => (string) $vehicles['matic']['consumption'],
    'price'       => '',
];

$errors = [];
$result = null;

/**
 * Format angka desimal: maksimal 2 angka di belakang koma, nol di belakang dihapus.
 */
function format_desimal(float $angka): string
{
    $teks = number_format($angka, 2, ',', '.');

    return rtrim(rtrim($teks, '0'), ',');
}

/**
 * Format liter memakai aturan desimal yang sama.
 */
function format_liter(float $liter): string
{
    return format_desimal($liter);
}

/**
 * Format Rupiah, dibulatkan ke rupiah terdekat.
 */
function format_rupiah(float $nilai): string
{
    return 'Rp' . number_format(round($nilai), 0, ',', '.');
}

// ------------------------------------------------------------------
// Proses form saat tombol "Hitung Estimasi" ditekan
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil input dan rapikan spasi di awal/akhir
    $form['vehicle']     = trim((string) ($_POST['vehicle'] ?? ''));
    $form['distance']    = trim((string) ($_POST['distance'] ?? ''));
    $form['trip']        = trim((string) ($_POST['trip'] ?? ''));
    $form['consumption'] = trim((string) ($_POST['consumption'] ?? ''));
    $form['price']       = trim((string) ($_POST['price'] ?? ''));

    // --- Validasi pilihan kendaraan ---
    if (!array_key_exists($form['vehicle'], $vehicles)) {
        $errors['vehicle'] = 'Silakan pilih jenis kendaraan.';
    }

    // --- Validasi jarak ---
    if ($form['distance'] === '') {
        $errors['distance'] = 'Jarak perjalanan wajib diisi.';
    } elseif (!is_numeric($form['distance'])) {
        $errors['distance'] = 'Jarak harus berupa angka yang valid.';
    } elseif ((float) $form['distance'] <= 0) {
        $errors['distance'] = 'Jarak harus lebih besar dari 0 km.';
    }

    // --- Validasi jenis perjalanan ---
    if (!in_array($form['trip'], ['sekali', 'pulang'], true)) {
        $errors['trip'] = 'Silakan pilih jenis perjalanan.';
    }

    // --- Validasi konsumsi BBM ---
    if ($form['consumption'] === '') {
        $errors['consumption'] = 'Konsumsi BBM wajib diisi.';
    } elseif (!is_numeric($form['consumption'])) {
        $errors['consumption'] = 'Konsumsi BBM harus berupa angka yang valid.';
    } elseif ((float) $form['consumption'] <= 0) {
        $errors['consumption'] = 'Konsumsi BBM harus lebih besar dari 0 km/liter.';
    }

    // --- Validasi harga BBM ---
    if ($form['price'] === '') {
        $errors['price'] = 'Harga BBM per liter wajib diisi.';
    } elseif (!is_numeric($form['price'])) {
        $errors['price'] = 'Harga BBM harus berupa angka yang valid.';
    } elseif ((float) $form['price'] <= 0) {
        $errors['price'] = 'Harga BBM harus lebih besar dari 0.';
    }

    // ------------------------------------------------------------------
    // Hitung hanya jika semua input valid
    // ------------------------------------------------------------------
    if ($errors === []) {
        $distance    = (float) $form['distance'];
        $consumption = (float) $form['consumption'];
        $price       = (float) $form['price'];

        // Jarak total: pulang-pergi berarti dikali 2
        $totalDistance = $form['trip'] === 'pulang' ? $distance * 2 : $distance;

        // Liter = jarak total / konsumsi; Biaya = liter * harga per liter
        $liters = $totalDistance / $consumption;
        $cost   = $liters * $price;

        $result = [
            'vehicle'         => $vehicles[$form['vehicle']]['label'],
            'distance'        => $distance,
            'trip'            => $form['trip'] === 'pulang' ? 'Pulang-Pergi' : 'Sekali Jalan',
            'total_distance'  => $totalDistance,
            'consumption'     => $consumption,
            'price'           => $price,
            'liters'          => $liters,
            'cost'            => $cost,
            'manual'          => $form['vehicle'] === 'lainnya',
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Estimasi Biaya BBM - kalkulator sederhana untuk memperkirakan kebutuhan bahan bakar dan biaya perjalanan.">
    <title>Estimasi Biaya BBM</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- ================= HEADER ================= -->
    <header class="site-header">
        <div class="container header-inner">
            <a href="#beranda" class="brand" aria-label="Estimasi Biaya BBM - beranda">
                <span class="brand-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 21V6a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v15"/>
                        <path d="M3 21h13"/>
                        <path d="M14 10h2.5a2 2 0 0 1 2 2v4a1.5 1.5 0 0 0 3 0V9l-2.5-2.5"/>
                        <path d="M6 8h5"/>
                    </svg>
                </span>
                <span>Estimasi Biaya BBM</span>
            </a>

            <nav class="site-nav" aria-label="Navigasi utama">
                <a href="#kalkulator">Kalkulator</a>
                <a href="#cara-kerja">Cara Kerja</a>
            </nav>
        </div>
    </header>

    <main>
        <!-- ================= HERO ================= -->
        <section class="hero" id="beranda">
            <div class="container hero-inner">
                <p class="eyebrow">Kalkulator perjalanan</p>
                <h1>Hitung Biaya BBM Perjalananmu</h1>
                <p class="hero-text">
                    Perkirakan kebutuhan bahan bakar dan biaya bensin sebelum berangkat,
                    supaya anggaran perjalanan lebih jelas dan tidak kurang di tengah jalan.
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

                <?php if ($errors !== []): ?>
                    <!-- Ringkasan error dari validasi PHP -->
                    <div class="alert alert-error" role="alert">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 8v4"/>
                            <path d="M12 16h.01"/>
                        </svg>
                        <span>Periksa kembali isian Anda. Hasil belum dapat dihitung.</span>
                    </div>
                <?php endif; ?>

                <form id="bbm-form" method="post" action="#kalkulator" novalidate>
                    <!-- ---------- Pilihan kendaraan ---------- -->
                    <div class="field">
                        <label for="vehicle">Jenis Kendaraan</label>
                        <div class="select-wrap">
                            <select id="vehicle" name="vehicle" required>
                                <?php foreach ($vehicles as $key => $vehicle): ?>
                                    <option
                                        value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"
                                        data-consumption="<?= $vehicle['consumption'] !== null ? (int) $vehicle['consumption'] : '' ?>"
                                        <?= $form['vehicle'] === $key ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($vehicle['label'], ENT_QUOTES, 'UTF-8') ?>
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
                            <p class="field-error" data-error-for="vehicle"><?= htmlspecialchars($errors['vehicle'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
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
                                    min="0"
                                    step="any"
                                    inputmode="decimal"
                                    value="<?= htmlspecialchars($form['distance'], ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <span class="input-suffix">km</span>
                            </div>
                            <?php if (isset($errors['distance'])): ?>
                                <p class="field-error" data-error-for="distance"><?= htmlspecialchars($errors['distance'], ENT_QUOTES, 'UTF-8') ?></p>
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
                                    value="<?= htmlspecialchars($form['consumption'], ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <span class="input-suffix">km/L</span>
                            </div>
                            <?php if (isset($errors['consumption'])): ?>
                                <p class="field-error" data-error-for="consumption"><?= htmlspecialchars($errors['consumption'], ENT_QUOTES, 'UTF-8') ?></p>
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
                                <p class="field-error" data-error-for="trip"><?= htmlspecialchars($errors['trip'], ENT_QUOTES, 'UTF-8') ?></p>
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
                                    value="<?= htmlspecialchars($form['price'], ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <span class="input-suffix">/L</span>
                            </div>
                            <p class="hint" id="price-preview" aria-live="polite">Masukkan harga, misalnya 10000.</p>
                            <?php if (isset($errors['price'])): ?>
                                <p class="field-error" data-error-for="price"><?= htmlspecialchars($errors['price'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="actions">
                        <button type="submit" class="btn btn-primary">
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
                            <dt>Jenis Kendaraan</dt>
                            <dd><?= htmlspecialchars($result['vehicle'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div class="result-item">
                            <dt>Jarak Perjalanan Awal</dt>
                            <dd><?= format_desimal($result['distance']) ?> km</dd>
                        </div>
                        <div class="result-item">
                            <dt>Jenis Perjalanan</dt>
                            <dd><?= htmlspecialchars($result['trip'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div class="result-item">
                            <dt>Jarak Total</dt>
                            <dd><?= format_desimal($result['total_distance']) ?> km</dd>
                        </div>
                        <div class="result-item">
                            <dt>Konsumsi BBM</dt>
                            <dd>
                                <?= format_desimal($result['consumption']) ?> km/liter
                                <?php if ($result['manual']): ?>
                                    <span class="tag">manual</span>
                                <?php endif; ?>
                            </dd>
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

                    <p class="result-note">
                        Hasil ini hanya perkiraan. Biaya sebenarnya dapat berbeda tergantung kondisi jalan,
                        gaya berkendara, dan harga BBM di tempat Anda.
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
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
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
    </main>

    <!-- ================= FOOTER ================= -->
    <footer class="site-footer">
        <div class="container footer-inner">
            <div class="footer-brand">
                <strong>Estimasi Biaya BBM</strong>
                <span>Kalkulator sederhana untuk memperkirakan biaya bahan bakar perjalanan.</span>
            </div>
            <p class="footer-note">
                Hasil perhitungan hanya berupa perkiraan dan tidak menggantikan perhitungan resmi.
            </p>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>
