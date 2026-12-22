CREATE DATABASE IF NOT EXISTS sehatdekat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sehatdekat;
CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY,username VARCHAR(60) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL);
CREATE TABLE IF NOT EXISTS kategori_fasilitas (id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(80) NOT NULL UNIQUE,warna CHAR(7) NOT NULL);
CREATE TABLE IF NOT EXISTS wilayah_administratif (id INT AUTO_INCREMENT PRIMARY KEY,kode VARCHAR(40) NOT NULL UNIQUE,nama VARCHAR(100) NOT NULL,kota VARCHAR(100) NOT NULL);
CREATE TABLE IF NOT EXISTS fasilitas_kesehatan (
 id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(180) NOT NULL,kategori_id INT NOT NULL,wilayah_id INT NOT NULL,
 latitude DECIMAL(9,6) NOT NULL CHECK(latitude BETWEEN -90 AND 90),
 longitude DECIMAL(9,6) NOT NULL CHECK(longitude BETWEEN -180 AND 180),
 alamat VARCHAR(255),layanan VARCHAR(255),kontak VARCHAR(120),sumber VARCHAR(255),tanggal_data DATE,
 external_key VARCHAR(80) UNIQUE,
 FOREIGN KEY(kategori_id) REFERENCES kategori_fasilitas(id),
 FOREIGN KEY(wilayah_id) REFERENCES wilayah_administratif(id),
 INDEX(nama),INDEX(wilayah_id,kategori_id)
);
INSERT IGNORE INTO kategori_fasilitas VALUES (1,'Rumah Sakit','#0284c7'),(2,'Puskesmas','#0f766e'),(3,'Klinik','#b45309');
INSERT IGNORE INTO wilayah_administratif (kode,nama,kota) VALUES
('danurejan','Danurejan','Kota Yogyakarta'),
('gedongtengen','Gedongtengen','Kota Yogyakarta'),
('gondokusuman','Gondokusuman','Kota Yogyakarta'),
('gondomanan','Gondomanan','Kota Yogyakarta'),
('jetis','Jetis','Kota Yogyakarta'),
('kotagede','Kotagede','Kota Yogyakarta'),
('kraton','Kraton','Kota Yogyakarta'),
('mantrijeron','Mantrijeron','Kota Yogyakarta'),
('mergangsan','Mergangsan','Kota Yogyakarta'),
('ngampilan','Ngampilan','Kota Yogyakarta'),
('pakualaman','Pakualaman','Kota Yogyakarta'),
('tegalrejo','Tegalrejo','Kota Yogyakarta'),
('umbulharjo','Umbulharjo','Kota Yogyakarta'),
('wirobrajan','Wirobrajan','Kota Yogyakarta');
