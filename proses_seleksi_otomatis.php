<?php

require_once __DIR__ . '/core/bootstrap.php';

use App\Controllers\AdminController;
use App\Repositories\PendaftaranRepository;
use Core\Database;

$dbConfig = require BASE_PATH . '/config/database.php';
$kualifikasiConfig = require BASE_PATH . '/config/kualifikasi.php';
$database = new Database($dbConfig);
$pendaftaranInterface = new PendaftaranRepository($database);
$controller = new AdminController($pendaftaranInterface, $database);

$controller->runAutoSelection($_POST, $kualifikasiConfig, $_SERVER['REQUEST_METHOD'] ?? 'GET');
