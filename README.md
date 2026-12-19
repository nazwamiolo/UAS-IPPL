# Estimasi Biaya BBM

Aplikasi web untuk memperkirakan kebutuhan bahan bakar (BBM) dan biaya perjalanan, menyimpan riwayat perhitungan, serta membandingkan biaya dua kendaraan. Dibuat dengan **PHP Native**, **MySQL (PDO)**, HTML5, CSS3, dan JavaScript vanilla **tanpa framework**.

![Status](https://img.shields.io/badge/status-aktif-047857)
![PHP](https://img.shields.io/badge/PHP-Native%208-777BB4)
![MySQL](https://img.shields.io/badge/database-MySQL%208-00758F)

---

## 1. Nama Aplikasi

**Estimasi Biaya BBM**

## 2. Deskripsi Aplikasi

Estimasi Biaya BBM adalah aplikasi web yang membantu pengendara menghitung:

- jarak total perjalanan,
- kebutuhan BBM dalam liter,
- total estimasi biaya BBM dalam Rupiah,
- riwayat perhitungan yang tersimpan di database MySQL,
- perbandingan biaya BBM dua kendaraan untuk perjalanan yang sama.

Pengguna mengisi nama kendaraan, memilih jenis kendaraan, menentukan jarak, jenis perjalanan (sekali jalan atau pulang-pergi), konsumsi BBM, dan harga BBM per liter. Aplikasi menghitung dengan rumus yang sama untuk semua fitur, menampilkan notifikasi keberhasilan/kegagalan, dan menyediakan halaman khusus untuk dokumentasi pengujian **Boundary Value Analysis (BVA)**.

## 3. Masalah yang Diselesaikan

Banyak pengendara memperkirakan biaya bensin hanya berdasarkan perkiraan pribadi. Akibatnya:

- uang yang disiapkan bisa kurang,
- anggaran perjalanan menjadi tidak jelas,
- pengendara tidak tahu berapa liter BBM yang sebenarnya dibutuhkan,
- perhitungan yang pernah dibuat tidak tersimpan dan sulit dibandingkan,
- pengendara tidak tahu kendaraan mana yang lebih hemat untuk rute yang sama.

Aplikasi ini menghitung estimasi secara terukur, menyimpan hasil ke database, dan menyajikan perbandingan dua kendaraan agar keputusan perjalanan lebih mudah diambil.

## 4. Tujuan Aplikasi

- Membantu pengendara memperkirakan jumlah BBM dan biaya bensin sebelum perjalanan.
- Menyimpan riwayat perhitungan agar dapat dilihat kembali, diubah nama kendaraannya, atau dihapus.
- Membandingkan dua kendaraan dengan jarak, jenis perjalanan, dan harga BBM yang sama agar perbandingan adil.
- Menerapkan validasi input yang konsisten di frontend dan backend, termasuk batas jarak **1–1.000 km**.
- Menyediakan bukti pengujian BVA yang dapat dijalankan ulang melalui antarmuka aplikasi.

## 5. Aktor / Pengguna

Aplikasi hanya memiliki **satu aktor**, yaitu **Pengguna** (mahasiswa, pekerja, pengendara motor, pengemudi mobil). Tidak ada login, registrasi, atau dashboard admin. Semua riwayat tersimpan di database lokal aplikasi.

## 6. Fitur Utama

### Fitur 1 — Kalkulator Estimasi Biaya BBM

- Input **Nama Kendaraan** (wajib, maksimal 60 karakter), misalnya "Honda Beat".
- Pilihan **Jenis Kendaraan** dengan konsumsi otomatis:
  - Motor Matic — 45 km/liter
  - Motor Bebek — 55 km/liter
  - Mobil Kecil — 14 km/liter
  - Kendaraan Lainnya — konsumsi diisi manual
- Input **Jarak Perjalanan** (1–1.000 km) dan **Jenis Perjalanan** (Sekali Jalan / Pulang-Pergi).
- Input **Konsumsi BBM** (km/liter, otomatis terisi tetapi dapat diubah manual).
- Input **Harga BBM per Liter** dengan pratinjau format Rupiah.
- Tombol **Hitung Estimasi** dan **Reset**.
- Hasil menampilkan total biaya paling menonjol, kebutuhan liter, nama/jenis kendaraan, jarak total, konsumsi, dan harga.
- Tombol **Simpan ke Riwayat** menyimpan hasil ke database MySQL lalu membuka halaman detail riwayat.
- Validasi ganda (JavaScript dan PHP) untuk input kosong, bukan angka, nol/negatif, di bawah 1 km, di atas 1.000 km, dan nama yang terlalu panjang.
- Format Rupiah Indonesia (`Rp30.000`) dan liter maksimal 2 desimal (`3 liter`, `1,33 liter`).

### Fitur 2 — Riwayat Perhitungan BBM

- Menyimpan hasil perhitungan ke tabel MySQL `riwayat_perhitungan`.
- Daftar riwayat menampilkan nama kendaraan, jenis kendaraan, jarak, jenis perjalanan, harga BBM, konsumsi, kebutuhan BBM, total biaya, dan tanggal perhitungan.
- Statistik ringkas: jumlah riwayat, total estimasi biaya, dan waktu riwayat terakhir.
- **Detail riwayat** menampilkan rincian lengkap dan langkah perhitungan.
- **Ubah nama kendaraan** pada detail riwayat (bagian *Update* dari CRUD).
- **Hapus** satu riwayat atau **Hapus Semua** dengan dialog konfirmasi.
- Notifikasi sukses/gagal setelah simpan, ubah, dan hapus.

### Fitur 3 — Perbandingan Biaya BBM Dua Kendaraan

- Input dua kendaraan (Kendaraan A dan Kendaraan B): nama, jenis, dan konsumsi BBM (otomatis terisi, bisa diubah).
- Satu data perjalanan bersama: jarak (1–1.000 km), jenis perjalanan, dan harga BBM per liter.
- Hasil berdampingan: total biaya dan kebutuhan liter masing-masing kendaraan.
- Informasi kendaraan yang **lebih hemat BBM** dan **selisih biaya dalam Rupiah**.
- Jika konsumsi/biaya keduanya sama, aplikasi menampilkan "Kedua kendaraan sama hemat" dengan selisih `Rp0`.
- Validasi frontend dan backend, tombol reset, serta notifikasi error yang jelas.

### Fitur Pendukung

- Navigasi konsisten di semua halaman: **Kalkulator**, **Bandingkan**, **Riwayat**, **Pengujian**.
- Halaman **Pengujian** berisi aturan batas, data tetap, tabel hasil BVA, tautan cepat untuk menjalankan ketiga kasus melalui kalkulator, dan langkah mengambil screenshot.
- Tampilan responsif untuk desktop dan ponsel (termasuk tabel riwayat/BVA yang berubah menjadi kartu bertumpuk di layar sempit).
- Proteksi CSRF pada semua form POST dan escaping HTML pada semua output.

## 7. Teknologi yang Digunakan

| Teknologi | Fungsi |
| --- | --- |
| PHP Native 8 | Logika halaman, validasi server, perhitungan, sesi, CSRF, dan akses database |
| MySQL 8 + PDO | Menyimpan dan mengelola riwayat perhitungan (prepared statements) |
| HTML5 | Struktur halaman dan formulir |
| CSS3 | Tampilan emerald minimalis, kartu, tabel, dan media query responsif |
| JavaScript (vanilla) | Validasi klien, autofill konsumsi, pratinjau harga, reset, konfirmasi hapus, scroll ke hasil |
| Node.js + Chrome DevTools Protocol | Menjalankan pengujian BVA melalui antarmuka browser (opsional, untuk bukti pengujian) |
| Laragon | Lingkungan lokal (Apache + PHP + MySQL) |

Tidak menggunakan Laravel, Composer, Bootstrap, atau library eksternal di sisi frontend.

## 8. Rumus Perhitungan

```text
Jarak Total     = Jarak (sekali jalan)
                = Jarak × 2 (pulang-pergi)

Kebutuhan BBM   = Jarak Total ÷ Konsumsi BBM (km/liter)

Total Biaya     = Kebutuhan BBM × Harga BBM per Liter
```

Contoh wajib:

- Nama kendaraan: Honda Beat
- Jenis kendaraan: Motor Matic
- Jarak: 60 km
- Jenis perjalanan: Pulang-Pergi
- Konsumsi: 40 km/liter
- Harga: Rp10.000/liter

```text
Jarak Total    = 60 × 2 = 120 km
Kebutuhan BBM  = 120 ÷ 40 = 3 liter
Total Biaya    = 3 × 10.000 = Rp30.000
```

Catatan: liter ditampilkan maksimal 2 desimal. Total biaya dihitung dari nilai liter penuh sebelum pembulatan tampilan.

## 9. Struktur Folder dan Daftar File

```text
estimasi-biaya-bbm/
├── index.php              # Fitur 1: kalkulator, validasi, hitung, simpan ke riwayat
├── riwayat.php            # Fitur 2: daftar riwayat, hapus satu, hapus semua (Read/Delete)
├── riwayat_detail.php     # Fitur 2: detail, ubah nama kendaraan, hapus (Read/Update/Delete)
├── bandingkan.php         # Fitur 3: perbandingan dua kendaraan
├── pengujian.php          # Dokumentasi BVA + hasil aktual + tautan cepat uji
├── DOKUMENTASI_UAS.md     # Basis Path Testing: CFG, Cyclomatic Complexity, jalur, hasil
├── LAPORAN_UAS.md         # Laporan UAS siap konversi PDF
├── bukti-pengujian-uas/   # Screenshot jalur-1.png s.d. jalur-12.png
├── dokumentasi-ai/        # Salinan sesi Freebuff yang disamarkan
├── style.css              # Seluruh tampilan, tema emerald, responsif
├── script.js              # Validasi klien, autofill, pratinjau, reset, konfirmasi hapus
├── config/
│   └── database.php       # Konfigurasi koneksi MySQL (bawaan Laragon)
├── database/
│   └── schema.sql         # Skema database & tabel untuk impor manual
├── lib/
│   ├── database.php       # Koneksi PDO + CRUD riwayat_perhitungan
│   └── functions.php      # Sesi, CSRF, flash, format, validasi, hitungEstimasiBBM(), hitung_perjalanan()
├── partials/
│   ├── header.php         # Head, header, navigasi, wadah notifikasi
│   └── footer.php         # Footer + pemuatan script.js
├── tests/
│   ├── bva-ui-test.js          # Skrip pengujian BVA melalui antarmuka (headless Chrome)
│   ├── hasil_bva.json          # Hasil aktual eksekusi BVA (dibaca oleh pengujian.php)
│   ├── basis-path-ui-test.js   # Skrip pengujian 12 jalur Basis Path melalui antarmuka
│   └── hasil_basis_path.json   # Hasil aktual eksekusi Basis Path
└── README.md              # Dokumentasi ini
```

Perubahan dari versi sebelumnya: `index.php`, `script.js`, `style.css`, dan `README.md` diperbarui; file dan folder lain di atas ditambahkan. Fitur kalkulator lama tetap dipertahankan dan dikembangkan.

## 10. Cara Menjalankan Aplikasi di Laragon

### Langkah utama

1. Pastikan **Laragon** sudah terpasang. Jalankan Laragon lalu klik **Start All** agar **Apache** dan **MySQL** aktif.
2. Salin folder `estimasi-biaya-bbm` ke folder web Laragon:
   - Default: `C:\laragon\www\estimasi-biaya-bbm\`
   - Jika proyek masih di `C:\TUGAS 3 FIX IPPL\estimasi-biaya-bbm`, salin folder tersebut ke `C:\laragon\www\`.
3. Buka browser dan akses:

   ```text
   http://localhost/estimasi-biaya-bbm/
   ```

4. Saat halaman pertama kali dibuka, aplikasi otomatis membuat database `estimasi_biaya_bbm` dan tabel `riwayat_perhitungan` melalui PDO.
5. Jika MySQL Laragon memakai password atau user berbeda, sesuaikan `config/database.php`:

   ```php
   'host'     => '127.0.0.1',
   'port'     => '3306',
   'database' => 'estimasi_biaya_bbm',
   'username' => 'root',
   'password' => '',
   ```

   Nilai juga dapat diganti lewat environment variable `BBM_DB_HOST`, `BBM_DB_PORT`, `BBM_DB_NAME`, `BBM_DB_USER`, dan `BBM_DB_PASS`.

### Impor manual (opsional)

Jika ingin membuat database lewat phpMyAdmin/HeidiSQL, impor file `database/schema.sql`. Aplikasi tetap dapat berjalan tanpa impor manual karena database dan tabel dibuat otomatis.

### Alternatif tanpa Laragon

Jalankan dari folder proyek (folder yang berisi `index.php`):

```bash
php -S 127.0.0.1:8000
```

Lalu buka <http://127.0.0.1:8000>. Pastikan MySQL sudah berjalan di port 3306. Jika dijalankan dari folder induk:

```bash
php -S 127.0.0.1:8000 -t estimasi-biaya-bbm
```

## 11. Petunjuk Menjalankan Setiap Fitur

### A. Kalkulator Estimasi Biaya BBM

1. Buka menu **Kalkulator**.
2. Isi **Nama Kendaraan**, misalnya `Honda Beat`.
3. Pilih **Jenis Kendaraan** (konsumsi otomatis terisi dan tetap bisa diubah).
4. Isi **Jarak Perjalanan** antara 1 dan 1.000 km.
5. Pilih **Sekali Jalan** atau **Pulang-Pergi**.
6. Periksa/ubah **Konsumsi BBM**, lalu isi **Harga BBM per Liter**.
7. Klik **Hitung Estimasi**. Hasil muncul di bawah form dengan total biaya paling menonjol.
8. Klik **Simpan ke Riwayat** untuk menyimpan hasil ke database. Aplikasi membuka halaman detail dengan notifikasi sukses.
9. Klik **Reset** untuk mengosongkan form dan menghilangkan hasil.

### B. Riwayat Perhitungan

1. Buka menu **Riwayat**.
2. Daftar riwayat menampilkan data yang pernah disimpan.
3. Klik **Detail** untuk melihat rincian dan langkah perhitungan.
4. Di halaman detail, ubah nama kendaraan lalu klik **Simpan Perubahan** untuk menguji bagian *Update*.
5. Klik **Hapus Riwayat** (atau **Hapus** pada baris daftar) lalu setujui dialog konfirmasi. Data terhapus dari database dan notifikasi sukses muncul.
6. Tombol **Hapus Semua** menghapus seluruh riwayat.

### C. Perbandingan Dua Kendaraan

1. Buka menu **Bandingkan**.
2. Isi data perjalanan bersama: jarak, jenis perjalanan, dan harga BBM.
3. Isi Kendaraan A dan Kendaraan B (nama, jenis, konsumsi).
4. Klik **Bandingkan Sekarang**.
5. Contoh: jarak 100 km, sekali jalan, harga Rp10.000/liter; Honda Beat 40 km/liter vs Yamaha Jupiter 55 km/liter:
   - Honda Beat: 2,5 liter → **Rp25.000**
   - Yamaha Jupiter: 1,82 liter → **Rp18.182**
   - Hasil: Yamaha Jupiter lebih hemat **Rp6.818**.

### D. Halaman Pengujian BVA

1. Buka menu **Pengujian**.
2. Halaman menampilkan aturan batas, data tetap, tabel hasil aktual, dan tiga tautan cepat.
3. Klik **Buka Kalkulator BVA 1/2/3**, lalu tekan **Hitung Estimasi** untuk melihat perilaku aplikasi dan mengambil screenshot.

## 12. Pengujian Boundary Value Analysis (BVA)

Fitur yang diuji: **Kalkulator Estimasi Biaya BBM**, input **jarak perjalanan**.

### Aturan batas

- Jarak minimum: **1 km**.
- Jarak maksimum: **1.000 km**.
- Input harus berupa angka positif.
- Sistem hanya menerima jarak dalam rentang **1–1.000 km**.

Validasi diterapkan di dua tempat:

- Frontend: `script.js` → `pesanJarak()` pada event submit form.
- Backend: `lib/functions.php` → `validasi_jarak()`, dipanggil oleh `index.php`, `bandingkan.php`.

Pesan validasi backend:

- Kosong: `Jarak perjalanan wajib diisi.`
- Bukan angka: `Jarak harus berupa angka yang valid.`
- Di bawah 1 km: `Jarak perjalanan minimal 1 km.`
- Di atas 1.000 km: `Jarak perjalanan maksimal 1.000 km.`

### Data tetap

| Data | Nilai |
| --- | --- |
| Nama Kendaraan | Uji BVA |
| Jenis Kendaraan | Motor Matic |
| Konsumsi BBM | 40 km/liter (diubah manual) |
| Harga BBM | Rp10.000/liter |
| Jenis Perjalanan | Sekali Jalan |
| Nilai yang divariasikan | Jarak: 0, 1, dan 2 km |

### Tabel hasil pengujian aktual

Hasil di bawah ini berasal dari eksekusi nyata aplikasi melalui antarmuka browser. Pengujian dijalankan pada **17 Desember 2026, 15:26 WIB** memakai `tests/bva-ui-test.js` (Node.js + Chrome 158 headless). Semua kolom form diisi melalui DOM halaman, tombol **Hitung Estimasi** diklik di browser, lalu hasil dibaca dari halaman. Data mentah tersimpan di `tests/hasil_bva.json`.

| Nomor Kasus Uji | Nilai Input | Hasil yang Diharapkan | Hasil Aktual | Status | Keterangan |
| --- | --- | --- | --- | --- | --- |
| BVA 1 | 0 km | Ditolak karena di bawah batas minimum. Munculkan pesan validasi. | Ditolak. Pesan validasi: "Jarak perjalanan minimal 1 km.". Hasil perhitungan tidak ditampilkan. | **Lulus** | Validasi JavaScript menghentikan pengiriman form. Tidak ada elemen hasil (`#hasil`) di halaman. |
| BVA 2 | 1 km | Diterima karena tepat pada batas minimum. Sistem melakukan perhitungan. | Diterima. Jarak total 1 km; kebutuhan BBM 0,03 liter; total biaya Rp250. | **Lulus** | Form dikirim ke server (POST), validasi backend lolos, dan hasil ditampilkan di bawah form. |
| BVA 3 | 2 km | Diterima karena berada di atas batas minimum. Sistem melakukan perhitungan. | Diterima. Jarak total 2 km; kebutuhan BBM 0,05 liter; total biaya Rp500. | **Lulus** | Form dikirim ke server (POST), validasi backend lolos, dan hasil ditampilkan di bawah form. |

Perhitungan BVA 2: `1 ÷ 40 = 0,025 liter` (tampilan 2 desimal: `0,03 liter`) dan `0,025 × Rp10.000 = Rp250`.
Perhitungan BVA 3: `2 ÷ 40 = 0,05 liter` dan `0,05 × Rp10.000 = Rp500`.

### Cara menjalankan ulang pengujian BVA

Prasyarat: aplikasi berjalan di `http://127.0.0.1:8000`, Node.js 22 atau lebih baru, dan Google Chrome terpasang. Jika Chrome tidak berada di lokasi bawaan, gunakan `--chrome="C:/path/ke/chrome.exe"`.

```bash
# dari folder proyek, di terminal terpisah:
php -S 127.0.0.1:8000

# jalankan pengujian melalui antarmuka:
node tests/bva-ui-test.js
```

Untuk alamat Laragon:

```bash
node tests/bva-ui-test.js --base-url=http://localhost/estimasi-biaya-bbm
```

Skrip akan menulis ulang `tests/hasil_bva.json`, dan halaman **Pengujian** akan menampilkan hasil terbaru. Untuk menjalankan ketiga kasus secara manual, gunakan tombol **Buka Kalkulator BVA 1/2/3** di halaman Pengujian.

### Pemeriksaan validasi backend tambahan

Selain tiga kasus BVA, validasi backend juga diuji langsung dengan POST (tanpa JavaScript):

- Jarak `0` → ditolak dengan pesan minimal 1 km, tidak ada hasil.
- Jarak `1001` → ditolak dengan pesan maksimal 1.000 km.
- Jarak `1000` → diterima, hasil Rp250.000 (1.000 ÷ 40 × Rp10.000).
- Nama kosong → ditolak dengan pesan wajib diisi.
- Nama berisi `<script>` → ditampilkan sebagai teks (ter-escape), bukan dijalankan.

## 12A. Pengujian Basis Path Testing (UAS)

Fungsi yang diuji: `hitungEstimasiBBM()` di `lib/functions.php` baris 384–462. Fungsi ini menggabungkan validasi dan perhitungan estimasi biaya BBM dan dipanggil oleh `index.php`.

- Jumlah node (N) = 18, edge (E) = 28, predicate node = 11, P = 1.
- Cyclomatic Complexity: `28 - 18 + 2(1) = 12` dan `11 + 1 = 12`.
- Jalur independen = 12, semuanya dapat dijalankan.
- Hasil pengujian nyata melalui antarmuka: **12 Lulus, 0 Gagal**. Screenshot ada di `bukti-pengujian-uas/jalur-1.png` s.d. `jalur-12.png`.
- Detail analisis: `DOKUMENTASI_UAS.md`. Laporan: `LAPORAN_UAS.md`. Hasil mentah: `tests/hasil_basis_path.json`.

Cara menjalankan ulang:

```bash
# terminal 1, dari folder proyek
php -S 127.0.0.1:8010 -t .

# terminal 2, dari folder proyek
node tests/basis-path-ui-test.js
```

Skrip menulis ulang `tests/hasil_basis_path.json` dan seluruh screenshot bukti.

## 13. Pemeriksaan Akhir

Pemeriksaan aktual yang sudah dilakukan pada lingkungan pengembangan (PHP 8.3.33, MySQL 8.4.3, Chrome 158 headless, Node.js 24):

- [x] Kalkulator menghitung contoh 60 km pulang-pergi, 40 km/liter, Rp10.000/liter → **120 km, 3 liter, Rp30.000**.
- [x] Validasi frontend dan backend berjalan untuk input kosong, nol, negatif, bukan angka, jarak < 1 km, dan jarak > 1.000 km.
- [x] Riwayat dapat disimpan, ditampilkan, dilihat detailnya, diubah nama kendaraannya, dihapus satu, dan dihapus semua melalui UI; perubahan tercatat di MySQL.
- [x] Perbandingan dua kendaraan menghasilkan biaya, liter, kendaraan paling hemat, dan selisih yang benar (termasuk kondisi seri).
- [x] Ketiga kasus BVA Lulus dan dapat dijalankan ulang melalui antarmuka.
- [x] Halaman responsif diuji pada lebar 1440 px dan 390 px; tidak ada overflow horizontal.
- [x] Tidak ada error JavaScript di console browser; semua halaman merespons HTTP 200 tanpa error PHP.

## 14. Daftar Screenshot untuk Laporan UTS

Ambil screenshot melalui browser (sertakan address bar bila memungkinkan) dan simpan dengan nama berikut, misalnya di folder `dokumentasi/`:

| No | Nama File yang Disarankan | Isi yang Harus Terlihat |
| --- | --- | --- |
| 1 | `01-tampilan-awal.png` | Halaman Kalkulator sebelum diisi (desktop). |
| 2 | `02-kalkulator-hasil.png` | Hasil contoh tugas: 60 km, Pulang-Pergi, 40 km/liter, Rp10.000 → **Rp30.000** dan **3 liter**. |
| 3 | `03-validasi-input-kosong.png` | Pesan error saat form kosong atau nama kendaraan belum diisi; hasil tidak tampil. |
| 4 | `04-bva-1-jarak-0.png` | **BVA 1**: jarak 0 km, pesan "Jarak perjalanan minimal 1 km.", hasil tidak tampil. |
| 5 | `05-bva-2-jarak-1.png` | **BVA 2**: jarak 1 km, hasil **Rp250** dan 0,03 liter. |
| 6 | `06-bva-3-jarak-2.png` | **BVA 3**: jarak 2 km, hasil **Rp500** dan 0,05 liter. |
| 7 | `07-simpan-berhasil.png` | Halaman detail setelah klik Simpan ke Riwayat, lengkap dengan notifikasi hijau "berhasil disimpan ke riwayat". |
| 8 | `08-riwayat-daftar.png` | Halaman Riwayat berisi minimal dua data tersimpan (termasuk Rp30.000 dan Rp240.000). |
| 9 | `09-riwayat-detail.png` | Detail salah satu riwayat beserta langkah perhitungan. |
| 10 | `10-riwayat-ubah-nama.png` | Notifikasi "Nama kendaraan berhasil diperbarui" setelah mengubah nama. |
| 11 | `11-riwayat-hapus.png` | Dialog konfirmasi hapus atau notifikasi "Riwayat berhasil dihapus". |
| 12 | `12-perbandingan-hasil.png` | Hasil perbandingan Honda Beat (Rp25.000) vs Yamaha Jupiter (Rp18.182), Yamaha lebih hemat Rp6.818. |
| 13 | `13-halaman-pengujian.png` | Halaman Pengujian: aturan batas, data tetap, dan ringkasan 3 dari 3 Lulus. |
| 14 | `14-tabel-hasil-bva.png` | Tabel hasil BVA dengan keenam kolom dan status ketiga kasus Lulus. |
| 15 | `15-mobile-kalkulator.png` | Tampilan ponsel (lebar ±390 px) halaman Kalkulator. |
| 16 | `16-mobile-riwayat.png` | Tampilan ponsel halaman Riwayat (tabel menjadi kartu). |
| 17 | `17-mobile-perbandingan.png` | Tampilan ponsel hasil perbandingan dua kendaraan. |

Opsional untuk memperkuat laporan:

- `18-database-riwayat.png` — tampilan tabel `riwayat_perhitungan` di phpMyAdmin/HeidiSQL.
- `19-validasi-1001-km.png` — pesan "Jarak perjalanan maksimal 1.000 km." saat jarak 1001 km diisi.

Langkah cepat untuk screenshot BVA: buka menu **Pengujian** → klik **Buka Kalkulator BVA 1** → tekan **Hitung Estimasi** → screenshot → ulangi untuk BVA 2 dan BVA 3. Semua nilai lain sudah terisi sama (Uji BVA, Motor Matic, 40 km/liter, Rp10.000, Sekali Jalan).

## 15. Petunjuk Menyimpan / Mengekspor Riwayat Chat Freebuff

1. Buka sesi obrolan Freebuff yang ingin dilampirkan.
2. Cari menu opsi/ekspor/unduh percakapan pada antarmuka klien Freebuff, lalu pilih format yang tersedia (misalnya Markdown/HTML). Simpan berkas hasil ekspor.
3. Jika klien tidak menampilkan menu ekspor, gunakan **Ctrl + P** pada halaman obrolan lalu pilih **Save as PDF** untuk menyimpan percakapan sebagai PDF.
4. Ekspor sesi terbaru (sesi pengembangan fitur ini), bukan hanya ekspor sesi lama. Di folder induk proyek sudah tersedia contoh ekspor sebelumnya:
   - `C:\TUGAS 3 FIX IPPL\freebuff-chat-2026-12-13T07-13-44.914Z.md`
   - `C:\TUGAS 3 FIX IPPL\freebuff-chat-2026-12-13T07-13-44.914Z.zip`
5. Periksa kembali berkas ekspor: pastikan berisi instruksi, perubahan kode, hasil pengujian, dan tanggapan akhir. Jangan sertakan token, password, atau data pribadi sensitif.
6. Lampirkan berkas Markdown/PDF/ZIP tersebut ke laporan UTS. Berkas ekspor chat **tidak perlu** dimasukkan ke repositori GitHub.

## 16. Kesiapan GitHub

Repositori GitHub proyek ini sudah terhubung ke remote `origin`:

```text
https://github.com/nazwamiolo/UAS-IPPL.git
```

Langkah memperbarui repositori dari folder proyek:

```bash
cd C:/TUGAS 3 FIX IPPL/estimasi-biaya-bbm
git status
git add .
git commit -m "Kembangkan kalkulator BBM: riwayat MySQL, perbandingan kendaraan, dan pengujian BVA"
git push origin main
```

Jika proyek sudah dipindahkan ke Laragon, sesuaikan path `cd` menjadi `C:/laragon/www/estimasi-biaya-bbm`.

Yang perlu dipastikan sebelum push:

- Hanya file aplikasi, dokumentasi, skema, dan hasil pengujian di folder proyek yang diunggah.
- `tests/hasil_bva.json` ikut diunggah karena dibaca oleh `pengujian.php`.
- Folder screenshot pribadi, berkas ekspor chat, dan data sensitif tidak dimasukkan ke repositori.
- Kredensial database memakai nilai bawaan Laragon; jangan menuliskan password asli ke dalam repositori.
- Setelah push, buka halaman repositori GitHub dan pastikan seluruh file baru tampil.

## 17. Batasan Aplikasi

- Hasil perhitungan hanya berupa **perkiraan**, bukan angka resmi.
- Konsumsi BBM bersifat tetap per jenis kendaraan contoh dan tidak memperhitungkan kondisi jalan, kemacetan, beban kendaraan, atau gaya berkendara.
- Harga BBM diisi manual; aplikasi tidak mengambil harga terbaru secara otomatis.
- Tidak ada login atau multi-pengguna; semua riwayat pada database lokal dapat dilihat oleh siapa pun yang membuka aplikasi.
- Aplikasi membutuhkan MySQL yang berjalan. Jika database tidak terhubung, fitur kalkulator dan perbandingan tetap dapat dipakai, tetapi riwayat menampilkan pesan kesalahan yang jelas.
- Perhitungan mengasumsikan konsumsi BBM konstan sepanjang perjalanan.

---

© 2026 Estimasi Biaya BBM — hasil perhitungan hanya berupa perkiraan.
