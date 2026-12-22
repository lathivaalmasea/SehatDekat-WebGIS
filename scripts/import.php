<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../includes/app.php';
try {
    $records = json_decode(file_get_contents(__DIR__.'/../data/fasilitas-ssfk.json'), true, 512, JSON_THROW_ON_ERROR);
    $regions = array_column(run('SELECT kode,id FROM wilayah_administratif')->fetchAll(),'id','kode');
    db()->beginTransaction();
    $count = 0;
    foreach ($records as $row) {
        $count += run('INSERT INTO fasilitas_kesehatan
            (external_key,nama,kategori_id,wilayah_id,latitude,longitude,alamat,layanan,sumber,tanggal_data)
            VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE external_key=VALUES(external_key)',
            [$row['external_key'],$row['nama'],$row['kategori_id'],$regions[$row['wilayah']] ?? null,$row['latitude'],
                $row['longitude'],$row['alamat'],$row['layanan'],$row['sumber'],$row['tanggal_data']])->rowCount();
    }
    db()->commit();
    echo "Snapshot: ".count($records)." baris. Ditambahkan: $count.".PHP_EOL;
} catch (Throwable $error) {
    if (isset($regions) && db()->inTransaction()) db()->rollBack();
    fwrite(STDERR,"Impor gagal: ".$error->getMessage().PHP_EOL);
    exit(1);
}
