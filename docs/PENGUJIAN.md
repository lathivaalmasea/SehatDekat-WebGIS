# Pengujian SehatDekat

Dijalankan **29 November 2026**. Lingkungan uji menggunakan PHP 8.2.12, MariaDB 10.4.32 dari XAMPP, Node.js, Python 3, dan browser desktop. Basis data uji berisi snapshot SSFK yang disertakan.

| Pemeriksaan yang dijalankan | Hasil yang diamati |
| --- | --- |
| Skema dan impor | Skema terbentuk. Impor pertama menambah 155 catatan. Impor kedua menambah 0. Kategori berisi 12 rumah sakit, 18 puskesmas, dan 125 klinik. |
| Database kosong | API mengembalikan katalog kategori dan 14 wilayah dengan daftar fasilitas kosong pada skema yang baru diimpor. |
| Apache XAMPP | Subfolder `/sehatdekat/` mengembalikan HTTP 200, API mengembalikan 155 catatan, modul `.mjs` memiliki MIME JavaScript, dan konfigurasi diblokir dengan HTTP 403. |
| Dashboard dan peta | Browser menampilkan 155 marker, ubin OpenStreetMap, atribusi, statistik kategori, dan grafik. |
| Pencarian, filter, dan detail | Pencarian Puskesmas Kraton menghasilkan satu hasil dan satu marker. Tombol peta membuka popup dan tautannya membuka detail yang sesuai. Filter Rumah Sakit pada pencarian terdekat menghasilkan 12 catatan. Endpoint GET juga diuji dengan filter kategori, wilayah, dan nama serta pencarian tanpa hasil. |
| Haversine dan titik manual | Uji jarak nol, jarak satu derajat di ekuator, dan simetri lulus. Pemilihan titik di browser menghasilkan daftar berurutan dengan jarak garis lurus dan tautan petunjuk arah. |
| Buffer dan luas | Uji Turf memvalidasi 14 poligon, penggabungan titik duplikat, irisan, luas komplemen, radius 1/3/5 km, dan penolakan geometri kosong. Browser memperlihatkan perubahan cakupan saat mengganti radius dari 1 menjadi 3 km. |
| Persebaran wilayah | Browser menampilkan 14 baris dengan jumlah 155. Peta memuat poligon tematik dan grafik menggunakan kategori yang sama. |
| Admin dan validasi | Uji HTTP membuat akun sementara dan memeriksa penolakan login salah, login/logout, penolakan perubahan tanpa sesi, CSRF, pengamanan output HTML, penolakan lintang di luar rentang, serta tambah/ubah/hapus fasilitas dan kategori. Kategori yang masih dipakai ditolak saat dihapus. |
| Responsivitas | Dashboard diperiksa pada viewport 390 dan 768 piksel. Konten halaman tidak melampaui lebar viewport. |
| Sintaks | Pemeriksaan sintaks PHP dan modul JavaScript dijalankan. |

## Hasil numerik dari snapshot

Semua kategori, dengan 155 titik dan luas poligon gabungan sekitar 32,96 km².

| Radius | Dalam radius | Di luar radius | Persentase |
| --- | ---: | ---: | ---: |
| 1 km | 32,68 km² | 0,28 km² | 99,14% |
| 3 km | 32,96 km² | 0,00 km² | 100% |
| 5 km | 32,96 km² | 0,00 km² | 100% |

Area 100% berarti setiap bagian poligon penelitian berada dalam radius garis lurus setidaknya satu fasilitas yang dipetakan. Batasan data dijelaskan dalam [dokumentasi dataset](DATA.md).

## Reproduksi

Dari root proyek, jalankan uji Haversine dan Turf.

```powershell
node tests/geo.mjs
```

Buat database uji dengan skema dan snapshot asal. Siapkan akun sementara melalui `scripts/create-admin.php`. Berikan nama akun pada `SEHATDEKAT_TEST_USER`, kata sandinya pada `SEHATDEKAT_ADMIN_PASSWORD`, dan URL loopback server pada `SEHATDEKAT_TEST_URL`. Jalankan pengujian berikut dengan Python 3. Skrip menambah dan menghapus catatan uji sementara. Hapus akun sementara setelah pengujian selesai.

```powershell
$env:SEHATDEKAT_TEST_URL = 'http://localhost:8174'
python tests/check_http.py
```

## Pemeriksaan manual yang tersisa

| Skenario | Hasil yang diharapkan |
| --- | --- |
| GPS dengan perangkat yang memiliki layanan lokasi | Izinkan lokasi pada localhost. Titik perangkat dan daftar fasilitas muncul. |
| Izin GPS ditolak atau perangkat tanpa posisi | Pesan status menawarkan pilihan titik manual. Klik area kosong pada peta dan periksa bahwa hasil terurut. |
| Petunjuk arah eksternal | Klik tautan dari hasil terdekat dan periksa bahwa layanan eksternal membuka tujuan yang benar. |
| Tampilan kosong penuh | Gunakan skema uji tanpa snapshot. Buka dashboard, peta, dan analisis untuk melihat pesan inventaris kosong dan statistik cakupan tanpa nilai. |
| Batas wilayah tidak tersedia | Jalankan salinan uji tanpa GeoJSON. Analisis menampilkan buffer sebelum klip dan pesan bahwa luas serta persentase belum dihitung. |
| Perangkat fisik | Ulangi demonstrasi pada ponsel dan tablet untuk memeriksa interaksi sentuh serta izin lokasi. |

