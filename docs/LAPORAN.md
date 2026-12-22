# Kerangka laporan Final Project GPS

**SehatDekat — Pemetaan Aksesibilitas Fasilitas Kesehatan**  
Lathiva Safina Almasea (123240226), Karina Sulistya Dewi (123240227), Jelita Syahwa Nabila (123240243)

## 1. Pendahuluan

Uraikan kebutuhan mencari fasilitas kesehatan dan membandingkan jangkauan geografis di Kota Yogyakarta. Rumuskan tujuan pencarian terdekat, pemetaan kategori, dan estimasi luas di dalam serta di luar radius.

## 2. Landasan teori

Bahas SIG, LBS, koordinat WGS84, Haversine, buffer geografis, union, intersection, difference, serta interpretasi peta tematik.

## 3. Analisis kebutuhan

Jabarkan kebutuhan pengguna umum dan administrator. Sertakan kebutuhan data titik, batas wilayah, validitas koordinat, browser, dan akses internet untuk basemap.

## 4. Perancangan sistem

Gambarkan arsitektur browser–API PHP–MariaDB, aliran impor data, serta diagram relasi. Tabel fasilitas berelasi banyak-ke-satu dengan kategori dan wilayah. Tabel pengguna menyimpan akun administrator. Diagram alur analisis mencakup filter, buffer, union, klip, dan luas.

## 5. Implementasi

Uraikan halaman publik, API katalog, rumus dalam modul geospasial, Web Worker, dan form administrator. Tunjukkan penggunaan prepared statement, sesi, hash, CSRF, serta validasi input.

## 6. Hasil dan pengujian

Gunakan bukti dari [catatan pengujian](PENGUJIAN.md) dan tangkapan layar demonstrasi. Cocokkan jumlah awal 155 dengan sumber dan proses penyaringan titik. Bedakan hasil pengujian yang sudah dijalankan dan skenario manual.

## 7. Analisis geospasial

Bandingkan radius 1, 3, dan 5 km serta kategori layanan. Jelaskan metode klip dan sumber poligon. Laporkan hasil kota dan kecamatan dari snapshot tetap. Bahas efek fasilitas lintas batas, ketelitian posisi, kelengkapan inventaris, dan asumsi jarak lurus.

## 8. Kesimpulan

Ringkas manfaat pencarian dan pemetaan cakupan geografis. Uraikan pengembangan berikutnya berupa cakupan DIY, data kapasitas, penduduk, dan analisis jaringan jalan.

## 9. Daftar pustaka

Cantumkan Dinas Kesehatan Kota Yogyakarta, Geoportal Pemda DIY, dan dokumentasi Leaflet, Turf, serta OpenStreetMap. [Sumber dataset](DATA.md).

## 10. Lampiran

Lampirkan skema SQL, daftar atribut snapshot, konfigurasi contoh, skenario uji, dan tangkapan layar peta per radius.

