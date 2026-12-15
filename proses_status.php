<?php

require_once __DIR__ . '/core/bootstrap.php';

use App\Controllers\AdminController;
use App\Repositories\PendaftaranRepository;
use Core\Database;

$dbConfig = require BASE_PATH . '/config/database.php';
$database = new Database($dbConfig);
$pendaftaranInterface = new PendaftaranRepository($database);
$controller = new AdminController($pendaftaranInterface, $database);

$controller->updateStatus($_POST, $_SERVER['REQUEST_METHOD'] ?? 'GET');
