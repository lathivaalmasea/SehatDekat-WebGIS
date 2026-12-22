<?php
require __DIR__.'/../includes/app.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        http_response_code(405);
        echo json_encode(['error'=>'Gunakan metode GET.']);
        exit;
    }
    foreach (['id','kategori_id','wilayah_id','q'] as $key) {
        if (!isset($_GET[$key])) continue;
        if (!is_string($_GET[$key]) || ($key === 'q' ? strlen($_GET[$key]) > 180 :
            filter_var($_GET[$key],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) === false)) {
            http_response_code(400);
            echo json_encode(['error'=>'Parameter pencarian tidak valid.']);
            exit;
        }
    }
    echo json_encode(catalog($_GET), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(503);
    echo json_encode(['error'=>'Data belum dapat dimuat. Periksa konfigurasi lokal dan layanan MariaDB.']);
}
