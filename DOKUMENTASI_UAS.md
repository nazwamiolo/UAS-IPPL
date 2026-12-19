# DOKUMENTASI UAS — ESTIMASI BIAYA BBM

Dokumen ini berisi analisis **Basis Path Testing** untuk fungsi `hitungEstimasiBBM()` pada aplikasi Estimasi Biaya BBM. Semua analisis, nomor baris, urutan node, dan hasil pengujian diambil dari kode aktual dan eksekusi nyata aplikasi.

> Catatan: nilai yang masih berupa placeholder ditulis dengan `[...]`. Isi nilai tersebut dengan data Anda sendiri. Jangan mengarang tautan atau hasil.

---

## 1. Identitas, Aplikasi, dan Fungsi

| Item | Keterangan |
| --- | --- |
| Nama mahasiswa | `[isi nama mahasiswa]` |
| NIM | `[isi NIM]` |
| Kelas | `[isi kelas]` |
| Nama aplikasi | Estimasi Biaya BBM |
| Tautan InfinityFree | `[isi setelah deployment berhasil]` |
| Tautan GitHub | https://github.com/nazwamiolo/UAS-IPPL |

### Deskripsi aplikasi

Estimasi Biaya BBM adalah aplikasi web PHP Native untuk menghitung kebutuhan bahan bakar dan estimasi biaya perjalanan. Pengguna mengisi nama kendaraan, memilih jenis kendaraan (Motor Matic 45 km/liter, Motor Bebek 55 km/liter, Mobil Kecil 14 km/liter, atau Kendaraan Lainnya dengan konsumsi manual), mengisi jarak 1–1.000 km, memilih jenis perjalanan (Sekali Jalan atau Pulang-Pergi), mengisi konsumsi BBM, dan mengisi harga BBM per liter. Aplikasi menampilkan jarak total, kebutuhan liter, dan total biaya. Hasil dapat disimpan ke riwayat MySQL. Ada juga fitur perbandingan dua kendaraan dan halaman dokumentasi pengujian BVA.

### Fungsi yang diuji

| Item | Keterangan |
| --- | --- |
| Nama fungsi | `hitungEstimasiBBM()` |
| Lokasi file | `lib/functions.php` |
| Nomor baris | 384–462 |
| Parameter | `array $data` dengan kunci `name`, `vehicle`, `distance`, `trip`, `consumption`, `price` |
| Nilai kembali | `array{valid: bool, errors: array<string,string>, result: ?array}` |
| Pemanggil | `index.php` baris 60, pada alur POST kalkulator |

### Tujuan fungsi

Fungsi ini menyatukan validasi dan perhitungan dalam satu alur:

1. Membaca dan merapikan input perjalanan.
2. Memeriksa nama kendaraan.
3. Memeriksa jenis kendaraan.
4. Memeriksa jarak (kosong, bukan angka, di bawah batas, di atas batas).
5. Memeriksa jenis perjalanan.
6. Memeriksa konsumsi BBM.
7. Memeriksa harga BBM.
8. Menghitung jarak total, kebutuhan liter, dan total biaya.
9. Mengembalikan hasil, atau pesan kesalahan pada field yang gagal.

### Perilaku yang diharapkan

| Kondisi input | Perilaku yang diharapkan |
| --- | --- |
| Nama kosong | Tolak, pesan "Nama kendaraan wajib diisi." |
| Nama lebih dari 60 karakter | Tolak, pesan "Nama kendaraan maksimal 60 karakter." |
| Jenis kendaraan tidak ada di daftar | Tolak, pesan "Silakan pilih jenis kendaraan." |
| Jarak kosong | Tolak, pesan "Jarak perjalanan wajib diisi." |
| Jarak bukan angka | Tolak, pesan "Jarak harus berupa angka yang valid." |
| Jarak kurang dari 1 km | Tolak, pesan "Jarak perjalanan minimal 1 km." |
| Jarak lebih dari 1.000 km | Tolak, pesan "Jarak perjalanan maksimal 1.000 km." |
| Jenis perjalanan bukan sekali/pulang | Tolak, pesan "Silakan pilih jenis perjalanan." |
| Konsumsi BBM kosong, bukan angka, atau ≤ 0 | Tolak dengan pesan dari `validasi_konsumsi()` |
| Harga BBM kosong, bukan angka, atau ≤ 0 | Tolak dengan pesan dari `validasi_harga()` |
| Semua input valid, sekali jalan | Terima, jarak total = jarak, liter = jarak ÷ konsumsi, biaya = liter × harga |
| Semua input valid, pulang-pergi | Terima, jarak total = jarak × 2, lalu hitung liter dan biaya |

### Daftar percabangan

| No | Baris | Percabangan (kode aktual) | Cabang True | Cabang False |
| --- | --- | --- | --- | --- |
| P1 | 393 | `if ($nama === '')` | return error nama kosong | lanjut ke P2 |
| P2 | 397 | `if (mb_strlen($nama, 'UTF-8') > BBM_NAMA_MAKS)` | return error nama terlalu panjang | lanjut ke P3 |
| P3 | 401 | `if (!array_key_exists($jenis, BBM_VEHICLES))` | return error jenis kendaraan | lanjut ke P4 |
| P4 | 405 | `if ($rawJarak === '')` | return error jarak kosong | lanjut ke P5 |
| P5 | 410 | `if ($jarak === null)` | return error jarak bukan angka | lanjut ke P6 |
| P6 | 414 | `if ($jarak < BBM_JARAK_MIN)` | return error jarak minimal | lanjut ke P7 |
| P7 | 418 | `if ($jarak > BBM_JARAK_MAX)` | return error jarak maksimal | lanjut ke P8 |
| P8 | 422 | `if (!in_array($perjalanan, ['sekali', 'pulang'], true))` | return error jenis perjalanan | lanjut ke P9 |
| P9 | 427 | `if ($konsumsi['error'] !== null)` | return error konsumsi | lanjut ke P10 |
| P10 | 432 | `if ($harga['error'] !== null)` | return error harga | lanjut ke hitung |
| P11 | 437 | `if ($perjalanan === 'pulang')` | jarak total = jarak × 2 | jarak total = jarak |

Jumlah predicate node = **11**.

### Kode fungsi (kutipan aktual)

```php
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
```

---

## 2. Graf Alur Kontrol dan Kompleksitas

### Konvensi penomoran

- Satu simpul awal (N1) dan satu simpul akhir (N18).
- Setiap pernyataan `return` diarahkan ke simpul akhir N18, sesuai konvensi CFG dengan satu simpul keluar.
- Simpul keputusan memakai tanda kurung kurawal pada Mermaid, cabang `True` dan `False` diberi label.

### Control Flow Graph (Mermaid)

```mermaid
flowchart TD
    N1([N1 Mulai: hitungEstimasiBBM]) --> N2[N2 Baca dan trim input]
    N2 --> N3{N3 nama = kosong?}
    N3 -- True --> N18([N18 Selesai / return])
    N3 -- False --> N4{N4 panjang nama > 60?}
    N4 -- True --> N18
    N4 -- False --> N5{N5 jenis kendaraan tidak ada di daftar?}
    N5 -- True --> N18
    N5 -- False --> N6{N6 jarak kosong?}
    N6 -- True --> N18
    N6 -- False --> N7{N7 jarak bukan angka?}
    N7 -- True --> N18
    N7 -- False --> N8{N8 jarak < 1 km?}
    N8 -- True --> N18
    N8 -- False --> N9{N9 jarak > 1.000 km?}
    N9 -- True --> N18
    N9 -- False --> N10{N10 jenis perjalanan tidak valid?}
    N10 -- True --> N18
    N10 -- False --> N11{N11 konsumsi BBM tidak valid?}
    N11 -- True --> N18
    N11 -- False --> N12{N12 harga BBM tidak valid?}
    N12 -- True --> N18
    N12 -- False --> N13[N13 jarak total = jarak]
    N13 --> N14{N14 perjalanan = pulang?}
    N14 -- True --> N15[N15 jarak total = jarak x 2]
    N14 -- False --> N16[N16 liter = jarak total / konsumsi; biaya = liter x harga]
    N15 --> N16
    N16 --> N17[N17 return hasil valid]
    N17 --> N18
```

### Penjelasan setiap simpul

| Simpul | Jenis | Baris | Penjelasan |
| --- | --- | --- | --- |
| N1 | Awal | 384–385 | Fungsi `hitungEstimasiBBM()` dipanggil. |
| N2 | Proses | 386–391 | Ambil `name`, `vehicle`, `distance`, `trip`, `consumption`, `price` lalu `trim`. |
| N3 | Keputusan | 393 | Nama kosong? True: return error nama kosong. |
| N4 | Keputusan | 397 | Panjang nama > 60 karakter? True: return error nama terlalu panjang. |
| N5 | Keputusan | 401 | Jenis kendaraan tidak ada di `BBM_VEHICLES`? True: return error jenis. |
| N6 | Keputusan | 405 | Jarak kosong? True: return error jarak kosong. |
| N7 | Keputusan | 409–410 | `angka_valid($rawJarak)` mengembalikan `null`? True: return error jarak bukan angka. |
| N8 | Keputusan | 414 | Jarak < 1 km? True: return error jarak minimal. |
| N9 | Keputusan | 418 | Jarak > 1.000 km? True: return error jarak maksimal. |
| N10 | Keputusan | 422 | Jenis perjalanan bukan `sekali`/`pulang`? True: return error perjalanan. |
| N11 | Keputusan | 426–427 | `validasi_konsumsi()` mengembalikan error? True: return error konsumsi. |
| N12 | Keputusan | 431–432 | `validasi_harga()` mengembalikan error? True: return error harga. |
| N13 | Proses | 436 | `$jarakTotal = $jarak`. |
| N14 | Keputusan | 437 | `$perjalanan === 'pulang'`? |
| N15 | Proses | 438 | `$jarakTotal = $jarak * 2`. |
| N16 | Proses | 441–442 | Hitung `$liter` dan `$biaya`. |
| N17 | Proses | 444–461 | Kembalikan `valid = true` beserta data hasil. |
| N18 | Akhir | 394, 398, 402, 406, 411, 415, 419, 423, 428, 433, 462 | Semua `return` (error maupun hasil) berakhir di sini. |

### Jumlah node dan edge

| Simpul | Edge | Keterangan |
| --- | --- | --- |
| N1 | N1 → N2 | Masuk |
| N2 | N2 → N3 | Proses |
| N3 | N3 → N18, N3 → N4 | Keputusan |
| N4 | N4 → N18, N4 → N5 | Keputusan |
| N5 | N5 → N18, N5 → N6 | Keputusan |
| N6 | N6 → N18, N6 → N7 | Keputusan |
| N7 | N7 → N18, N7 → N8 | Keputusan |
| N8 | N8 → N18, N8 → N9 | Keputusan |
| N9 | N9 → N18, N9 → N10 | Keputusan |
| N10 | N10 → N18, N10 → N11 | Keputusan |
| N11 | N11 → N18, N11 → N12 | Keputusan |
| N12 | N12 → N18, N12 → N13 | Keputusan |
| N13 | N13 → N14 | Proses |
| N14 | N14 → N15, N14 → N16 | Keputusan |
| N15 | N15 → N16 | Proses |
| N16 | N16 → N17 | Proses |
| N17 | N17 → N18 | Proses |
| N18 | — | Akhir |

| Ukuran | Nilai |
| --- | --- |
| Jumlah node (N) | **18** |
| Jumlah edge (E) | **28** |
| Jumlah predicate node | **11** |
| Jumlah komponen terhubung (P) | **1** |

---

## 3. Cyclomatic Complexity

### Rumus pertama

```text
V(G) = E - N + 2P
     = 28 - 18 + 2(1)
     = 12
```

### Rumus kedua

```text
V(G) = jumlah predicate node + 1
     = 11 + 1
     = 12
```

| Ukuran | Nilai |
| --- | --- |
| Jumlah node | 18 |
| Jumlah edge | 28 |
| Jumlah predicate node | 11 |
| Nilai P | 1 |
| V(G) rumus 1 | 12 |
| V(G) rumus 2 | 12 |
| Jumlah jalur independen | **12** |

Kedua rumus menghasilkan nilai yang sama, yaitu **12**. Fungsi ini punya 12 jalur independen.

---

## 4. Daftar Jalur Independen

Semua jalur di bawah dapat dijalankan. Tidak ada jalur mustahil, karena setiap cabang True langsung menuju `return` (N18) dan cabang False melanjutkan ke pemeriksaan berikutnya.

| Jalur | Urutan node | Cabang yang diambil |
| --- | --- | --- |
| 1 | N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(F) → N8(F) → N9(F) → N10(F) → N11(F) → N12(F) → N13 → N14(F) → N16 → N17 → N18 | Semua valid, sekali jalan |
| 2 | N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(F) → N8(F) → N9(F) → N10(F) → N11(F) → N12(F) → N13 → N14(T) → N15 → N16 → N17 → N18 | Semua valid, pulang-pergi |
| 3 | N1 → N2 → N3(T) → N18 | Nama kosong |
| 4 | N1 → N2 → N3(F) → N4(T) → N18 | Nama lebih dari 60 karakter |
| 5 | N1 → N2 → N3(F) → N4(F) → N5(T) → N18 | Jenis kendaraan tidak dikenal |
| 6 | N1 → N2 → N3(F) → N4(F) → N5(F) → N6(T) → N18 | Jarak kosong |
| 7 | N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(T) → N18 | Jarak bukan angka |
| 8 | N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(F) → N8(T) → N18 | Jarak kurang dari 1 km |
| 9 | N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(F) → N8(F) → N9(T) → N18 | Jarak lebih dari 1.000 km |
| 10 | N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(F) → N8(F) → N9(F) → N10(T) → N18 | Jenis perjalanan tidak valid |
| 11 | N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(F) → N8(F) → N9(F) → N10(F) → N11(T) → N18 | Konsumsi BBM tidak valid |
| 12 | N1 → N2 → N3(F) → N4(F) → N5(F) → N6(F) → N7(F) → N8(F) → N9(F) → N10(F) → N11(F) → N12(T) → N18 | Harga BBM tidak valid |

Jumlah jalur = 12, sama dengan V(G).

---

## 5. Tabel Pengujian dan Hasil Aktual

Pengujian dijalankan **19 Desember 2026, 13:13 UTC (20:13 WIB)** melalui antarmuka aplikasi di `http://127.0.0.1:8010` memakai Chrome 158 headless dan skrip `tests/basis-path-ui-test.js` (Node.js + Chrome DevTools Protocol). Semua kolom form diisi lewat DOM. Form dikirim dengan `HTMLFormElement.submit()` agar validasi JavaScript tidak menghentikan request dan percabangan PHP benar-benar dijalankan di server. Hasil aktual dibaca dari halaman yang dirender server. Data mentah: `tests/hasil_basis_path.json`.

| No | Jalur | Urutan Node | Input | Hasil yang Diharapkan | Hasil Aktual | Cabang yang Dilewati | Status | Bukti |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | 1 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(F)→N11(F)→N12(F)→N13→N14(F)→N16→N17→N18 | Basis Path, Motor Matic, 60 km, 40 km/liter, Rp10.000, Sekali Jalan | Diterima. Jarak total 60 km; 1,5 liter; Rp15.000. | Diterima. Jarak total 60 km; 1,5 liter; Rp15.000. | Semua False, sekali jalan | **Lulus** | `bukti-pengujian-uas/jalur-1.png` |
| 2 | 2 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(F)→N11(F)→N12(F)→N13→N14(T)→N15→N16→N17→N18 | Basis Path, Motor Matic, 60 km, 40 km/liter, Rp10.000, Pulang-Pergi | Diterima. Jarak total 120 km; 3 liter; Rp30.000. | Diterima. Jarak total 120 km; 3 liter; Rp30.000. | N14 True (pulang) | **Lulus** | `bukti-pengujian-uas/jalur-2.png` |
| 3 | 3 | N1→N2→N3(T)→N18 | Nama kosong, 60 km, 40 km/liter, Rp10.000, sekali | Ditolak: "Nama kendaraan wajib diisi." | Ditolak: "Nama kendaraan wajib diisi."; hasil tidak tampil | N3 True | **Lulus** | `bukti-pengujian-uas/jalur-3.png` |
| 4 | 4 | N1→N2→N3(F)→N4(T)→N18 | Nama 61 karakter, 60 km, 40 km/liter, Rp10.000, sekali | Ditolak: "Nama kendaraan maksimal 60 karakter." | Ditolak: "Nama kendaraan maksimal 60 karakter."; hasil tidak tampil | N4 True | **Lulus** | `bukti-pengujian-uas/jalur-4.png` |
| 5 | 5 | N1→N2→N3(F)→N4(F)→N5(T)→N18 | Basis Path, jenis "kapal", 60 km, 40 km/liter, Rp10.000, sekali | Ditolak: "Silakan pilih jenis kendaraan." | Ditolak: "Silakan pilih jenis kendaraan."; hasil tidak tampil | N5 True | **Lulus** | `bukti-pengujian-uas/jalur-5.png` |
| 6 | 6 | N1→N2→N3(F)→N4(F)→N5(F)→N6(T)→N18 | Basis Path, jarak kosong, 40 km/liter, Rp10.000, sekali | Ditolak: "Jarak perjalanan wajib diisi." | Ditolak: "Jarak perjalanan wajib diisi."; hasil tidak tampil | N6 True | **Lulus** | `bukti-pengujian-uas/jalur-6.png` |
| 7 | 7 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(T)→N18 | Basis Path, jarak "abc", 40 km/liter, Rp10.000, sekali | Ditolak: "Jarak harus berupa angka yang valid." | Ditolak: "Jarak harus berupa angka yang valid."; hasil tidak tampil | N7 True | **Lulus** | `bukti-pengujian-uas/jalur-7.png` |
| 8 | 8 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(T)→N18 | Basis Path, jarak 0 km, 40 km/liter, Rp10.000, sekali | Ditolak: "Jarak perjalanan minimal 1 km." | Ditolak: "Jarak perjalanan minimal 1 km."; hasil tidak tampil | N8 True | **Lulus** | `bukti-pengujian-uas/jalur-8.png` |
| 9 | 9 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(T)→N18 | Basis Path, jarak 1001 km, 40 km/liter, Rp10.000, sekali | Ditolak: "Jarak perjalanan maksimal 1.000 km." | Ditolak: "Jarak perjalanan maksimal 1.000 km."; hasil tidak tampil | N9 True | **Lulus** | `bukti-pengujian-uas/jalur-9.png` |
| 10 | 10 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(T)→N18 | Basis Path, 60 km, 40 km/liter, Rp10.000, tanpa pilihan perjalanan | Ditolak: "Silakan pilih jenis perjalanan." | Ditolak: "Silakan pilih jenis perjalanan."; hasil tidak tampil | N10 True | **Lulus** | `bukti-pengujian-uas/jalur-10.png` |
| 11 | 11 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(F)→N11(T)→N18 | Basis Path, 60 km, konsumsi 0 km/liter, Rp10.000, sekali | Ditolak: "Konsumsi BBM harus lebih besar dari 0 km/liter." | Ditolak: "Konsumsi BBM harus lebih besar dari 0 km/liter."; hasil tidak tampil | N11 True | **Lulus** | `bukti-pengujian-uas/jalur-11.png` |
| 12 | 12 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(F)→N11(F)→N12(T)→N18 | Basis Path, 60 km, 40 km/liter, harga Rp0, sekali | Ditolak: "Harga BBM harus lebih besar dari 0." | Ditolak: "Harga BBM harus lebih besar dari 0."; hasil tidak tampil | N12 True | **Lulus** | `bukti-pengujian-uas/jalur-12.png` |

Ringkasan: **12 dari 12 jalur Lulus**.

### Screenshot bukti pengujian

Screenshot diambil otomatis oleh skrip pada saat setiap jalur dieksekusi, lalu disimpan di `bukti-pengujian-uas/`:

| Jalur | Berkas | Isi yang terlihat |
| --- | --- | --- |
| 1 | `jalur-1.png` | Hasil Rp15.000, 1,5 liter, jarak total 60 km. |
| 2 | `jalur-2.png` | Hasil Rp30.000, 3 liter, jarak total 120 km. |
| 3 | `jalur-3.png` | Pesan nama kendaraan wajib diisi. |
| 4 | `jalur-4.png` | Pesan nama kendaraan maksimal 60 karakter. |
| 5 | `jalur-5.png` | Pesan silakan pilih jenis kendaraan. |
| 6 | `jalur-6.png` | Pesan jarak perjalanan wajib diisi. |
| 7 | `jalur-7.png` | Pesan jarak harus berupa angka yang valid. |
| 8 | `jalur-8.png` | Pesan jarak perjalanan minimal 1 km. |
| 9 | `jalur-9.png` | Pesan jarak perjalanan maksimal 1.000 km. |
| 10 | `jalur-10.png` | Pesan silakan pilih jenis perjalanan. |
| 11 | `jalur-11.png` | Pesan konsumsi BBM harus lebih besar dari 0. |
| 12 | `jalur-12.png` | Pesan harga BBM harus lebih besar dari 0. |

Untuk menampilkan gambar di laporan, gunakan tautan relatif, misalnya:

```markdown
![Bukti jalur 1](bukti-pengujian-uas/jalur-1.png)
```

### Cara menjalankan ulang pengujian

Prasyarat: PHP 8 (Laragon), Node.js 22+, dan Google Chrome.

```bash
# terminal 1, dari folder proyek
php -S 127.0.0.1:8010 -t .

# terminal 2, dari folder proyek
node tests/basis-path-ui-test.js
```

Untuk alamat Laragon:

```bash
node tests/basis-path-ui-test.js --base-url=http://localhost/estimasi-biaya-bbm
```

Skrip menulis ulang `tests/hasil_basis_path.json` dan semua screenshot di `bukti-pengujian-uas/`. Skrip keluar dengan kode 1 bila ada jalur yang Gagal.

### Jalur yang tidak dapat dijalankan

Tidak ada. Kedua belas jalur independen sudah dieksekusi dan Lulus.

---

## 6. Kesimpulan dan Tindak Lanjut

### Perilaku fungsi yang berhasil diperiksa

- Nama kendaraan: kosong dan terlalu panjang.
- Jenis kendaraan: tidak ada di daftar.
- Jarak: kosong, bukan angka, di bawah 1 km, di atas 1.000 km.
- Jenis perjalanan: tidak valid.
- Konsumsi BBM: tidak valid (0 km/liter).
- Harga BBM: tidak valid (Rp0).
- Perhitungan valid: sekali jalan (Rp15.000) dan pulang-pergi (Rp30.000).

### Hasil pengujian

12 jalur independen diuji melalui antarmuka. Hasil: **12 Lulus, 0 Gagal**. Nilai V(G) = 12 sesuai dengan jumlah jalur yang diuji.

### Bug yang ditemukan

Tidak ada bug pada kedua belas jalur. Semua hasil aktual sama dengan hasil yang diharapkan.

Satu catatan perubahan perilaku: sebelum UAS, `index.php` menampilkan semua pesan kesalahan sekaligus. Setelah validasi dipindahkan ke `hitungEstimasiBBM()` dengan pola early return, halaman menampilkan pesan kesalahan pertama saja. Perubahan ini disengaja agar alur fungsi mudah dianalisis dengan Basis Path Testing. Validasi tetap berjalan di server dan di JavaScript.

### Perbaikan kode

Tidak ada perbaikan bug. Perubahan kode pada UAS:

- Menambahkan `hitungEstimasiBBM()` di `lib/functions.php` (baris 384–462).
- `index.php` memakai fungsi tersebut pada alur POST (baris 60).
- Menambahkan `tests/basis-path-ui-test.js` dan `tests/hasil_basis_path.json`.
- Menambahkan folder `bukti-pengujian-uas/`.

### Kesimpulan keseluruhan

Fungsi `hitungEstimasiBBM()` punya 18 node, 28 edge, dan 11 predicate node. Cyclomatic Complexity = 12 dari kedua rumus. Kedua belas jalur independen dapat dijalankan dan semuanya Lulus. Tiga fitur lama (kalkulator, riwayat, perbandingan) tetap berjalan; halaman kalkulator, bandingkan, riwayat, dan pengujian merespons HTTP 200 setelah perubahan.

---

## 7. Deployment ke InfinityFree

1. Buat akun di <https://infinityfree.com>, lalu buat hosting baru.
2. Buat subdomain, misalnya `estimasi-bbm.infinityfreeapp.com`.
3. Buka **Control Panel** → **File Manager** (atau hubungkan lewat FTP dengan data dari panel).
4. Masuk ke folder `htdocs`.
5. Unggah seluruh isi folder `estimasi-biaya-bbm` (bukan foldernya) sehingga `index.php` berada langsung di `htdocs/index.php`.
6. Buat database MySQL di panel InfinityFree, lalu isi `config/database.php` (atau environment variable `BBM_DB_HOST`, `BBM_DB_PORT`, `BBM_DB_NAME`, `BBM_DB_USER`, `BBM_DB_PASS`) dengan data dari panel. Alternatif: impor `database/schema.sql` lewat phpMyAdmin.
7. Buka `http://[subdomain-anda]/index.php` dan uji ketiga fitur.
8. Isi tautan aplikasi pada Bagian 1 hanya setelah aplikasi benar-benar terbuka.

Catatan kompatibilitas: aplikasi memakai PHP 8, PDO MySQL, `declare(strict_types=1)`, `mb_strlen`, dan `random_bytes`. Semua tersedia di hosting InfinityFree. Tidak ada Composer atau framework.

## 8. GitHub

Repositori: https://github.com/nazwamiolo/UAS-IPPL

Berkas yang perlu diunggah: kode aplikasi, `README.md`, `DOKUMENTASI_UAS.md`, `LAPORAN_UAS.md`, `tests/`, `bukti-pengujian-uas/`, dan `dokumentasi-ai/`.

## 9. Lampiran Chat AI

Salinan sesi Freebuff disimpan di folder `dokumentasi-ai/`. Tidak ada password, API key, atau token di dalamnya. Bila ada informasi rahasia, ganti dengan `[disembunyikan]`.
