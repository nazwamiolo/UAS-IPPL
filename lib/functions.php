<?php
/**
 * Fungsi bersama: sesi, data kendaraan, validasi, perhitungan, format,
 * notifikasi (flash), dan keamanan formulir (CSRF).
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/database.php';

// ------------------------------------------------------------------
// Konstanta aplikasi
// ------------------------------------------------------------------
const BBM_VEHICLES = [
    'matic'   => ['label' => 'Motor Matic',       'consumption' => 45],
    'bebek'   => ['label' => 'Motor Bebek',       'consumption' => 55],
    'mobil'   => ['label' => 'Mobil Kecil',       'consumption' => 14],
    'lainnya' => ['label' => 'Kendaraan Lainnya', 'consumption' => null],
];

const BBM_JARAK_MIN  = 1.0;
const BBM_JARAK_MAX  = 1000.0;
const BBM_NAMA_MAKS  = 60;

// ------------------------------------------------------------------
// Sesi, CSRF, dan notifikasi
// ------------------------------------------------------------------
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('bbm_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/**
 * Token CSRF untuk sesi saat ini.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Input hidden berisi token CSRF.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Periksa token CSRF dari data POST.
 */
function csrf_valid(): bool
{
    $token = $_POST['csrf_token'] ?? '';

    return is_string($token)
        && $token !== ''
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Tambah pesan notifikasi yang tampil pada request berikutnya.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * HTML satu kotak notifikasi.
 */
function render_alert(string $type, string $message, bool $dismissible = false): string
{
    $jenis = in_array($type, ['success', 'error', 'info'], true) ? $type : 'info';
    $role  = $jenis === 'error' ? 'alert' : 'status';

    if ($jenis === 'success') {
        $ikon = '<path d="m20 6-11 11-5-5"/>';
    } elseif ($jenis === 'error') {
        $ikon = '<circle cx="12" cy="12" r="9"/><path d="M12 8v4"/><path d="M12 16h.01"/>';
    } else {
        $ikon = '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>';
    }

    $html = '<div class="alert alert-' . $jenis . '" role="' . $role . '"' . ($dismissible ? ' data-dismissible="true"' : '') . '>'
        . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ikon . '</svg>'
        . '<span>' . e($message) . '</span>'
        . '</div>';

    return $html;
}

/**
 * Tampilkan semua flash lalu kosongkan.
 */
function flash_render(): void
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    if (!is_array($items)) {
        return;
    }

    foreach ($items as $item) {
        if (is_array($item) && isset($item['type'], $item['message'])) {
            echo render_alert((string) $item['type'], (string) $item['message'], true);
        }
    }
}

// ------------------------------------------------------------------
// Utilitas umum
// ------------------------------------------------------------------
/**
 * Escape HTML agar aman ditampilkan.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Ambil input POST berupa teks dan rapikan spasinya.
 */
function input_post(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

/**
 * Ambil input GET berupa teks.
 */
function input_get(string $key): string
{
    $value = $_GET[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

/**
 * Ubah nilai ID menjadi bilangan bulat positif, atau null bila tidak valid.
 */
function ambil_id(mixed $raw): ?int
{
    if (!is_string($raw) && !is_int($raw)) {
        return null;
    }

    $teks = trim((string) $raw);
    if ($teks === '' || !ctype_digit($teks)) {
        return null;
    }

    $id = (int) $teks;

    return $id > 0 ? $id : null;
}

/**
 * Arahkan browser lalu hentikan skrip.
 */
function alihkan(string $tujuan): never
{
    header('Location: ' . $tujuan);
    exit;
}

// ------------------------------------------------------------------
// Format angka dan tanggal
// ------------------------------------------------------------------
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

/**
 * Format tanggal MySQL menjadi tanggal Indonesia, contoh: 17 Des 2026, 14:30 WIB.
 */
function format_tanggal(string $tanggal): string
{
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $waktu = new DateTimeImmutable($tanggal);

    return $waktu->format('d') . ' ' . $bulan[(int) $waktu->format('n')] . ' ' . $waktu->format('Y, H:i') . ' WIB';
}

/**
 * Label jenis perjalanan untuk ditampilkan.
 */
function label_perjalanan(string $trip): string
{
    return $trip === 'pulang' ? 'Pulang-Pergi' : 'Sekali Jalan';
}

// ------------------------------------------------------------------
// Validasi (dipakai di server; aturannya sama dengan script.js)
// ------------------------------------------------------------------
/**
 * Ubah teks menjadi angka. Mengembalikan null bila bukan angka yang valid.
 */
function angka_valid(string $teks): ?float
{
    if ($teks === '' || !is_numeric($teks)) {
        return null;
    }

    $angka = (float) $teks;

    return is_finite($angka) ? $angka : null;
}

/**
 * @return array{value: string, error: ?string}
 */
function validasi_nama_kendaraan(string $raw): array
{
    $nilai = trim($raw);

    if ($nilai === '') {
        return ['value' => '', 'error' => 'Nama kendaraan wajib diisi.'];
    }

    if (mb_strlen($nilai, 'UTF-8') > BBM_NAMA_MAKS) {
        return ['value' => $nilai, 'error' => 'Nama kendaraan maksimal ' . BBM_NAMA_MAKS . ' karakter.'];
    }

    return ['value' => $nilai, 'error' => null];
}

/**
 * @return array{value: float|string|null, error: ?string}
 */
function validasi_jarak(string $raw): array
{
    $nilai = trim($raw);

    if ($nilai === '') {
        return ['value' => null, 'error' => 'Jarak perjalanan wajib diisi.'];
    }

    $angka = angka_valid($nilai);
    if ($angka === null) {
        return ['value' => $nilai, 'error' => 'Jarak harus berupa angka yang valid.'];
    }

    if ($angka < BBM_JARAK_MIN) {
        return ['value' => $nilai, 'error' => 'Jarak perjalanan minimal 1 km.'];
    }

    if ($angka > BBM_JARAK_MAX) {
        return ['value' => $nilai, 'error' => 'Jarak perjalanan maksimal 1.000 km.'];
    }

    return ['value' => $angka, 'error' => null];
}

/**
 * @return array{value: float|string|null, error: ?string}
 */
function validasi_konsumsi(string $raw): array
{
    $nilai = trim($raw);

    if ($nilai === '') {
        return ['value' => null, 'error' => 'Konsumsi BBM wajib diisi.'];
    }

    $angka = angka_valid($nilai);
    if ($angka === null) {
        return ['value' => $nilai, 'error' => 'Konsumsi BBM harus berupa angka yang valid.'];
    }

    if ($angka <= 0) {
        return ['value' => $nilai, 'error' => 'Konsumsi BBM harus lebih besar dari 0 km/liter.'];
    }

    return ['value' => $angka, 'error' => null];
}

/**
 * @return array{value: float|string|null, error: ?string}
 */
function validasi_harga(string $raw): array
{
    $nilai = trim($raw);

    if ($nilai === '') {
        return ['value' => null, 'error' => 'Harga BBM per liter wajib diisi.'];
    }

    $angka = angka_valid($nilai);
    if ($angka === null) {
        return ['value' => $nilai, 'error' => 'Harga BBM harus berupa angka yang valid.'];
    }

    if ($angka <= 0) {
        return ['value' => $nilai, 'error' => 'Harga BBM harus lebih besar dari 0.'];
    }

    return ['value' => $angka, 'error' => null];
}

/**
 * @return array{value: string, error: ?string}
 */
function validasi_jenis_kendaraan(string $raw): array
{
    if (!array_key_exists($raw, BBM_VEHICLES)) {
        return ['value' => $raw, 'error' => 'Silakan pilih jenis kendaraan.'];
    }

    return ['value' => $raw, 'error' => null];
}

/**
 * @return array{value: string, error: ?string}
 */
function validasi_perjalanan(string $raw): array
{
    if (!in_array($raw, ['sekali', 'pulang'], true)) {
        return ['value' => $raw, 'error' => 'Silakan pilih jenis perjalanan.'];
    }

    return ['value' => $raw, 'error' => null];
}

// ------------------------------------------------------------------
// Perhitungan
// ------------------------------------------------------------------
/**
 * Validasi input lalu hitung estimasi biaya BBM (fungsi yang diuji UAS).
 *
 * Fungsi ini menggabungkan validasi dan perhitungan dalam satu alur
 * bercabang (early return). Setiap input yang tidak valid langsung
 * dikembalikan sebagai pesan kesalahan pada field terkait. Jika semua
 * input valid, fungsi memanggil perhitungan yang sama dengan
 * hitung_perjalanan().
 *
 * @param array<string, mixed> $data Input mentah: name, vehicle, distance, trip, consumption, price.
 * @return array{valid: bool, errors: array<string, string>, result: ?array<string, mixed>}
 */
function hitungEstimasiBBM(array $data): array
{
    $nama        = trim((string) ($data['name'] ?? ''));
    $jenis       = (string) ($data['vehicle'] ?? '');
    $rawJarak    = trim((string) ($data['distance'] ?? ''));
    $perjalanan  = (string) ($data['trip'] ?? '');
    $rawKonsumsi = trim((string) ($data['consumption'] ?? ''));
    $rawHarga    = trim((string) ($data['price'] ?? ''));

    if ($nama === '') {
        return ['valid' => false, 'errors' => ['name' => 'Nama kendaraan wajib diisi.'], 'result' => null];
    }

    if (mb_strlen($nama, 'UTF-8') > BBM_NAMA_MAKS) {
        return ['valid' => false, 'errors' => ['name' => 'Nama kendaraan maksimal ' . BBM_NAMA_MAKS . ' karakter.'], 'result' => null];
    }

    if (!array_key_exists($jenis, BBM_VEHICLES)) {
        return ['valid' => false, 'errors' => ['vehicle' => 'Silakan pilih jenis kendaraan.'], 'result' => null];
    }

    if ($rawJarak === '') {
        return ['valid' => false, 'errors' => ['distance' => 'Jarak perjalanan wajib diisi.'], 'result' => null];
    }

    $jarak = angka_valid($rawJarak);
    if ($jarak === null) {
        return ['valid' => false, 'errors' => ['distance' => 'Jarak harus berupa angka yang valid.'], 'result' => null];
    }

    if ($jarak < BBM_JARAK_MIN) {
        return ['valid' => false, 'errors' => ['distance' => 'Jarak perjalanan minimal 1 km.'], 'result' => null];
    }

    if ($jarak > BBM_JARAK_MAX) {
        return ['valid' => false, 'errors' => ['distance' => 'Jarak perjalanan maksimal 1.000 km.'], 'result' => null];
    }

    if (!in_array($perjalanan, ['sekali', 'pulang'], true)) {
        return ['valid' => false, 'errors' => ['trip' => 'Silakan pilih jenis perjalanan.'], 'result' => null];
    }

    $konsumsi = validasi_konsumsi($rawKonsumsi);
    if ($konsumsi['error'] !== null) {
        return ['valid' => false, 'errors' => ['consumption' => $konsumsi['error']], 'result' => null];
    }

    $harga = validasi_harga($rawHarga);
    if ($harga['error'] !== null) {
        return ['valid' => false, 'errors' => ['price' => $harga['error']], 'result' => null];
    }

    $jarakTotal = $jarak;
    if ($perjalanan === 'pulang') {
        $jarakTotal = $jarak * 2;
    }

    $liter = $jarakTotal / $konsumsi['value'];
    $biaya = $liter * $harga['value'];

    return [
        'valid'  => true,
        'errors' => [],
        'result' => [
            'name'           => $nama,
            'vehicle_key'    => $jenis,
            'vehicle_label'  => BBM_VEHICLES[$jenis]['label'],
            'manual'         => BBM_VEHICLES[$jenis]['consumption'] === null,
            'distance'       => $jarak,
            'trip'           => $perjalanan,
            'trip_label'     => label_perjalanan($perjalanan),
            'total_distance' => $jarakTotal,
            'consumption'    => $konsumsi['value'],
            'price'          => $harga['value'],
            'liters'         => $liter,
            'cost'           => $biaya,
        ],
    ];
}

/**
 * Hitung kebutuhan BBM dan total biaya.
 *
 * Jarak Total    = jarak awal (sekali jalan) atau jarak awal x 2 (pulang-pergi)
 * Kebutuhan BBM  = Jarak Total / Konsumsi BBM
 * Total Biaya    = Kebutuhan BBM x Harga BBM per liter
 *
 * @param array{name: string, vehicle: string, trip: string, distance: float, consumption: float, price: float} $input
 * @return array<string, mixed>
 */
function hitung_perjalanan(array $input): array
{
    $kendaraan = BBM_VEHICLES[$input['vehicle']] ?? null;
    if ($kendaraan === null) {
        throw new InvalidArgumentException('Jenis kendaraan tidak dikenal.');
    }

    $jarakTotal = $input['trip'] === 'pulang' ? $input['distance'] * 2 : $input['distance'];
    $liter      = $jarakTotal / $input['consumption'];
    $biaya      = $liter * $input['price'];

    return [
        'name'            => $input['name'],
        'vehicle_key'     => $input['vehicle'],
        'vehicle_label'   => $kendaraan['label'],
        'manual'          => $kendaraan['consumption'] === null,
        'distance'        => $input['distance'],
        'trip'            => $input['trip'],
        'trip_label'      => label_perjalanan($input['trip']),
        'total_distance'  => $jarakTotal,
        'consumption'     => $input['consumption'],
        'price'           => $input['price'],
        'liters'          => $liter,
        'cost'            => $biaya,
    ];
}
