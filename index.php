<?php
$page = $page ?? 'dashboard';
require __DIR__.'/includes/layout.php';
layoutStart($page);
?>
<div id="notice" class="notice" role="status">Memuat data fasilitas…</div>
<?php if ($page === 'dashboard'): ?>
<section class="hero">
  <div><div class="eyebrow"><i class="bi bi-geo-alt"></i> KOTA YOGYAKARTA · DAERAH ISTIMEWA YOGYAKARTA</div>
  <h1>Akses kesehatan,<br>lebih dekat.</h1>
  <p>Jelajahi persebaran fasilitas kesehatan dan ukur jangkauan pelayanan di Kota Yogyakarta.</p>
  <div class="actions"><a class="btn btn-light" href="peta.php"><i class="bi bi-map"></i> Jelajahi peta</a><a class="btn btn-outline-light" href="fasilitas-terdekat.php"><i class="bi bi-crosshair"></i> Cari terdekat</a></div></div>
  <div class="hero-art" aria-hidden="true"></div>
</section>
<section class="section-head"><div><h2>Ringkasan fasilitas</h2><p>Inventaris fasilitas kesehatan yang tercatat.</p></div><span class="tag">Kota Yogyakarta</span></section>
<div class="metrics" id="metrics"></div>
<div class="dashboard-grid">
  <section class="panel map-panel"><div class="panel-head"><div><h2>Peta persebaran</h2><p>Lokasi fasilitas berdasarkan kategori.</p></div><a class="small-link" href="peta.php">Buka peta <i class="bi bi-arrow-up-right"></i></a></div>
  <div id="map" aria-label="Peta Kota Yogyakarta"></div><div class="map-foot" id="legend"></div></section>
  <section class="panel"><div class="panel-head"><div><h2>Distribusi kategori</h2><p>Komposisi inventaris fasilitas.</p></div></div>
  <div class="chart-box"><canvas id="categoriesChart" aria-label="Distribusi kategori"></canvas></div><div id="categoryList" class="distribution"></div></section>
</div>
<section class="panel mt-4"><div class="panel-head"><div><h2>Fasilitas per kemantren</h2><p>Perbandingan jumlah fasilitas dalam basis data.</p></div><a class="small-link" href="persebaran.php">Lihat persebaran <i class="bi bi-arrow-up-right"></i></a></div><div class="chart-box wide-chart"><canvas id="regionsChart" aria-label="Jumlah per kemantren"></canvas></div></section>
<?php elseif ($page !== 'detail'): ?>
<header class="page-intro"><span class="eyebrow">SISTEM INFORMASI GEOGRAFIS</span><h1><?= e(PAGES[$page][0]) ?></h1><p><?= e(PAGES[$page][2]) ?></p></header>
<section class="panel tools" aria-label="Pengaturan">
<?php if ($page === 'peta'): ?><label>Nama fasilitas<input class="form-control" id="search" maxlength="180" placeholder="Cari nama fasilitas"></label><?php endif ?>
<label>Kategori<select class="form-select" id="category"><option value="">Semua kategori</option></select></label>
<?php if ($page === 'peta' || $page === 'nearby'): ?><label>Wilayah<select class="form-select" id="region"><option value="">Semua wilayah</option></select></label><?php endif ?>
<?php if (in_array($page,['analysis','distribution'])): ?><label>Radius garis lurus<select class="form-select" id="radius"><option value="1">1 km</option><option value="3">3 km</option><option value="5">5 km</option></select></label><?php endif ?>
<?php if ($page === 'nearby'): ?><button class="btn btn-primary" id="locate"><i class="bi bi-crosshair"></i> Gunakan lokasi saya</button><?php endif ?>
<button class="btn btn-outline-secondary" id="reset"><i class="bi bi-arrows-fullscreen"></i> Reset peta</button>
</section>
<?php if ($page === 'nearby'): ?><p class="hint" id="locationStatus" role="status">Klik peta untuk memilih titik. Jarak dihitung secara garis lurus dalam kilometer.</p><?php endif ?>
<?php if (in_array($page,['analysis','distribution'])): ?><p class="hint">Radius garis lurus mengukur cakupan geografis dari fasilitas yang tercatat. Kondisi jalan, fasilitas di luar wilayah, kapasitas pelayanan, dan kebutuhan penduduk berada di luar cakupan perhitungan.</p><?php endif ?>
<div class="<?= in_array($page,['peta','nearby']) ? 'dashboard-grid' : '' ?>">
<section class="panel map-panel"><div id="map" aria-label="Peta <?= e(PAGES[$page][0]) ?>"></div><div id="legend" class="map-foot"></div></section>
<?php if (in_array($page,['peta','nearby'])): ?><section class="panel"><div class="panel-head"><h2>Daftar fasilitas</h2></div><div class="results" id="results"></div></section><?php endif ?>
</div>
<?php if (in_array($page,['analysis','distribution'])): ?>
<div id="geoStatus" class="hint" role="status"></div>
<div id="metrics" class="metrics mt-3"></div>
<section class="panel mt-4"><div class="panel-head"><h2>Perbandingan kemantren</h2></div>
<?php if ($page === 'distribution'): ?><div class="chart-box wide-chart"><canvas id="regionsChart" aria-label="Perbandingan jumlah fasilitas"></canvas></div><div class="distribution" id="categoryList"></div><?php endif ?>
<div class="table-responsive"><table class="table" id="comparison"><thead><tr><th>Kemantren</th><th>Fasilitas</th><th>Luas wilayah</th><th>Dalam radius</th><th>Di luar radius</th><th>Cakupan</th></tr></thead><tbody></tbody></table></div></section>
<?php endif ?>
<?php else: ?><section class="panel detail" id="detail"></section><?php endif ?>
<?php layoutEnd($page); ?>

