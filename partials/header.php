<?php
/**
 * Bagian atas semua halaman: head, header, navigasi, dan wadah notifikasi.
 *
 * Variabel yang dipakai:
 * - $pageTitle  : judul lengkap untuk elemen <title>
 * - $activePage : kalkulator | bandingkan | riwayat | pengujian
 */

declare(strict_types=1);

if (!function_exists('e')) {
    require_once __DIR__ . '/../lib/functions.php';
}

$pageTitle  = $pageTitle ?? 'Estimasi Biaya BBM';
$activePage = $activePage ?? 'kalkulator';

$navItems = [
    'kalkulator' => ['label' => 'Kalkulator', 'href' => 'index.php'],
    'bandingkan' => ['label' => 'Bandingkan', 'href' => 'bandingkan.php'],
    'riwayat'    => ['label' => 'Riwayat',    'href' => 'riwayat.php'],
    'pengujian'  => ['label' => 'Pengujian',  'href' => 'pengujian.php'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Estimasi Biaya BBM - kalkulator kebutuhan bahan bakar, riwayat perhitungan, dan perbandingan biaya dua kendaraan.">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="index.php" class="brand" aria-label="Estimasi Biaya BBM - beranda">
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
                <?php foreach ($navItems as $key => $item): ?>
                    <a
                        href="<?= e($item['href']) ?>"
                        <?= $activePage === $key ? 'class="is-active" aria-current="page"' : '' ?>
                    ><?= e($item['label']) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </header>

    <main id="konten">
        <div class="container flash-stack">
            <?php flash_render(); ?>
        </div>
