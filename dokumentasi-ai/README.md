# Dokumentasi AI (Lampiran Chat Freebuff)

Folder ini menyimpan salinan sesi obrolan Freebuff yang dipakai selama pengembangan aplikasi estimasi biaya BBM.

| Berkas | Isi |
| --- | --- |
| `sesi-uts-2026-12-13.md` | Ekspor sesi pengembangan aplikasi UTS (kalkulator dasar). |
| `sesi-tugas3.md` | Ekspor sesi pengembangan fitur riwayat MySQL, perbandingan kendaraan, dan pengujian BVA. |
| `sesi-uas-2026-12-19.md` | Ringkasan sesi UAS Basis Path Testing (fungsi teruji, CFG, 12 jalur, hasil uji). Ditulis asisten, bukan ekspor verbatim. |

Catatan keamanan:

- Sudah diperiksa dengan pencarian pola token/API key (misalnya `ghp_`, `sk-`, `xox`, `AKIA`, `BBM_DB_PASS=`); tidak ditemukan nilai rahasia.
- Password database pada proyek memakai nilai bawaan Laragon (`root`, kosong) dan tidak ditulis di berkas ini.
- Ringkasan `sesi-uas-2026-12-19.md` tidak memuat token, password, atau API key.
- Jika Anda menambahkan ekspor verbatim sesi UAS terbaru, periksa kembali dan samarkan data rahasia menjadi `[disembunyikan]` sebelum diunggah.

Cara menambahkan ekspor sesi UAS:

1. Ekspor percakapan dari klien Freebuff (format Markdown/PDF/ZIP), atau tekan `Ctrl + P` lalu **Save as PDF**.
2. Periksa isi berkas, lalu ganti password, token, atau API key dengan `[disembunyikan]`.
3. Simpan berkas di folder ini, misalnya `sesi-uas-2026-12-19.md`.
