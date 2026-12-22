# SehatDekat — Pemetaan Aksesibilitas Fasilitas Kesehatan

**Aplikasi WebGIS untuk pencarian fasilitas kesehatan berbasis lokasi serta analisis persebaran dan cakupan radius geografis di Kota Yogyakarta.**

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white) ![MySQL](https://img.shields.io/badge/Database-MariaDB%2FMySQL-4479A1?logo=mysql&logoColor=white) ![Leaflet](https://img.shields.io/badge/Map-Leaflet%20%2B%20OSM-199900?logo=leaflet&logoColor=white) ![Bootstrap](https://img.shields.io/badge/UI-Bootstrap%205-7952B3?logo=bootstrap&logoColor=white) ![Type](https://img.shields.io/badge/Project-Academic%20Portfolio-3A5473)

> **Status:** Proyek akhir mata kuliah *Location-Based Service dan Geospatial Intelligence* (wilayah penelitian awal: Kota Yogyakarta, DIY). Seluruh fitur utama—dashboard, peta, LBS, detail, analisis aksesibilitas, persebaran, dan administrasi—sudah tersedia. *Library* frontend disertakan secara lokal di dalam proyek, sedangkan *basemap* OpenStreetMap dan petunjuk arah memerlukan koneksi internet.

## Tampilan Aplikasi

### Dashboard

<p align="center">
  <img src="screenshots/dashboard.png" alt="Dashboard SehatDekat" width="680" />
</p>

| Peta Fasilitas | Fasilitas Terdekat |
| :---: | :---: |
| ![Peta Fasilitas](screenshots/peta-fasilitas.png) | ![Fasilitas Terdekat](screenshots/fasilitas-terdekat.png) |

| Analisis Aksesibilitas | Persebaran Wilayah |
| :---: | :---: |
| ![Analisis Aksesibilitas](screenshots/analisis-aksesibilitas.png) | ![Persebaran Wilayah](screenshots/persebaran-wilayah.png) |

<details>
<summary><b>Lihat tampilan halaman Administrator (CRUD inventaris)</b></summary>

<br>

<p align="center">
  <img src="screenshots/admin.png" alt="Halaman Administrator SehatDekat" width="750" />
</p>

</details>

## Tentang Proyek

**SehatDekat** menggabungkan pencarian fasilitas kesehatan berbasis lokasi dengan analisis spasial persebaran wilayah dan cakupan radius geografis. Setelah impor *snapshot* data awal, aplikasi memuat **155 fasilitas kesehatan** (12 Rumah Sakit, 18 Puskesmas, dan 125 Klinik) dalam **3 kategori awal** di **14 kemantren** Kota Yogyakarta.

**Teknologi utama:** **PHP 8.2 (PDO)**, **MariaDB / MySQL**, **Bootstrap 5**, **Leaflet**, **OpenStreetMap**, **Turf.js** (Web Worker), dan **Chart.js**.

## Fitur & Panduan Demonstrasi

| Menu | Skenario |
| --- | --- |
| Dashboard | Cocokkan kartu kategori dengan grafik dan *marker* pada peta. |
| Peta fasilitas | Cari **Puskesmas Kraton**, filter berdasarkan kategori atau kemantren, buka *popup*, dan lihat halaman detail. |
| Fasilitas terdekat | Klik titik kosong pada peta atau pilih **Gunakan lokasi saya**. Ubah kategori dan bandingkan jarak. GPS memerlukan izin browser serta `localhost` atau HTTPS. Tombol petunjuk arah membuka layanan eksternal. |
| Analisis aksesibilitas | Bandingkan semua kategori pada radius **1 km** dan **3 km**. Lihat *buffer*, area di luar radius, luas cakupan, dan tabel per kemantren. |
| Persebaran wilayah | Bandingkan warna tematik, jumlah pada tabel, grafik antarwilayah, total per kategori, serta persentase cakupan. |
| Administrator | Tambah atau ubah catatan fasilitas (dengan pratinjau/pencarian lewat peta) serta hapus catatan pengujian dengan konfirmasi. |

## Metode dan Interpretasi

- **Perhitungan jarak (Haversine):** Menghitung jarak lingkaran besar pada model bumi sferis dengan radius rata-rata **6.371,0088 km**. Masukan pencarian ditulis dalam urutan `(lintang, bujur)`, sedangkan GeoJSON menyimpan koordinat dalam urutan `[bujur, lintang]`. Hasil ditampilkan sebagai jarak garis lurus dalam kilometer.
- **Analisis cakupan spasial (Web Worker):** Turf.js membangun *buffer* dalam kilometer, menggabungkannya dengan *union*, lalu menghitung irisan terhadap gabungan poligon kota dan setiap poligon kemantren. Operasi *difference* menghasilkan bagian di luar radius. Luas dihitung dalam meter persegi dan ditampilkan dalam kilometer persegi, dengan persentase cakupan berupa luas irisan dibagi luas wilayah. Jika batas wilayah belum lengkap, peta menampilkan *buffer* sebelum *clip* dan kolom statistik cakupan dibiarkan kosong.
- **Batasan interpretasi:** Cakupan radius merupakan proksi geografis berdasarkan inventaris titik dan geometri penelitian. Temuan ini tidak mengukur waktu perjalanan, jaringan jalan, kapasitas atau mutu pelayanan, permintaan penduduk, maupun ketersediaan fasilitas di seberang batas kota. Jumlah inventaris menunjukkan jumlah catatan yang dapat dipetakan.

## Instalasi Lokal (XAMPP)

1. Salin folder proyek ke `C:\xampp\htdocs\sehatdekat`. Sertakan file `.htaccess` beserta seluruh folder kode, aset, dan data. Abaikan folder runtime lokal `.runtime`.
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel. Buka [phpMyAdmin](http://localhost/phpmyadmin), pilih menu **Import**, lalu unggah `database/schema.sql`. Skema akan membuat database `sehatdekat`, 3 kategori awal, dan 14 kemantren.
3. Buka PowerShell di dalam folder proyek, lalu jalankan:

   ```powershell
   Copy-Item config/example.php config/local.php
   & C:/xampp/php/php.exe scripts/import.php
   ```

   Sesuaikan DSN, nama pengguna, dan kata sandi pada `config/local.php` sebelum impor jika konfigurasi XAMPP berbeda (file contoh memakai pengaturan bawaan XAMPP lokal dan `config/local.php` diabaikan oleh Git). Variabel lingkungan `SEHATDEKAT_DSN`, `SEHATDEKAT_DB_USER`, dan `SEHATDEKAT_DB_PASSWORD` juga didukung. Impor ulang akan menambahkan kunci sumber yang belum ada sekaligus mempertahankan suntingan lokal pada kunci yang sama.
4. Buka [http://localhost/sehatdekat/](http://localhost/sehatdekat/) (tambahkan nomor port jika Apache memakai port khusus).

**Alternatif tanpa XAMPP (server bawaan PHP untuk pengembangan lokal):**

Setelah database dan konfigurasi selesai disiapkan, jalankan perintah berikut dari folder proyek lalu buka [http://localhost:8174/](http://localhost:8174/):

```powershell
& C:/xampp/php/php.exe -S localhost:8174 router.php
```

## Membuat Akun Administrator

Dengan **PowerShell 7**, masukkan kata sandi pilihan melalui *prompt* tersembunyi:

```powershell
$env:SEHATDEKAT_ADMIN_PASSWORD = Read-Host 'Kata sandi admin (12–72 byte)' -MaskInput
& C:/xampp/php/php.exe scripts/create-admin.php nama_admin
Remove-Item Env:SEHATDEKAT_ADMIN_PASSWORD
```

Masuk melalui menu **Administrator** untuk menambah, mengubah (**Ubah**), atau menghapus (**Hapus** dengan konfirmasi) catatan fasilitas, menggabungkan filter, serta mengelola kategori (penghapusan kategori hanya diizinkan jika belum dipakai fasilitas). Perubahan langsung terbaca melalui API pada pemuatan berikutnya. Cantumkan tanggal sumber dan *provenance* untuk catatan baru.

**Keamanan autentikasi & data:** Menggunakan hash kata sandi PHP, regenerasi ID sesi saat login, batas kedaluwarsa 30 menit tanpa aktivitas, perlindungan CSRF, validasi sisi server, *prepared statement* PDO, serta *escaping* nilai database saat menampilkan HTML di halaman admin.

## Struktur Proyek

| Path | Isi |
| --- | --- |
| `index.php`, `dashboard.php`, `peta.php`, `fasilitas-terdekat.php`, `analisis.php`, `persebaran.php`, `detail.php`, `router.php` | Halaman publik, komponen antarmuka, dan *router* server bawaan PHP. |
| `api/fasilitas.php` | Endpoint `GET` katalog dengan parameter opsional `q`, `id`, `kategori_id`, dan `wilayah_id`. |
| `includes/`, `admin/` | *Layout*, akses PDO, sesi, validasi, dan CRUD administrator. |
| `assets/js/`, `assets/css/`, `assets/vendor/` | Peta, LBS, analisis spasial, visualisasi, desain, dan dependensi beserta lisensinya. |
| `database/`, `config/`, `data/`, `scripts/` | Skema SQL, konfigurasi, *snapshot* data, serta utilitas impor dan admin. |
| `tests/`, `docs/` | Pengujian reproduksibel serta dokumentasi sumber dan skenario uji. |
| `screenshots/` | Tangkapan layar antarmuka, hasil analisis spasial, dan halaman administrator. |

Kode wilayah unik, atribut kota, serta relasi basis data mendukung penambahan wilayah baru. Perluasan ke seluruh DIY memerlukan impor poligon dan fasilitas tambahan, pemilihan cakupan analisis, serta penyesuaian label dan posisi awal peta.

## Dokumentasi Terkait

- [Sumber dan batasan data](docs/DATA.md)
- [Hasil serta skenario pengujian](docs/PENGUJIAN.md)

## Tim Pengembang

- Lathiva Safina Almasea
- Karina Sulistya Dewi
- Jelita Syahwa Nabila
