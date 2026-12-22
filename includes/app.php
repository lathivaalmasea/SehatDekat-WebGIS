<?php
declare(strict_types=1);
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $path = __DIR__.'/../config/local.php';
        $config = is_file($path) ? require $path : [];
        $dsn = getenv('SEHATDEKAT_DSN') ?: ($config['dsn'] ?? '');
        if (!$dsn) throw new RuntimeException('Konfigurasi database belum tersedia.');
        $pdo = new PDO($dsn, getenv('SEHATDEKAT_DB_USER') ?: ($config['user'] ?? ''),
            getenv('SEHATDEKAT_DB_PASSWORD') ?: ($config['password'] ?? ''),
            [PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    }
    return $pdo;
}
function run(string $sql,array $args=[]): PDOStatement {
    $statement = db()->prepare($sql);
    $statement->execute($args);
    return $statement;
}
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8'); }
function facilities(array $filter=[]): array {
    $sql = 'SELECT f.*,k.nama kategori,k.warna,w.nama wilayah,w.kode,w.kota FROM fasilitas_kesehatan f
        JOIN kategori_fasilitas k ON k.id=f.kategori_id JOIN wilayah_administratif w ON w.id=f.wilayah_id WHERE 1=1';
    $args = [];
    foreach (['id','kategori_id','wilayah_id'] as $key) {
        if (!empty($filter[$key])) { $sql .= " AND f.$key=?"; $args[] = (int)$filter[$key]; }
    }
    if (isset($filter['q']) && $filter['q'] !== '') {
        $sql .= " AND f.nama LIKE ? ESCAPE '!'";
        $args[] = '%'.strtr(trim($filter['q']),['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
    }
    return run($sql.' ORDER BY f.nama,f.id',$args)->fetchAll();
}
function catalog(array $filter=[]): array {
    return ['categories'=>run('SELECT * FROM kategori_fasilitas ORDER BY id')->fetchAll(),
        'regions'=>run('SELECT * FROM wilayah_administratif ORDER BY kota,nama')->fetchAll(),
        'facilities'=>facilities($filter)];
}

