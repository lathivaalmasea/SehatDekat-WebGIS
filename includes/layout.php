<?php
require_once __DIR__.'/app.php';
const PAGES = [
 'dashboard'=>['Dashboard','grid-1x2','', 'index.php'],
 'peta'=>['Peta fasilitas','map','Temukan fasilitas kesehatan berdasarkan nama, kategori, dan kemantren.', 'peta.php'],
 'nearby'=>['Fasilitas terdekat','crosshair','Gunakan GPS atau pilih titik pada peta untuk mencari fasilitas terdekat.', 'fasilitas-terdekat.php'],
 'analysis'=>['Analisis aksesibilitas','bounding-box','Ukur luas wilayah yang berada dalam radius fasilitas kesehatan.', 'analisis.php'],
 'distribution'=>['Persebaran wilayah','bar-chart','Bandingkan jumlah fasilitas dan cakupan geografis antarwilayah.', 'persebaran.php'],
 'detail'=>['Detail fasilitas','hospital','','detail.php'],
 'admin'=>['Administrator','shield-lock','','admin/index.php'],
];
function layoutStart(string $page,string $base=''): void { ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e(PAGES[$page][0]) ?> · SehatDekat</title>
<link rel="stylesheet" href="<?= $base ?>assets/vendor/bootstrap.min.css">
<link rel="stylesheet" href="<?= $base ?>assets/vendor/bootstrap-icons.min.css">
<?php if ($page !== 'admin'): ?><link rel="stylesheet" href="assets/vendor/leaflet.css"><?php endif ?>
<link rel="stylesheet" href="<?= $base ?>assets/css/app.css"></head>
<body data-page="<?= e($page) ?>"><a class="skip" href="#main">Lewati ke isi</a>
<aside class="sidebar"><a class="brand" href="<?= $base ?>index.php"><span class="brand-icon"><i class="bi bi-heart-pulse"></i></span><span>SehatDekat<small>Healthcare GIS</small></span></a>
<nav aria-label="Navigasi utama"><span class="nav-label">RUANG KERJA</span>
<?php foreach (PAGES as $key=>[$title,$icon,,$url]): if ($key === 'detail') continue; ?>
<a class="<?= $key === $page ? 'active' : '' ?>" <?= $key === $page ? 'aria-current="page"' : '' ?> href="<?= $base.e($url) ?>"><i class="bi bi-<?= e($icon) ?>"></i><?= e($title) ?></a>
<?php endforeach ?></nav>
<div class="sidebar-foot"><i class="bi bi-globe-asia-australia"></i><div>Final Project GPS<small>Informatika · LBS & GIS</small></div></div></aside>
<div class="workspace"><header class="topbar"><div><span>SehatDekat</span><i class="bi bi-chevron-right"></i><strong><?= e(PAGES[$page][0]) ?></strong></div><span class="tag"><i class="bi bi-geo-alt"></i> Yogyakarta, DIY</span></header>
<main id="main" class="main">
<?php }
function layoutEnd(string $page): void { ?>
<footer class="footer"><span>SehatDekat · Pemetaan Aksesibilitas Fasilitas Kesehatan</span><span>Lathiva Safina Almasea · Karina Sulistya Dewi · Jelita Syahwa Nabila</span></footer></main></div>
<?php if ($page !== 'admin'): ?>
<script src="assets/vendor/leaflet.js" defer></script>
<script src="assets/vendor/chart.min.js" defer></script>
<script type="module" src="assets/js/app.mjs"></script>
<?php endif ?></body></html>
<?php }



