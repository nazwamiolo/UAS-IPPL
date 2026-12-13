# Estimasi Biaya BBM

Aplikasi web sederhana untuk memperkirakan kebutuhan bahan bakar minyak (BBM) dan biaya bensin sebelum melakukan perjalanan. Dibuat dengan **PHP Native**, HTML, CSS, dan JavaScript **tanpa framework dan tanpa database**.

![Status](https://img.shields.io/badge/status-aktif-047857)
![PHP](https://img.shields.io/badge/PHP-Native-777BB4)
![Database](https://img.shields.io/badge/database-tidak%20ada-6b7280)

---

## 1. Nama Aplikasi

**Estimasi Biaya BBM**

## 2. Deskripsi Aplikasi

Estimasi Biaya BBM adalah kalkulator perjalanan berbasis web yang membantu pengendara menghitung:

- jarak total perjalanan,
- kebutuhan BBM dalam liter,
- dan total estimasi biaya BBM dalam Rupiah.

Pengguna memilih jenis kendaraan, mengisi jarak perjalanan, memilih jenis perjalanan (sekali jalan atau pulang-pergi), lalu menyesuaikan konsumsi BBM dan harga BBM per liter. Aplikasi langsung menampilkan hasil perhitungan secara rinci.

## 3. Masalah yang Diselesaikan

Banyak pengendara memperkirakan biaya bensin hanya berdasarkan perkiraan pribadi. Akibatnya:

- uang yang disiapkan bisa kurang,
- anggaran perjalanan menjadi tidak jelas,
- pengendara tidak tahu berapa liter BBM yang sebenarnya dibutuhkan.

Aplikasi ini menghitung estimasi secara terukur menggunakan rumus jarak, konsumsi BBM, dan harga BBM, sehingga pengguna dapat menyiapkan anggaran dengan lebih baik.

## 4. Tujuan Aplikasi

- Membantu pengendara memperkirakan jumlah BBM dan biaya bensin sebelum perjalanan.
- Menyediakan kalkulator yang cepat, mudah dipakai, dan dapat diakses tanpa login.
- Memberikan hasil perhitungan yang jelas, lengkap, dan mudah dipahami.

## 5. Aktor / Pengguna

Aplikasi hanya memiliki **satu aktor**, yaitu **Pengguna**, yang meliputi:

- mahasiswa,
- pekerja,
- pengendara motor,
- pengemudi mobil.

Tidak ada fitur login, registrasi, admin, maupun dashboard administrator.

## 6. Fitur Utama

1. **Pilihan kendaraan** dengan konsumsi BBM otomatis:
   - Motor Matic – 45 km/liter
   - Motor Bebek – 55 km/liter
   - Mobil Kecil – 14 km/liter
   - Kendaraan Lainnya – konsumsi diisi manual
2. **Konsumsi BBM dapat diubah manual** meskipun sudah terisi otomatis.
3. **Input jarak perjalanan** (km).
4. **Pilihan jenis perjalanan**: sekali jalan atau pulang-pergi.
5. **Input harga BBM per liter** yang bebas diubah pengguna, lengkap dengan pratinjau format Rupiah.
6. **Tombol "Hitung Estimasi"** untuk menghitung kebutuhan BBM dan biaya.
7. **Tombol "Reset"** untuk menghapus semua isian dan hasil perhitungan.
8. **Validasi ganda** (PHP dan JavaScript) dengan pesan kesalahan yang mudah dipahami.
9. **Hasil perhitungan lengkap**: kendaraan, jarak awal, jenis perjalanan, jarak total, konsumsi, harga, kebutuhan liter, dan total biaya.
10. **Tampilan responsif** untuk laptop maupun HP.

## 7. Teknologi yang Digunakan

| Teknologi | Fungsi |
| --- | --- |
| PHP Native | Logika perhitungan dan validasi sisi server |
| HTML5 | Struktur halaman dan formulir |
| CSS3 | Desain tampilan (emerald, card, responsif) |
| JavaScript (vanilla) | Autofill konsumsi, validasi klien, pratinjau harga, reset |
| Laragon | Lingkungan lokal (Apache + PHP) |

Tidak menggunakan database, Laravel, Composer, maupun library eksternal.

## 8. Rumus Perhitungan

```
Jarak Total   = Jarak (sekali jalan)
              = Jarak × 2 (pulang-pergi)

Kebutuhan BBM = Jarak Total ÷ Konsumsi BBM (km/liter)

Estimasi Biaya = Kebutuhan BBM × Harga BBM per Liter
```

Contoh:

- Kendaraan: Motor Matic
- Jarak: 60 km
- Jenis perjalanan: Pulang-Pergi
- Konsumsi: 40 km/liter
- Harga: Rp10.000/liter

Perhitungan:

```
Jarak Total    = 60 × 2 = 120 km
Kebutuhan BBM  = 120 ÷ 40 = 3 liter
Estimasi Biaya = 3 × 10.000 = Rp30.000
```

## 9. Struktur Folder

```
estimasi-biaya-bbm/
├── index.php    # Halaman utama, data kendaraan, logika hitung & validasi PHP
├── style.css    # Seluruh tampilan (tema emerald, card, responsif)
├── script.js    # Interaksi: autofill konsumsi, validasi, reset, pratinjau harga
└── README.md    # Dokumentasi aplikasi
```

Tidak ada file tambahan selain keempat file di atas.

## 10. Cara Menjalankan Aplikasi di Laragon

1. **Unduh dan instal Laragon** dari <https://laragon.org> (jika belum ada).
2. Jalankan **Laragon**, lalu klik **Start All** sehingga Apache dan PHP aktif.
3. Salin folder `estimasi-biaya-bbm` ke dalam folder web Laragon:
   - Default: `C:\laragon\www\`
   - Hasil akhirnya: `C:\laragon\www\estimasi-biaya-bbm\`
4. Buka browser dan akses:

   ```
   http://localhost/estimasi-biaya-bbm/
   ```

   atau klik kanan ikon Laragon → **www** → pilih folder `estimasi-biaya-bbm`.
5. Aplikasi langsung siap digunakan tanpa login.

> **Alternatif tanpa Laragon:** buka terminal di folder proyek, jalankan
> `php -S localhost:8000`, lalu buka <http://localhost:8000>.

## 11. Contoh Pengujian dan Hasil yang Diharapkan

| No | Skenario | Input | Hasil yang Diharapkan |
| --- | --- | --- | --- |
| 1 | Sekali jalan | Matic, 60 km, sekali jalan, 45 km/L, Rp10.000/L | Jarak total 60 km, 1,33 liter, Rp13.333 |
| 2 | Pulang-pergi (contoh tugas) | Matic, 60 km, pulang-pergi, 40 km/L, Rp10.000/L | **Jarak total 120 km, 3 liter, Rp30.000** |
| 3 | Motor Bebek | Bebek, 55 km, sekali jalan, 55 km/L, Rp10.000/L | Jarak total 55 km, 1 liter, Rp10.000 |
| 4 | Mobil Kecil | Mobil Kecil, 140 km, pulang-pergi, 14 km/L, Rp12.000/L | Jarak total 280 km, 20 liter, Rp240.000 |
| 5 | Kendaraan Lainnya | Lainnya, 30 km, sekali jalan, konsumsi manual 30 km/L, Rp10.000/L | Jarak total 30 km, 1 liter, Rp10.000 |
| 6 | Input kosong | Form dikosongkan lalu submit | Pesan "wajib diisi" muncul, hasil **tidak** ditampilkan |
| 7 | Input nol / negatif | Jarak `0`, konsumsi `-5`, harga `0` | Pesan error validasi, hasil **tidak** ditampilkan |
| 8 | Tombol Reset | Isi form dan tampilkan hasil, lalu tekan Reset | Semua isian kembali ke kondisi awal dan hasil hilang |

Langkah uji contoh tugas:

1. Pilih **Motor Matic**.
2. Isi jarak **60**.
3. Pilih **Pulang-Pergi**.
4. Ubah konsumsi menjadi **40**.
5. Isi harga **10000**.
6. Klik **Hitung Estimasi** → muncul **120 km**, **3 liter**, dan **Rp30.000**.

## 12. Batasan Aplikasi

- Hasil hanya berupa **perkiraan**, bukan angka resmi.
- Konsumsi BBM bersifat tetap per jenis kendaraan contoh dan tidak memperhitungkan kondisi jalan, kemacetan, beban kendaraan, atau gaya berkendara.
- Harga BBM diisi manual; aplikasi tidak mengambil harga terbaru secara otomatis.
- Tidak ada database, riwayat perhitungan, akun pengguna, atau penyimpanan data.
- Perhitungan mengasumsikan konsumsi BBM konstan sepanjang perjalanan.

---

## Panduan Mengunggah Proyek ke GitHub

1. Buat akun di <https://github.com> lalu klik **New repository**.
2. Isi nama repositori, misalnya `estimasi-biaya-bbm`. Pilih **Public**, lalu klik **Create repository** (jangan centang README karena sudah ada).
3. Buka terminal (Git Bash / Command Prompt) di folder proyek:

   ```bash
   cd C:/laragon/www/estimasi-biaya-bbm
   git init
   git add .
   git commit -m "Aplikasi Estimasi Biaya BBM"
   git branch -M main
   git remote add origin https://github.com/USERNAME/estimasi-biaya-bbm.git
   git push -u origin main
   ```

4. Ganti `USERNAME` dengan username GitHub Anda. Saat diminta, masukkan kredensial GitHub (gunakan Personal Access Token bila diminta password).
5. Buka halaman repositori di GitHub untuk memastikan semua file (`index.php`, `style.css`, `script.js`, `README.md`) sudah terunggah.

## Cara Mengambil Screenshot sebagai Bukti

1. Jalankan aplikasi melalui Laragon dan buka `http://localhost/estimasi-biaya-bbm/`.
2. **Screenshot tampilan awal** (hero + form kosong) dengan tombol `Windows + Shift + S` (Windows) atau `Cmd + Shift + 4` (macOS).
3. Isi contoh tugas: Motor Matic, jarak 60, Pulang-Pergi, konsumsi 40, harga 10000.
4. Klik **Hitung Estimasi**, lalu screenshot bagian hasil yang menampilkan **120 km, 3 liter, Rp30.000**.
5. Screenshot juga contoh validasi error (misalnya jarak dikosongkan lalu submit).
6. Simpan gambar di folder terpisah, misalnya `bukti/01-tampilan-awal.png`, `bukti/02-hasil.png`, `bukti/03-validasi.png`.
7. Sisipkan gambar ke laporan atau README dengan sintaks:

   ```markdown
   ![Hasil perhitungan](bukti/02-hasil.png)
   ```

---

© 2026 Estimasi Biaya BBM — hasil perhitungan hanya berupa perkiraan.
"# estimasi-biaya-bbm" 
"# estimasi-biaya-bbm" 
