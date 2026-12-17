<?php
/**
 * Halaman dokumentasi pengujian Boundary Value Analysis (BVA).
 *
 * Hasil aktual dibaca dari tests/hasil_bva.json. File itu dibuat oleh
 * tests/bva-ui-test.js setelah kasus uji benar-benar dijalankan melalui
 * antarmuka aplikasi di browser. Halaman ini tidak menjalankan pengujian
 * dan tidak mengarang hasil.
 */

declare(strict_types=1);

require_once __DIR__ . '/lib/functions.php';

$kasusDasar = [
    'BVA 1' => [
        'kode'       => 'BVA 1',
        'input'      => '0 km',
        'expected'   => 'Ditolak karena di bawah batas minimum. Munculkan pesan validasi.',
        'bva'        => '0',
        'screenshot' => 'bva-1-jarak-0.png',
    ],
    'BVA 2' => [
        'kode'       => 'BVA 2',
        'input'      => '1 km',
        'expected'   => 'Diterima karena tepat pada batas minimum. Sistem melakukan perhitungan.',
        'bva'        => '1',
        'screenshot' => 'bva-2-jarak-1.png',
    ],
    'BVA 3' => [
        'kode'       => 'BVA 3',
        'input'      => '2 km',
        'expected'   => 'Diterima karena berada di atas batas minimum. Sistem melakukan perhitungan.',
        'bva'        => '2',
        'screenshot' => 'bva-3-jarak-2.png',
    ],
];

$hasilBva   = null;
$hasilError = '';
$berkas     = __DIR__ . '/tests/hasil_bva.json';

if (!is_file($berkas)) {
    $hasilError = 'Berkas hasil pengujian belum ada. Jalankan tests/bva-ui-test.js terlebih dahulu.';
} else {
    $isi = file_get_contents($berkas);
    $data = is_string($isi) ? json_decode($isi, true) : null;

    if (!is_array($data) || !isset($data['cases']) || !is_array($data['cases'])) {
        $hasilError = 'Berkas hasil pengujian tidak dapat dibaca. Jalankan ulang tests/bva-ui-test.js.';
    } else {
        $hasilBva = $data;
    }
}

$kasusAktual = [];
if ($hasilBva !== null) {
    foreach ($hasilBva['cases'] as $kasus) {
        if (is_array($kasus) && isset($kasus['kode']) && is_string($kasus['kode'])) {
            $kasusAktual[$kasus['kode']] = $kasus;
        }
    }
}

$jumlahLulus = 0;
$jumlahGagal = 0;
foreach (array_keys($kasusDasar) as $kode) {
    $status = (string) ($kasusAktual[$kode]['status'] ?? '');
    if ($status === 'Lulus') {
        $jumlahLulus++;
    } elseif ($status === 'Gagal') {
        $jumlahGagal++;
    }
}

$waktuPengujian = '';
if ($hasilBva !== null && isset($hasilBva['executed_at']) && is_string($hasilBva['executed_at'])) {
    try {
        $waktu = (new DateTimeImmutable($hasilBva['executed_at']))->setTimezone(new DateTimeZone('Asia/Jakarta'));
        $waktuPengujian = format_tanggal($waktu->format('Y-m-d H:i:s'));
    } catch (Throwable $exception) {
        $waktuPengujian = $hasilBva['executed_at'];
    }
}

$pageTitle  = 'Dokumentasi Pengujian BVA — Estimasi Biaya BBM';
$activePage = 'pengujian';
require __DIR__ . '/partials/header.php';
?>

<section class="page-hero">
    <div class="container page-hero-inner">
        <p class="eyebrow">Pengujian Software</p>
        <h1>Dokumentasi Pengujian BVA</h1>
        <p class="hero-text">
            Pengujian <strong>Boundary Value Analysis</strong> untuk input jarak perjalanan
            pada fitur Kalkulator Estimasi Biaya BBM, khususnya batas bawah 1 km.
        </p>
    </div>
</section>

<div class="container content">
    <?php if ($hasilBva === null): ?>
        <?= render_alert('info', $hasilError) ?>
    <?php else: ?>
        <div class="alert alert-<?= $jumlahGagal === 0 && $jumlahLulus === 3 ? 'success' : 'error' ?>" role="status">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="m8.5 12.5 2.5 2.5 4.5-5"/>
            </svg>
            <span>
                Hasil eksekusi terakhir: <strong><?= $jumlahLulus ?> dari 3 kasus Lulus</strong><?= $jumlahGagal > 0 ? ', ' . $jumlahGagal . ' Gagal' : '' ?>.
                <?php if ($waktuPengujian !== ''): ?>Dijalankan <?= e($waktuPengujian) ?>.<?php endif; ?>
            </span>
        </div>
    <?php endif; ?>

    <div class="doc-grid">
        <section class="card" aria-labelledby="judul-aturan">
            <div class="card-head">
                <div>
                    <h2 id="judul-aturan">Aturan Batas Input Jarak</h2>
                    <p class="muted">Aturan yang dipakai bersama oleh frontend dan backend.</p>
                </div>
                <span class="badge">1–1.000 km</span>
            </div>

            <div class="table-wrap">
                <table class="rule-table">
                    <thead>
                        <tr>
                            <th scope="col">Aturan</th>
                            <th scope="col">Nilai</th>
                            <th scope="col">Perilaku Sistem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Batas minimum</td>
                            <td><strong>1 km</strong></td>
                            <td>Jarak di bawah 1 km ditolak dengan pesan <em>"Jarak perjalanan minimal 1 km."</em></td>
                        </tr>
                        <tr>
                            <td>Batas maksimum</td>
                            <td><strong>1.000 km</strong></td>
                            <td>Jarak di atas 1.000 km ditolak dengan pesan <em>"Jarak perjalanan maksimal 1.000 km."</em></td>
                        </tr>
                        <tr>
                            <td>Jenis nilai</td>
                            <td>Angka positif</td>
                            <td>Kosong atau bukan angka ditolak dengan pesan validasi yang jelas.</td>
                        </tr>
                        <tr>
                            <td>Rentang diterima</td>
                            <td><strong>1 ≤ jarak ≤ 1.000</strong></td>
                            <td>Nilai 1 km dan 1.000 km diterima; perhitungan dijalankan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="result-note">
                Validasi frontend ada di <code>script.js</code> (event submit form).
                Validasi backend ada di <code>lib/functions.php</code> fungsi <code>validasi_jarak()</code>,
                dipanggil oleh <code>index.php</code> saat menerima POST. Hasil tidak ditampilkan jika validasi gagal.
            </p>
        </section>

        <section class="card" aria-labelledby="judul-data-uji">
            <div class="card-head">
                <div>
                    <h2 id="judul-data-uji">Data Tetap Pengujian</h2>
                    <p class="muted">Semua kasus memakai data lain yang sama dan valid.</p>
                </div>
            </div>

            <dl class="fixed-data">
                <div><dt>Nama Kendaraan</dt><dd>Uji BVA</dd></div>
                <div><dt>Jenis Kendaraan</dt><dd>Motor Matic</dd></div>
                <div><dt>Konsumsi BBM</dt><dd>40 km/liter</dd></div>
                <div><dt>Harga BBM</dt><dd>Rp10.000/liter</dd></div>
                <div><dt>Jenis Perjalanan</dt><dd>Sekali Jalan</dd></div>
                <div><dt>Nilai yang divariasikan</dt><dd>Jarak: 0, 1, dan 2 km</dd></div>
            </dl>

            <?php if ($hasilBva !== null): ?>
                <div class="exec-meta">
                    <p><strong>Metode eksekusi:</strong> <?= e((string) ($hasilBva['method'] ?? 'Input diisi dan tombol diklik melalui antarmuka browser.')) ?></p>
                    <?php if (!empty($hasilBva['browser'])): ?>
                        <p><strong>Browser:</strong> <?= e((string) $hasilBva['browser']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($hasilBva['base_url'])): ?>
                        <p><strong>Alamat aplikasi:</strong> <?= e((string) $hasilBva['base_url']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- ================= TABEL HASIL ================= -->
    <section class="card section-gap" aria-labelledby="judul-hasil-bva">
        <div class="card-head">
            <div>
                <h2 id="judul-hasil-bva">Tabel Hasil Pengujian</h2>
                <p class="muted">Hasil aktual diambil dari eksekusi nyata aplikasi melalui browser, bukan dibuat manual.</p>
            </div>
            <span class="badge"><?= $hasilBva === null ? 'Belum dijalankan' : 'Hasil eksekusi' ?></span>
        </div>

        <div class="table-wrap">
            <table class="bva-table">
                <thead>
                    <tr>
                        <th scope="col">Nomor Kasus Uji</th>
                        <th scope="col">Nilai Input</th>
                        <th scope="col">Hasil yang Diharapkan</th>
                        <th scope="col">Hasil Aktual</th>
                        <th scope="col">Status</th>
                        <th scope="col">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kasusDasar as $kode => $dasar): ?>
                        <?php
                        $aktual = $kasusAktual[$kode] ?? null;
                        $status = $aktual !== null ? (string) ($aktual['status'] ?? '') : 'Belum diuji';
                        $kelas  = $status === 'Lulus' ? 'is-pass' : ($status === 'Gagal' ? 'is-fail' : 'is-pending');
                        ?>
                        <tr>
                            <td data-label="Nomor Kasus Uji"><strong><?= e($kode) ?></strong></td>
                            <td data-label="Nilai Input"><strong><?= e($dasar['input']) ?></strong></td>
                            <td data-label="Hasil yang Diharapkan"><?= e($dasar['expected']) ?></td>
                            <td data-label="Hasil Aktual">
                                <?= $aktual !== null ? e((string) ($aktual['actual'] ?? '—')) : '<span class="muted">Belum dijalankan</span>' ?>
                            </td>
                            <td data-label="Status">
                                <span class="test-status <?= $kelas ?>"><?= e($status) ?></span>
                            </td>
                            <td data-label="Keterangan">
                                <?= $aktual !== null ? e((string) ($aktual['note'] ?? '—')) : 'Jalankan pengujian untuk mengisi hasil aktual.' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ================= JALANKAN & SCREENSHOT ================= -->
    <section class="section" aria-labelledby="judul-cara-uji">
        <div class="section-head">
            <h2 id="judul-cara-uji">Jalankan Sendiri & Ambil Screenshot</h2>
            <p class="muted">
                Tautan di bawah membuka kalkulator dengan input BVA yang sudah disiapkan.
                Tekan <strong>Hitung Estimasi</strong> untuk melihat hasil sebenarnya, lalu ambil screenshot.
            </p>
        </div>

        <div class="bva-steps-grid">
            <?php $nomor = 0; foreach ($kasusDasar as $kode => $dasar): $nomor++; ?>
                <article class="bva-step-card">
                    <span class="step-no">Kasus <?= $nomor ?></span>
                    <h3><?= e($kode) ?> — Jarak <?= e($dasar['input']) ?></h3>
                    <p>
                        <?= $nomor === 1
                            ? 'Tautan mengisi jarak 0 km. Setelah menekan Hitung Estimasi, pesan error muncul di bawah kolom jarak dan kotak hasil tidak tampil.'
                            : 'Tautan mengisi jarak ' . e($dasar['input']) . '. Setelah menekan Hitung Estimasi, kotak hasil tampil dengan total biaya.' ?>
                    </p>
                    <a class="btn btn-primary" href="index.php?bva=<?= e($dasar['bva']) ?>#kalkulator">
                        Buka Kalkulator <?= e($kode) ?>
                    </a>
                    <p class="hint">Simpan screenshot sebagai <code><?= e($dasar['screenshot']) ?></code></p>
                </article>
            <?php endforeach; ?>
        </div>

        <section class="card section-gap" aria-labelledby="judul-langkah-screenshot">
            <h2 id="judul-langkah-screenshot" class="card-title-sm">Langkah Pengambilan Bukti Screenshot</h2>
            <ol class="doc-steps">
                <li>Pastikan Laragon (Apache dan MySQL) sudah berjalan, lalu buka aplikasi di browser.</li>
                <li>Buka halaman <strong>Pengujian</strong>, lalu klik tombol <strong>Buka Kalkulator BVA 1</strong>. Biarkan nilai lain sesuai bawaan.</li>
                <li>Tekan <strong>Hitung Estimasi</strong>. Pesan <em>"Jarak perjalanan minimal 1 km."</em> akan muncul dan hasil tidak ditampilkan. Ambil screenshot.</li>
                <li>Kembali ke halaman Pengujian, lalu klik <strong>Buka Kalkulator BVA 2</strong>. Tekan <strong>Hitung Estimasi</strong> dan screenshot hasil <strong>Rp250</strong>.</li>
                <li>Ulangi untuk <strong>BVA 3</strong> (jarak 2 km) dan screenshot hasil <strong>Rp500</strong>.</li>
                <li>Simpan ketiga gambar dengan nama yang disarankan di kartu kasus, misalnya di folder <code>dokumentasi/</code>.</li>
            </ol>

            <div class="code-block">
                <span class="code-label">Menjalankan ulang pengujian otomatis (opsional)</span>
                <pre><code>php -S 127.0.0.1:8000
node tests/bva-ui-test.js</code></pre>
            </div>
            <p class="hint">
                Pengujian otomatis memakai Node.js dan Google Chrome (mode headless). Skrip membuka halaman kalkulator,
                mengisi semua kolom melalui antarmuka, mengklik tombol Hitung Estimasi, membaca hasil di halaman,
                lalu menulis <code>tests/hasil_bva.json</code>.
            </p>
        </section>
    </section>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
