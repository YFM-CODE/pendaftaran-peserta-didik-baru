<?php

require_once __DIR__ . '/core/bootstrap.php';

use App\Controllers\AdminController;
use App\Repositories\PendaftaranRepository;
use Core\Auth;
use Core\Csrf;
use Core\Database;

if (Auth::check()) {
    redirect('admin_pendaftar.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $dbConfig = require BASE_PATH . '/config/database.php';
    $adminConfig = require BASE_PATH . '/config/admin.php';
    $database = new Database($dbConfig);
    $pendaftaranInterface = new PendaftaranRepository($database);
    $controller = new AdminController($pendaftaranInterface, $database);
    $controller->login($_POST, $adminConfig, $_SERVER['REQUEST_METHOD']);
}

$pageTitle = 'Login Panitia PPDB — SMK PGRI 2 Ponorogo';
$activePage = 'admin';
$adminError = flash_pull('_admin_error', '');
$adminSuccess = flash_pull('_admin_success', '');
$csrfToken = Csrf::token();

require __DIR__ . '/views/partials/head.php';
require __DIR__ . '/views/partials/navbar.php';
?>

<main id="konten-utama" class="flex-grow-1 py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <section class="ox-form-surface" aria-labelledby="judul-login-panitia">
                    <div class="mb-4">
                        <span class="ox-section__eyebrow">Akses Khusus Panitia</span>
                        <h1 id="judul-login-panitia" class="ppdb-serif h3 text-dark mb-1">Login Panitia PPDB</h1>
                        <p class="small text-secondary mb-0">Masuk untuk memverifikasi dan menentukan status seleksi calon siswa.</p>
                    </div>

                    <?php if ($adminError !== ''): ?>
                        <div class="alert alert-danger rounded-3 border-0 border-start border-4 border-danger small" role="alert">
                            <?= e($adminError) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($adminSuccess !== ''): ?>
                        <div class="alert alert-success rounded-3 border-0 border-start border-4 border-success small" role="alert">
                            <?= e($adminSuccess) ?>
                        </div>
                    <?php endif; ?>

                    <form action="admin_login.php" method="POST" novalidate>
                        <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">

                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input
                                type="text"
                                id="username"
                                name="username"
                                class="form-control"
                                autocomplete="username"
                                placeholder="panitia"
                                required
                            >
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                autocomplete="current-password"
                                placeholder="••••••••"
                                required
                            >
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="ox-btn ox-btn--navy">Masuk Panel Panitia &rarr;</button>
                        </div>
                    </form>

                    <hr class="my-4">
                    <p class="small text-muted mb-0">
                        Akun demo penguji: username <code>panitia</code>, password <code>ppdb2026</code>.
                    </p>
                </section>
            </div>
        </div>
    </div>
</main>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
