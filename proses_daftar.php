<?php

require_once __DIR__ . '/core/bootstrap.php';

use App\Controllers\PendaftaranController;
use App\Repositories\PendaftaranRepository;
use Core\Database;

// Composition Root: Wiring Constructor Dependency Injection terpusat
$dbConfig = require BASE_PATH . '/config/database.php';
$database = new Database($dbConfig);
$pendaftaranInterface = new PendaftaranRepository($database);
$controller = new PendaftaranController($pendaftaranInterface, $database);

$controller->store($_POST, $_SERVER['REQUEST_METHOD'] ?? 'GET');
