<?php

require_once __DIR__ . '/core/bootstrap.php';

use App\Repositories\PendaftaranRepository;
use Core\Database;

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
}

$nisn = isset($_GET['nisn']) && !is_array($_GET['nisn'])
    ? trim(str_replace("\0", '', (string) $_GET['nisn']))
    : '';

if (!preg_match('/^\d{10}$/', $nisn)) {
    http_response_code(422);
    echo json_encode([
        'valid'   => false,
        'exists'  => false,
        'message' => 'NISN harus terdiri dari tepat 10 digit angka.',
    ]);
    exit;
}

try {
    $dbConfig = require BASE_PATH . '/config/database.php';
    $database = new Database($dbConfig);
    $pendaftaranInterface = new PendaftaranRepository($database);

    $exists = $pendaftaranInterface->existsByNisn($nisn);

    echo json_encode([
        'valid'   => true,
        'exists'  => $exists,
        'message' => $exists
            ? 'NISN ' . $nisn . ' sudah terdaftar sebelumnya. Setiap NISN hanya dapat mendaftar satu kali.'
            : 'NISN tersedia dan siap didaftarkan.',
    ]);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode([
        'valid'   => true,
        'exists'  => false,
        'message' => 'Pemeriksaan server otomatis tidak tersedia sementara; validasi tetap dijalankan saat kirim.',
    ]);
}
