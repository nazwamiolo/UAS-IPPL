# LAPORAN UAS — PENGUJIAN PERANGKAT LUNAK DENGAN BASIS PATH TESTING

**Aplikasi:** Estimasi Biaya BBM
**Fungsi yang diuji:** `hitungEstimasiBBM()` (`lib/functions.php` baris 384–462)
**Metode:** Basis Path Testing, Control Flow Graph (CFG), Cyclomatic Complexity

| Identitas | Keterangan |
| --- | --- |
| Nama | `[isi nama mahasiswa]` |
| NIM | `[isi NIM]` |
| Kelas | `[isi kelas]` |
| Mata kuliah | `[isi nama mata kuliah]` |
| Tautan aplikasi | `[isi tautan InfinityFree setelah deployment]` |
| Tautan repositori | https://github.com/nazwamiolo/UAS-IPPL |

---

## BAB I PENDAHULUAN

### 1.1 Latar Belakang

Aplikasi Estimasi Biaya BBM dikembangkan dari proyek UTS. Aplikasi ini menghitung jarak total, kebutuhan BBM dalam liter, dan total biaya perjalanan. Pengujian fungsional biasa (black box) belum menunjukkan apakah seluruh jalur logika di dalam fungsi perhitungan sudah diuji. Basis Path Testing dipakai untuk mengukur jumlah jalur independen dari kode dan membuat satu kasus uji untuk setiap jalur.

### 1.2 Tujuan

1. Menentukan fungsi dengan percabangan yang menjadi objek uji.
2. Membuat Control Flow Graph berdasarkan kode aktual.
3. Menghitung Cyclomatic Complexity dengan dua rumus.
4. Menyusun daftar jalur independen.
5. Menguji setiap jalur melalui antarmuka aplikasi dan mencatat hasil aktual.
6. Memperbaiki bug bila ditemukan dan menguji ulang.

### 1.3 Ruang Lingkup

Objek uji adalah fungsi `hitungEstimasiBBM()` yang menyatukan validasi dan perhitungan estimasi biaya BBM. Fitur lain (riwayat dan perbandingan kendaraan) tidak diuji dengan Basis Path pada laporan ini.

---

## BAB II DASAR TEORI

### 2.1 Basis Path Testing

Basis Path Testing adalah teknik pengujian white box yang menguji setiap jalur independen di dalam fungsi. Jumlah jalur independen yang harus diuji sama dengan nilai Cyclomatic Complexity.

### 2.2 Control Flow Graph (CFG)

CFG adalah graf berarah yang menggambarkan alur eksekusi program. Simpul (node) menyatakan pernyataan atau kondisi, dan sisi (edge) menyatakan perpindahan alur. Simpul keputusan memiliki dua sisi keluar: True dan False.

### 2.3 Cyclomatic Complexity

Cyclomatic Complexity (V(G)) dihitung dengan dua rumus:

```text
V(G) = E - N + 2P
V(G) = jumlah predicate node + 1
```

Keterangan: E = jumlah edge, N = jumlah node, P = jumlah komponen terhubung (untuk satu fungsi, P = 1).

---

## BAB III ANALISIS FUNGSI

### 3.1 Deskripsi aplikasi

Aplikasi Estimasi Biaya BBM dibuat dengan PHP Native, HTML, CSS, dan JavaScript, memakai MySQL untuk riwayat. Fitur utama:

1. Kalkulator Estimasi Biaya BBM.
2. Pilihan kendaraan: Motor Matic 45 km/liter, Motor Bebek 55 km/liter, Mobil Kecil 14 km/liter, Kendaraan Lainnya dengan konsumsi manual.
3. Perhitungan Sekali Jalan dan Pulang-Pergi.
4. Validasi input, tombol reset, dan tampilan hasil.
5. Riwayat perhitungan dan perbandingan dua kendaraan (fitur pengembangan).

Rumus perhitungan:

```text
Jarak Total   = Jarak (sekali jalan) atau Jarak x 2 (pulang-pergi)
Kebutuhan BBM = Jarak Total / Konsumsi BBM
Total Biaya   = Kebutuhan BBM x Harga BBM per liter
```

### 3.2 Fungsi yang diuji

| Atribut | Nilai |
| --- | --- |
| Nama fungsi | `hitungEstimasiBBM()` |
| File | `lib/functions.php` |
| Baris | 384–462 |
| Parameter | `array $data` (`name`, `vehicle`, `distance`, `trip`, `consumption`, `price`) |
| Nilai kembali | `valid`, `errors`, `result` |
| Tujuan | Validasi input dan hitung kebutuhan BBM serta total biaya |

Fungsi dipanggil oleh `index.php` baris 60. Fungsi memakai pola early return: setiap input yang tidak valid langsung mengembalikan pesan kesalahan, sehingga setiap percabangan punya satu cabang keluar.

### 3.3 Kode fungsi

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

    return ['valid' => true, 'errors' => [], 'result' => [ /* data hasil */ ]];
}
```

### 3.4 Daftar percabangan

| No | Baris | Kondisi | True | False |
| --- | --- | --- | --- | --- |
| P1 | 393 | Nama kosong | Error nama kosong | Lanjut |
| P2 | 397 | Nama > 60 karakter | Error nama terlalu panjang | Lanjut |
| P3 | 401 | Jenis kendaraan tidak ada di daftar | Error jenis kendaraan | Lanjut |
| P4 | 405 | Jarak kosong | Error jarak kosong | Lanjut |
| P5 | 410 | Jarak bukan angka | Error jarak bukan angka | Lanjut |
| P6 | 414 | Jarak < 1 km | Error jarak minimal | Lanjut |
| P7 | 418 | Jarak > 1.000 km | Error jarak maksimal | Lanjut |
| P8 | 422 | Jenis perjalanan tidak valid | Error jenis perjalanan | Lanjut |
| P9 | 427 | Konsumsi BBM tidak valid | Error konsumsi | Lanjut |
| P10 | 432 | Harga BBM tidak valid | Error harga | Lanjut |
| P11 | 437 | Perjalanan pulang-pergi | Jarak total = jarak x 2 | Jarak total = jarak |

Jumlah predicate node = 11.

---

## BAB IV CONTROL FLOW GRAPH DAN CYCLOMATIC COMPLEXITY

### 4.1 Control Flow Graph

Konvensi: satu simpul awal (N1) dan satu simpul akhir (N18). Semua pernyataan `return` diarahkan ke N18.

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

### 4.2 Keterangan simpul

| Simpul | Jenis | Baris | Keterangan |
| --- | --- | --- | --- |
| N1 | Awal | 384–385 | Mulai fungsi. |
| N2 | Proses | 386–391 | Ambil dan trim keenam input. |
| N3 | Keputusan | 393 | Nama kosong? |
| N4 | Keputusan | 397 | Panjang nama > 60? |
| N5 | Keputusan | 401 | Jenis kendaraan tidak ada di daftar? |
| N6 | Keputusan | 405 | Jarak kosong? |
| N7 | Keputusan | 409–410 | Jarak bukan angka? |
| N8 | Keputusan | 414 | Jarak < 1 km? |
| N9 | Keputusan | 418 | Jarak > 1.000 km? |
| N10 | Keputusan | 422 | Jenis perjalanan tidak valid? |
| N11 | Keputusan | 426–427 | Konsumsi BBM tidak valid? |
| N12 | Keputusan | 431–432 | Harga BBM tidak valid? |
| N13 | Proses | 436 | Jarak total = jarak. |
| N14 | Keputusan | 437 | Perjalanan = pulang? |
| N15 | Proses | 438 | Jarak total = jarak x 2. |
| N16 | Proses | 441–442 | Hitung liter dan biaya. |
| N17 | Proses | 444–461 | Kembalikan hasil valid. |
| N18 | Akhir | 394–462 | Semua return berakhir di sini. |

### 4.3 Jumlah node dan edge

- Jumlah node (N) = 18
- Jumlah edge (E) = 28
- Jumlah predicate node = 11
- P = 1

Daftar edge:

```text
N1→N2, N2→N3,
N3→N18 (T), N3→N4 (F),
N4→N18 (T), N4→N5 (F),
N5→N18 (T), N5→N6 (F),
N6→N18 (T), N6→N7 (F),
N7→N18 (T), N7→N8 (F),
N8→N18 (T), N8→N9 (F),
N9→N18 (T), N9→N10 (F),
N10→N18 (T), N10→N11 (F),
N11→N18 (T), N11→N12 (F),
N12→N18 (T), N12→N13 (F),
N13→N14,
N14→N15 (T), N14→N16 (F),
N15→N16, N16→N17, N17→N18
```

### 4.4 Cyclomatic Complexity

Rumus 1:

```text
V(G) = E - N + 2P
     = 28 - 18 + 2(1)
     = 12
```

Rumus 2:

```text
V(G) = predicate node + 1
     = 11 + 1
     = 12
```

Kedua rumus konsisten: **V(G) = 12**. Artinya ada **12 jalur independen** yang harus diuji.

---

## BAB V JALUR INDEPENDEN

| Jalur | Urutan node | Cabang | Dapat dijalankan? |
| --- | --- | --- | --- |
| 1 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(F)→N11(F)→N12(F)→N13→N14(F)→N16→N17→N18 | Semua valid, sekali jalan | Ya |
| 2 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(F)→N11(F)→N12(F)→N13→N14(T)→N15→N16→N17→N18 | Semua valid, pulang-pergi | Ya |
| 3 | N1→N2→N3(T)→N18 | Nama kosong | Ya |
| 4 | N1→N2→N3(F)→N4(T)→N18 | Nama > 60 karakter | Ya |
| 5 | N1→N2→N3(F)→N4(F)→N5(T)→N18 | Jenis kendaraan tidak dikenal | Ya |
| 6 | N1→N2→N3(F)→N4(F)→N5(F)→N6(T)→N18 | Jarak kosong | Ya |
| 7 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(T)→N18 | Jarak bukan angka | Ya |
| 8 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(T)→N18 | Jarak < 1 km | Ya |
| 9 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(T)→N18 | Jarak > 1.000 km | Ya |
| 10 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(T)→N18 | Jenis perjalanan tidak valid | Ya |
| 11 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(F)→N11(T)→N18 | Konsumsi BBM tidak valid | Ya |
| 12 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(F)→N11(F)→N12(T)→N18 | Harga BBM tidak valid | Ya |

Semua jalur dapat dijalankan. Tidak ada jalur mustahil, karena setiap percabangan True langsung menuju `return`.

---

## BAB VI PENGUJIAN

### 6.1 Metode pengujian

Pengujian dilakukan melalui antarmuka aplikasi:

1. Aplikasi dijalankan di `http://127.0.0.1:8010` dengan PHP 8.3.33.
2. Browser Chrome 158 headless membuka halaman kalkulator.
3. Semua kolom form diisi melalui DOM halaman.
4. Form dikirim dengan `HTMLFormElement.submit()` agar validasi JavaScript tidak menghentikan request; percabangan PHP benar-benar dieksekusi.
5. Hasil aktual dibaca dari halaman yang dirender server.
6. Screenshot diambil untuk setiap jalur dan disimpan di `bukti-pengujian-uas/jalur-N.png`.

Skrip: `tests/basis-path-ui-test.js`. Hasil mentah: `tests/hasil_basis_path.json`. Waktu eksekusi: 19 Desember 2026, 13:13 UTC (20:13 WIB).

Data tetap perjalanan: nama `Basis Path`, Motor Matic, konsumsi 40 km/liter, harga Rp10.000/liter, jarak 60 km. Satu input diubah pada setiap jalur.

### 6.2 Tabel hasil pengujian

| No | Jalur | Urutan Node | Input | Hasil yang Diharapkan | Hasil Aktual | Cabang yang Dilewati | Status |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | 1 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(F)→N11(F)→N12(F)→N13→N14(F)→N16→N17→N18 | 60 km, 40 km/liter, Rp10.000, Sekali Jalan | Jarak total 60 km; 1,5 liter; Rp15.000 | Jarak total 60 km; 1,5 liter; Rp15.000 | Semua False, sekali | Lulus |
| 2 | 2 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(F)→N11(F)→N12(F)→N13→N14(T)→N15→N16→N17→N18 | 60 km, 40 km/liter, Rp10.000, Pulang-Pergi | Jarak total 120 km; 3 liter; Rp30.000 | Jarak total 120 km; 3 liter; Rp30.000 | N14 True | Lulus |
| 3 | 3 | N1→N2→N3(T)→N18 | Nama kosong | Pesan "Nama kendaraan wajib diisi." | Pesan "Nama kendaraan wajib diisi." | N3 True | Lulus |
| 4 | 4 | N1→N2→N3(F)→N4(T)→N18 | Nama 61 karakter | Pesan "Nama kendaraan maksimal 60 karakter." | Pesan "Nama kendaraan maksimal 60 karakter." | N4 True | Lulus |
| 5 | 5 | N1→N2→N3(F)→N4(F)→N5(T)→N18 | Jenis "kapal" | Pesan "Silakan pilih jenis kendaraan." | Pesan "Silakan pilih jenis kendaraan." | N5 True | Lulus |
| 6 | 6 | N1→N2→N3(F)→N4(F)→N5(F)→N6(T)→N18 | Jarak kosong | Pesan "Jarak perjalanan wajib diisi." | Pesan "Jarak perjalanan wajib diisi." | N6 True | Lulus |
| 7 | 7 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(T)→N18 | Jarak "abc" | Pesan "Jarak harus berupa angka yang valid." | Pesan "Jarak harus berupa angka yang valid." | N7 True | Lulus |
| 8 | 8 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(T)→N18 | Jarak 0 km | Pesan "Jarak perjalanan minimal 1 km." | Pesan "Jarak perjalanan minimal 1 km." | N8 True | Lulus |
| 9 | 9 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(T)→N18 | Jarak 1001 km | Pesan "Jarak perjalanan maksimal 1.000 km." | Pesan "Jarak perjalanan maksimal 1.000 km." | N9 True | Lulus |
| 10 | 10 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(T)→N18 | Tanpa pilihan perjalanan | Pesan "Silakan pilih jenis perjalanan." | Pesan "Silakan pilih jenis perjalanan." | N10 True | Lulus |
| 11 | 11 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(F)→N11(T)→N18 | Konsumsi 0 km/liter | Pesan "Konsumsi BBM harus lebih besar dari 0 km/liter." | Pesan "Konsumsi BBM harus lebih besar dari 0 km/liter." | N11 True | Lulus |
| 12 | 12 | N1→N2→N3(F)→N4(F)→N5(F)→N6(F)→N7(F)→N8(F)→N9(F)→N10(F)→N11(F)→N12(T)→N18 | Harga Rp0 | Pesan "Harga BBM harus lebih besar dari 0." | Pesan "Harga BBM harus lebih besar dari 0." | N12 True | Lulus |

Ringkasan: **12 dari 12 jalur Lulus**. Pada semua jalur yang ditolak, kotak hasil (`#hasil`) tidak ditampilkan.

### 6.3 Bukti pengujian

Screenshot diambil otomatis saat pengujian. Berkas ada di `bukti-pengujian-uas/`:

```markdown
![Jalur 1](bukti-pengujian-uas/jalur-1.png)
![Jalur 2](bukti-pengujian-uas/jalur-2.png)
![Jalur 3](bukti-pengujian-uas/jalur-3.png)
![Jalur 4](bukti-pengujian-uas/jalur-4.png)
![Jalur 5](bukti-pengujian-uas/jalur-5.png)
![Jalur 6](bukti-pengujian-uas/jalur-6.png)
![Jalur 7](bukti-pengujian-uas/jalur-7.png)
![Jalur 8](bukti-pengujian-uas/jalur-8.png)
![Jalur 9](bukti-pengujian-uas/jalur-9.png)
![Jalur 10](bukti-pengujian-uas/jalur-10.png)
![Jalur 11](bukti-pengujian-uas/jalur-11.png)
![Jalur 12](bukti-pengujian-uas/jalur-12.png)
```

### 6.4 Pengujian ulang otomatis

```bash
php -S 127.0.0.1:8010 -t .
node tests/basis-path-ui-test.js
```

Lihat `DOKUMENTASI_UAS.md` untuk detail dan opsi `--base-url`.

---

## BAB VII PEMBAHASAN

### 7.1 Perilaku yang berhasil diperiksa

Semua percabangan pada fungsi `hitungEstimasiBBM()` sudah diuji: validasi nama (2 cabang), jenis kendaraan, jarak (4 cabang), jenis perjalanan, konsumsi, harga, serta perhitungan sekali jalan dan pulang-pergi.

### 7.2 Bug yang ditemukan

Tidak ada bug pada kedua belas jalur. Semua hasil aktual sesuai dengan hasil yang diharapkan.

Selama audit kode, ditemukan satu perubahan perilaku yang disengaja: sebelumnya halaman menampilkan semua pesan kesalahan sekaligus; sekarang halaman menampilkan pesan kesalahan pertama yang dikembalikan `hitungEstimasiBBM()`. Perubahan ini terjadi karena validasi digabung ke satu fungsi dengan pola early return agar CFG dan jalur independen dapat dihitung dengan jelas. Validasi tetap berjalan di server dan di JavaScript.

Tidak ada kode yang diubah hanya agar hasil pengujian terlihat Lulus.

### 7.3 Keterbatasan

- Validasi rinci di dalam `validasi_konsumsi()`, `validasi_harga()`, `validasi_nama_kendaraan()`, dan `validasi_jenis_kendaraan()` berada di fungsi lain, sehingga dihitung sebagai satu perkondisian pada fungsi yang diuji.
- Basis Path Testing tidak memeriksa nilai batas secara menyeluruh; pengujian batas sudah dilakukan terpisah pada halaman Pengujian (BVA).

---

## BAB VIII KESIMPULAN

1. Fungsi `hitungEstimasiBBM()` di `lib/functions.php` baris 384–462 memiliki **18 node**, **28 edge**, dan **11 predicate node**.
2. Cyclomatic Complexity dengan rumus `E - N + 2P` adalah `28 - 18 + 2 = 12`; dengan rumus `predicate + 1` adalah `11 + 1 = 12`. Hasilnya konsisten.
3. Terdapat **12 jalur independen**, semuanya dapat dijalankan.
4. Seluruh jalur diuji melalui antarmuka dan hasilnya **12 Lulus, 0 Gagal**.
5. Tiga fitur lama aplikasi tetap berfungsi. Halaman kalkulator, bandingkan, riwayat, dan pengujian merespons HTTP 200 setelah perubahan.
6. Aplikasi siap diunggah ke InfinityFree setelah database MySQL diisi sesuai data hosting.

### Tindak lanjut

1. Isi identitas mahasiswa dan tautan InfinityFree setelah deployment.
2. Konversi laporan ini ke PDF (lihat panduan di bawah).
3. Unggah perubahan ke repositori GitHub.

---

## LAMPIRAN — PANDUAN KONVERSI PDF

Laporan ini berupa Markdown (`LAPORAN_UAS.md`). Untuk mengubahnya menjadi PDF:

1. **PDF langsung dari Markdown (paling rapi untuk tabel dan Mermaid):**
   - Unduh ekstensi **Markdown PDF** di Visual Studio Code, buka `LAPORAN_UAS.md`, klik kanan → **Markdown PDF: Export (pdf)**.
   - Atau pakai situs/alat Markdown-to-PDF seperti <https://md-to-pdf.fly.dev> (Mermaid perlu dirender terpisah).
2. **Diagram Mermaid:** tempel blok `mermaid` di <https://mermaid.live>, ekspor PNG/SVG, lalu sisipkan gambarnya di laporan.
3. **PDF dari browser:** buka pratinjau Markdown di VS Code (`Ctrl+Shift+V`), tekan `Ctrl+P`, lalu pilih **Save as PDF**.
4. **PDF dari Word:** salin isi laporan ke Word, atur margin, lalu **File → Save As → PDF**.

Pastikan gambar di folder `bukti-pengujian-uas/` ikut tampil saat dikonversi (gunakan folder proyek yang sama).
