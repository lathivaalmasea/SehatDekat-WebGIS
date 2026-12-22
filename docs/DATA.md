# Dataset dan ruang lingkup

## Titik fasilitas

Snapshot disiapkan dari dashboard publik Dinas Kesehatan Kota Yogyakarta pada **29 November 2026**. Sumber menampilkan inventaris izin dan koordinat. Nama, alamat, jenis, koordinat, layanan, wilayah, dan tanggal terbit berasal dari catatan tersebut. Kolom **Tanggal data** pada snapshot adalah tanggal terbit yang dipublikasikan di SSFK. Informasi kontak tidak diisi karena tidak tersedia pada hasil yang diimpor. Data penanggung jawab tidak diperlukan untuk analisis dan dikeluarkan dari snapshot. [Dashboard Data Faskes Dinas Kesehatan Kota Yogyakarta](https://ssfk.jogjakota.go.id/data/).

| Kategori | Baris sumber | Titik yang diimpor |
| --- | ---: | ---: |
| Rumah Sakit | 12 | 12 |
| Puskesmas | 18 | 18 |
| Klinik | 127 | 125 |
| **Total** | **157** | **155** |

Titik yang diimpor harus berada dalam setidaknya satu poligon Kota Yogyakarta. Dua catatan tidak lolos pemeriksaan ini, yaitu Klinik Pratama Larissa Aesthetic Center Simanjuntak dan Klinik Utama Haigi Dental. Klasifikasi tabel menggunakan kemantren yang tercatat di SSFK. Untuk dua catatan berikut, kemantren catatan SSFK berbeda dari hasil pemeriksaan posisi terhadap poligon. Koordinat asli tetap digunakan untuk buffer.

- Klinik Pratama Natasha Skin Clinic Center Jl. Brigjen Katamso
- Klinik Pratama Lapas Yogyakarta

## Batas administrasi

Poligon WGS84 berasal dari layanan **DIY_34_ADMINISTRASIKEC_AR** di Geoportal Pemda DIY. Filter atribut `wadmkk` bernilai `Yogyakarta` menghasilkan 14 kemantren. Penamaan `Margangsan` pada sumber poligon diselaraskan ke kode `mergangsan` agar tabel dan peta memakai referensi yang sama. Geometri asal dipertahankan. Atribusi layanan mencantumkan Biro Tata Pemerintahan Setda DIY, Dinas Pertanahan dan Tata Ruang DIY, Balai Penelitian, Pengembangan, dan Statistik Daerah DIY, serta Badan Perencanaan Pembangunan Daerah DIY. [Metadata layer batas kecamatan](https://geoportal.jogjaprov.go.id/server/rest/services/ADMIN_BATASWILAYAH/DIY_34_ADMINISTRASIKEC_AR/MapServer/0).

## Mereproduksi snapshot

Simpan respons dari [dashboard SSFK](https://ssfk.jogjakota.go.id/data/) sebagai `ssfk.html` dan [hasil kueri batas DIY](https://geoportal.jogjaprov.go.id/server/rest/services/ADMIN_BATASWILAYAH/DIY_34_ADMINISTRASIKEC_AR/MapServer/0/query?where=1%3D1&outFields=*&outSR=4326&f=geojson) sebagai `batas.geojson`. Jalankan perintah berikut dari root proyek.

```text
node scripts/prepare-dataset.mjs ssfk.html batas.geojson
php scripts/import.php
```

Periksa daftar titik yang dilewati, tanggal snapshot, dan hasil uji geometri sebelum memakai snapshot baru untuk laporan. Impor menambah kunci sumber baru. Untuk analisis historis yang dapat diulang, gunakan database uji terpisah dan snapshot yang sama.

Basemap menggunakan ubin OpenStreetMap dengan atribusi pada peta. [Hak cipta OpenStreetMap](https://www.openstreetmap.org/copyright).

