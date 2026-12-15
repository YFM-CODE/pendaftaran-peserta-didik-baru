<?php

require_once __DIR__ . '/core/bootstrap.php';

use App\Exports\PendaftaranExport;
use App\Filters\PendaftaranFilter;
use App\Repositories\PendaftaranRepository;
use Core\Database;

try {
    $dbConfig = require BASE_PATH . '/config/database.php';
    $database = new Database($dbConfig);
    $pendaftaranInterface = new PendaftaranRepository($database);

    $filter = new PendaftaranFilter($_GET);
    $rows = $pendaftaranInterface->getAllFiltered($filter);

    $export = new PendaftaranExport();
    $filename = 'data_pendaftar_ppdb_' . date('Ymd_His') . '.csv';
    $export->streamCsv($rows, $filename);
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Gagal mengekspor data pendaftar. Pastikan layanan MySQL aktif.';
}
