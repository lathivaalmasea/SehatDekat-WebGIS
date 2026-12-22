<?php
require __DIR__.'/../includes/layout.php';
require __DIR__.'/../includes/admin.php';
adminSession();
$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$authorized = isset($_SESSION['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
            http_response_code(403);
            throw new InvalidArgumentException('Token formulir tidak valid. Muat ulang halaman.');
        }
        $action = input('action',30);
        if ($action === 'login') {
            $user = run('SELECT * FROM users WHERE username=?',[input('username',60)])->fetch();
            $password = input('password',72,false,false);
            if (!$user || !password_verify($password,$user['password_hash'])) {
                http_response_code(401);
                throw new InvalidArgumentException('Nama pengguna atau kata sandi salah.');
            }
            session_regenerate_id(true);
            $_SESSION = ['admin'=>$user['id'],'last_seen'=>time(),'csrf'=>bin2hex(random_bytes(32))];
        } elseif (!$authorized) {
            http_response_code(403);
            throw new InvalidArgumentException('Masuk sebagai administrator untuk melanjutkan.');
        } elseif ($action === 'logout') {
            $_SESSION = [];
             $cookie = session_get_cookie_params();
            unset($cookie['lifetime']);
            setcookie(session_name(),'',$cookie + ['expires'=>time()-3600]);
            session_destroy();
        } else {
            mutate($action);
            $_SESSION['flash'] = 'Perubahan berhasil disimpan.';
        }
        header('Location: index.php',true,303);
        exit;
    } catch (InvalidArgumentException $exception) {
        if (http_response_code() < 400) http_response_code(422);
        $message = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code($exception->getCode() === '23000' ? 409 : 503);
        $message = $exception->getCode() === '23000'
            ? 'Perubahan bertentangan dengan data yang ada. Kategori yang masih digunakan tidak dapat dihapus.'
            : 'Database belum dapat mengolah permintaan.';
    } catch (Throwable $exception) {
        http_response_code(503);
        $message = 'Periksa konfigurasi lokal dan layanan database.';
        error_log($exception->getMessage());
    }
}
$catalog = null;
$edit = [];
$total = 0;
if ($authorized) {
    try {
        $filter = [];
        foreach (['q','kategori_id','wilayah_id'] as $key) {
            if (isset($_GET[$key]) && is_string($_GET[$key])) $filter[$key] = substr($_GET[$key],0,180);
        }
        $catalog = catalog($filter);
        $total = (int)run('SELECT COUNT(*) FROM fasilitas_kesehatan')->fetchColumn();
        $candidate = filter_var($_GET['edit'] ?? null,FILTER_VALIDATE_INT);
        if ($candidate > 0) $edit = facilities(['id'=>$candidate])[0] ?? [];
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        $message = 'Data admin gagal dimuat. Periksa database.';
    }
}
layoutStart('admin','../');
?>
<header class="page-intro"><span class="eyebrow">ADMINISTRASI</span><h1>Kelola inventaris</h1><p>Kelola catatan fasilitas kesehatan dan kategori.</p></header>
<?php if ($message): ?><div class="notice" role="status"><?= e($message) ?></div><?php endif ?>
<?php if (!$authorized): ?>
<section class="panel login"><div class="panel-head"><h2>Masuk ke Administrator</h2></div>
<form method="post" class="admin-form"><?= csrfField() ?><input type="hidden" name="action" value="login">
<label>Nama pengguna<input class="form-control" name="username" required maxlength="60" autocomplete="username"></label>
<label>Kata sandi<input class="form-control" name="password" type="password" required maxlength="72" autocomplete="current-password"></label>
<div class="actions"><button class="btn btn-primary">Masuk</button></div></form></section>
<?php else: ?>
<form method="post" class="mb-3"><?= csrfField() ?><button class="btn btn-outline-secondary" name="action" value="logout">Keluar</button></form>
<?php if ($catalog): ?>
<div class="metrics mb-3"><article class="panel metric"><span class="metric-label">Total fasilitas</span><strong><?= $total ?></strong></article>
<article class="panel metric"><span class="metric-label">Kategori</span><strong><?= count($catalog['categories']) ?></strong></article>
<article class="panel metric"><span class="metric-label">Wilayah</span><strong><?= count($catalog['regions']) ?></strong></article></div>
<section class="panel mb-3" id="form"><div class="panel-head"><h2><?= $edit ? 'Ubah fasilitas' : 'Tambah fasilitas' ?></h2></div>
<form method="post" class="admin-form"><?= csrfField() ?>
<input type="hidden" name="action" value="facility"><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
<?php foreach (['nama'=>['Nama',180],'latitude'=>['Latitude',20],'longitude'=>['Longitude',20],'alamat'=>['Alamat',255],'layanan'=>['Layanan',255],'kontak'=>['Kontak',120],'sumber'=>['Sumber data',255],'tanggal_data'=>['Tanggal data',10]] as $key=>[$label,$max]): ?>
<label><?= e($label) ?><input class="form-control" name="<?= e($key) ?>" value="<?= e($edit[$key] ?? '') ?>" maxlength="<?= $max ?>"
<?= in_array($key,['nama','latitude','longitude']) ? 'required' : '' ?> <?= $key === 'tanggal_data' ? 'type="date"' : '' ?> <?= in_array($key,['latitude','longitude']) ? 'inputmode="decimal"' : '' ?>></label>
<?php endforeach ?>
<label>Kategori<?php adminSelect('kategori_id',$catalog['categories'],$edit['kategori_id'] ?? '',true); ?></label>
<label>Kemantren<?php adminSelect('wilayah_id',$catalog['regions'],$edit['wilayah_id'] ?? '',true); ?></label>
<div class="actions"><button class="btn btn-primary">Simpan fasilitas</button><?php if ($edit): ?><a href="index.php#form">Batal</a><?php endif ?></div></form></section>
<section class="panel mb-3"><div class="panel-head"><h2>Daftar fasilitas (<?= count($catalog['facilities']) ?>)</h2></div>
<form class="tools"><label>Nama<input class="form-control" name="q" maxlength="180" value="<?= e($filter['q'] ?? '') ?>"></label>
<label>Kategori<?php adminSelect('kategori_id',$catalog['categories'],$filter['kategori_id'] ?? ''); ?></label>
<label>Kemantren<?php adminSelect('wilayah_id',$catalog['regions'],$filter['wilayah_id'] ?? ''); ?></label>
<button class="btn btn-primary">Cari</button><a class="btn btn-outline-secondary" href="index.php">Reset</a></form>
<div class="table-responsive"><table class="table"><thead><tr><th>Nama</th><th>Kategori</th><th>Wilayah</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($catalog['facilities'] as $row): ?><tr><th scope="row"><?= e($row['nama']) ?></th><td><?= e($row['kategori']) ?></td><td><?= e($row['wilayah']) ?></td>
<td><a class="btn btn-sm btn-outline-secondary" href="?edit=<?= e($row['id']) ?>#form">Ubah</a>
<form method="post" class="inline" data-confirm="Hapus fasilitas ini?"><?= csrfField() ?><input type="hidden" name="id" value="<?= e($row['id']) ?>"><button class="btn btn-sm btn-outline-danger" name="action" value="delete_facility">Hapus</button></form></td></tr><?php endforeach ?>
<?php if (!$catalog['facilities']): ?><tr><td colspan="4">Tidak ada fasilitas yang cocok.</td></tr><?php endif ?></tbody></table></div></section>
<section class="panel"><div class="panel-head"><h2>Kelola kategori</h2></div>
<?php foreach ([...$catalog['categories'],['id'=>'','nama'=>'','warna'=>'#0f766e']] as $cat): ?>
<form method="post" class="category-form"><?= csrfField() ?><input type="hidden" name="id" value="<?= e($cat['id']) ?>">
<input class="form-control" type="text" aria-label="Nama kategori" name="nama" value="<?= e($cat['nama']) ?>" required maxlength="80" placeholder="Kategori baru">
<input type="color" aria-label="Warna kategori" name="warna" value="<?= e($cat['warna']) ?>">
<button class="btn btn-primary" name="action" value="category"><?= $cat['id'] ? 'Simpan' : 'Tambah' ?></button>
<?php if ($cat['id']): ?><button class="btn btn-outline-danger" name="action" value="delete_category" formnovalidate data-confirm="Hapus kategori ini?">Hapus</button><?php endif ?></form>
<?php endforeach ?></section>
<?php endif; endif ?>
<script src="../assets/js/admin.js" defer></script>
<?php layoutEnd('admin'); ?>


