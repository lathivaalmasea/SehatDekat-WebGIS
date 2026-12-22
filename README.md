# SehatDekat

**Pemetaan Aksesibilitas Fasilitas Kesehatan**  
Final Project GPS · Location-Based Service dan Geospatial Intelligence  
Wilayah penelitian awal · Kota Yogyakarta, Daerah Istimewa Yogyakarta

| Anggota | NIM |
| --- | --- |
| Lathiva Safina Almasea | 123240226 |
| Karina Sulistya Dewi | 123240227 |
| Jelita Syahwa Nabila | 123240243 |

SehatDekat menggabungkan pencarian fasilitas berbasis lokasi dengan analisis persebaran dan cakupan radius geografis. Aplikasi memakai PHP 8.2, PDO, MariaDB/MySQL, Bootstrap 5, Leaflet, OpenStreetMap, Turf dan Chart.js. Library frontend disertakan dalam proyek. Basemap OpenStreetMap dan petunjuk arah memerlukan internet.

## Instalasi XAMPP

1. Salin folder proyek ke `C:\xampp\htdocs\sehatdekat`. Sertakan `.htaccess` dan folder kode, aset, serta data. Abaikan folder runtime lokal `.runtime`.
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel. Buka [phpMyAdmin](http://localhost/phpmyadmin), pilih menu **Import**, dan unggah `database/schema.sql`. Skema membuat database `sehatdekat`, tiga kategori awal, dan 14 kemantren.
3. Buka PowerShell di folder proyek lalu jalankan berikut.

   ```powershell
   Copy-Item config/example.php config/local.php
   & C:/xampp/php/php.exe scripts/import.php
   ```

   Sesuaikan DSN, nama pengguna, dan kata sandi di `config/local.php` sebelum impor jika konfigurasi XAMPP berbeda. Contoh memakai pengaturan bawaan XAMPP lokal. File konfigurasi lokal diabaikan oleh Git. Variabel `SEHATDEKAT_DSN`, `SEHATDEKAT_DB_USER`, dan `SEHATDEKAT_DB_PASSWORD` juga didukung. Impor ulang menambahkan kunci sumber yang belum ada dan mempertahankan suntingan lokal pada kunci yang sama.
4. Buka [SehatDekat di XAMPP](http://localhost/sehatdekat/). Dashboard awal berisi 155 fasilitas setelah impor snapshot. Jika Apache memakai port lain, tambahkan port pada alamat tersebut.

Dari workspace, jalankan alternatif ini setelah database dan konfigurasi selesai disiapkan.

```powershell
& C:/xampp/php/php.exe -S localhost:8174 router.php
```

Buka [localhost:8174](http://localhost:8174/). Server bawaan PHP ditujukan untuk pengembangan lokal.

## Membuat akun administrator

Dengan PowerShell 7, masukkan kata sandi pilihan sendiri melalui prompt tersembunyi.

```powershell
$env:SEHATDEKAT_ADMIN_PASSWORD = Read-Host 'Kata sandi admin (12–72 byte)' -MaskInput
& C:/xampp/php/php.exe scripts/create-admin.php nama_admin
Remove-Item Env:SEHATDEKAT_ADMIN_PASSWORD
```

Di menu **Administrator**, masuk dengan akun tersebut. Gunakan formulir untuk menambah fasilitas. Tombol **Ubah** memuat catatan ke formulir. Tombol **Hapus** meminta konfirmasi. Filter dapat digabungkan. Kategori dapat ditambah, diubah, dan dihapus jika belum dipakai fasilitas. Perubahan langsung terbaca melalui API pada pemuatan berikutnya. Isikan tanggal yang dijelaskan oleh sumber dan cantumkan provenance untuk catatan baru.

Akun menggunakan hash kata sandi PHP, regenerasi ID sesi saat login, kedaluwarsa 30 menit tanpa aktivitas, perlindungan CSRF, validasi sisi server, dan prepared statement PDO. Halaman admin meng-escape nilai database saat menampilkan HTML.

## Panduan demonstrasi

| Menu | Skenario |
| --- | --- |
| Dashboard | Cocokkan kartu kategori dengan grafik dan marker. |
| Peta fasilitas | Cari **Puskesmas Kraton**. Filter kategori atau kemantren, buka popup, dan lihat detail. |
| Fasilitas terdekat | Klik titik kosong pada peta atau pilih **Gunakan lokasi saya**. Ubah kategori dan bandingkan jarak. GPS memerlukan izin browser serta localhost atau HTTPS. Tombol petunjuk arah membuka layanan eksternal. |
| Analisis aksesibilitas | Bandingkan semua kategori pada radius **1 km** dan **3 km**. Lihat buffer, area di luar radius, luas, dan tabel per kemantren. |
| Persebaran wilayah | Bandingkan warna tematik, jumlah pada tabel, grafik antarwilayah, total per kategori, serta persentase cakupan. |
| Administrator | Tambah atau ubah catatan, cari melalui peta, lalu gunakan konfirmasi hapus untuk catatan pengujian. |

## Metode dan interpretasi

Haversine menghitung jarak lingkaran besar pada model bumi sferis dengan radius rata-rata 6.371,0088 km. Masukan pencarian ditulis sebagai lintang dan bujur. GeoJSON menyimpan koordinat dalam urutan bujur dan lintang. Hasil ditampilkan sebagai jarak garis lurus dalam kilometer.

Analisis berjalan di Web Worker. Turf membangun buffer dalam kilometer, menggabungkannya dengan union, lalu menghitung irisan terhadap gabungan poligon kota dan setiap poligon kemantren. Difference menghasilkan bagian di luar radius. Luas hasil dihitung dalam meter persegi lalu ditampilkan dalam kilometer persegi. Persentase memakai luas irisan dibagi luas wilayah. Jika batas belum lengkap, peta menampilkan buffer sebelum klip dan kolom statistik cakupan dibiarkan kosong.

Cakupan radius adalah proksi geografis berdasarkan inventaris titik dan geometri penelitian. Temuan tidak mengukur waktu perjalanan, jaringan jalan, kapasitas atau mutu pelayanan, permintaan penduduk, maupun ketersediaan fasilitas di seberang batas kota. Jumlah inventaris merupakan jumlah catatan yang dapat dipetakan.

## Struktur

| Path | Isi |
| --- | --- |
| `index.php`, `peta.php`, `fasilitas-terdekat.php`, `analisis.php`, `persebaran.php`, `detail.php` | Halaman publik dan komponen antarmuka bersama. |
| `api/fasilitas.php` | Endpoint GET katalog. Parameter opsional `q`, `id`, `kategori_id`, dan `wilayah_id`. |
| `includes/`, `admin/` | Layout, akses PDO, sesi, validasi, dan CRUD. |
| `assets/js/`, `assets/css/`, `assets/vendor/` | Peta, LBS, analisis, visualisasi, desain, dan dependensi. |
| `database/`, `config/`, `data/`, `scripts/` | Skema, konfigurasi, snapshot, serta utilitas impor dan admin. |
| `tests/`, `docs/` | Uji reproduksibel, sumber, dan kerangka laporan. |

Kode wilayah unik, atribut kota, serta relasi basis data mendukung penambahan wilayah. Perluasan ke DIY memerlukan impor poligon dan fasilitas tambahan, pemilihan cakupan analisis, serta penyesuaian label dan posisi awal peta.

## Status dan dokumentasi

- Implementasi tersedia untuk dashboard, peta, LBS, detail, analisis aksesibilitas, persebaran, dan administrasi.
- Lihat [sumber dan batasan data](docs/DATA.md), [hasil serta skenario pengujian](docs/PENGUJIAN.md), dan [kerangka laporan](docs/LAPORAN.md).

