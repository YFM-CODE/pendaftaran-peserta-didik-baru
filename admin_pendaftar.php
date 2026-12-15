<?php

require_once __DIR__ . '/core/bootstrap.php';

use App\Filters\PendaftaranFilter;
use App\Models\Pendaftaran;
use App\Repositories\PendaftaranRepository;
use App\Services\KualifikasiEvaluator;
use Core\Auth;
use Core\Csrf;
use Core\Database;

Auth::requireAdmin();

$pageTitle = 'Panel Seleksi Panitia PPDB — SMK PGRI 2 Ponorogo';
$activePage = 'admin';

$adminUser = Auth::user();
$adminSuccess = flash_pull('_admin_success', '');
$adminError = flash_pull('_admin_error', '');
$csrfToken = Csrf::token();

$kualifikasiConfig = require BASE_PATH . '/config/kualifikasi.php';
$evaluator = new KualifikasiEvaluator($kualifikasiConfig);

$filter = new PendaftaranFilter($_GET, 10);
$stats = ['total' => 0, 'RPL' => 0, 'TKJ' => 0, 'menunggu' => 0, 'diterima' => 0, 'ditolak' => 0, 'diterima_RPL' => 0, 'diterima_TKJ' => 0];
$pagination = ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => 10, 'total_pages' => 1];
$dbError = '';

try {
    $dbConfig = require BASE_PATH . '/config/database.php';
    $database = new Database($dbConfig);
    $pendaftaranInterface = new PendaftaranRepository($database);
    $stats = $pendaftaranInterface->countStats();
    $pagination = $pendaftaranInterface->paginate($filter);
} catch (Throwable $e) {
    $dbError = 'Gagal memuat data pendaftar dari database.';
}

$sisaKuotaRpl = max(0, $evaluator->getKuota('RPL') - (int) ($stats['diterima_RPL'] ?? 0));
$sisaKuotaTkj = max(0, $evaluator->getKuota('TKJ') - (int) ($stats['diterima_TKJ'] ?? 0));

$currentQuery = $filter->toQueryString();
$exportQuery = $filter->toQueryString(['page' => '']);

require __DIR__ . '/views/partials/head.php';
require __DIR__ . '/views/partials/navbar.php';
?>

<main id="konten-utama" class="flex-grow-1">
    <section class="ox-page-banner" aria-labelledby="judul-admin-panel">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <nav aria-label="Breadcrumb" class="ox-breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="index.php">Beranda</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Panel Panitia PPDB</li>
                        </ol>
                    </nav>
                    <h1 id="judul-admin-panel" class="ox-page-banner__title">Panel Seleksi Panitia PPDB</h1>
                    <p class="ox-page-banner__sub">
                        Masuk sebagai <strong><?= e($adminUser['display_name'] ?? 'Panitia PPDB') ?></strong> &mdash; Tentukan status penerimaan calon siswa.
                    </p>
                </div>
                <div>
                    <a href="admin_logout.php" class="ox-btn ox-btn--ghost-light py-2 px-3 small">Keluar (Logout)</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Strip Ringkasan Seleksi Live -->
    <section class="ox-stats-bar" aria-label="Ringkasan status seleksi">
        <div class="container">
            <div class="row g-3">
                <div class="col-6 col-md-3 ox-stats-bar__item">
                    <span class="ox-stats-bar__value"><?= e($stats['total']) ?></span>
                    <span class="ox-stats-bar__label">Total Pendaftar</span>
                </div>
                <div class="col-6 col-md-3 ox-stats-bar__item">
                    <span class="ox-stats-bar__value text-warning-emphasis"><?= e($stats['menunggu']) ?></span>
                    <span class="ox-stats-bar__label">Menunggu Verifikasi</span>
                </div>
                <div class="col-6 col-md-3 ox-stats-bar__item">
                    <span class="ox-stats-bar__value text-success"><?= e($stats['diterima']) ?></span>
                    <span class="ox-stats-bar__label">Diterima</span>
                </div>
                <div class="col-6 col-md-3 ox-stats-bar__item">
                    <span class="ox-stats-bar__value text-danger"><?= e($stats['ditolak']) ?></span>
                    <span class="ox-stats-bar__label">Ditolak</span>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <?php if ($adminSuccess !== ''): ?>
                <div class="alert alert-success rounded-3 border-0 border-start border-4 border-success shadow-sm mb-4" role="alert">
                    <?= e($adminSuccess) ?>
                </div>
            <?php endif; ?>

            <?php if ($adminError !== '' || $dbError !== ''): ?>
                <div class="alert alert-danger rounded-3 border-0 border-start border-4 border-danger shadow-sm mb-4" role="alert">
                    <?= e($adminError !== '' ? $adminError : $dbError) ?>
                </div>
            <?php endif; ?>

            <!-- Filter Lengkap (Search, Jurusan, Status, Rentang Tanggal) -->
            <div class="ox-form-surface mb-4">
                <form action="admin_pendaftar.php" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="admin_search" class="form-label">Cari Siswa</label>
                        <input type="text" id="admin_search" name="search" class="form-control" placeholder="Nama / NISN / Sekolah" value="<?= e($filter->getSearch()) ?>">
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="admin_jurusan" class="form-label">Jurusan</label>
                        <select id="admin_jurusan" name="jurusan" class="form-select">
                            <option value="">Semua</option>
                            <option value="RPL" <?= $filter->getJurusan() === 'RPL' ? 'selected' : '' ?>>RPL</option>
                            <option value="TKJ" <?= $filter->getJurusan() === 'TKJ' ? 'selected' : '' ?>>TKJ</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="admin_status" class="form-label">Status Seleksi</label>
                        <select id="admin_status" name="status" class="form-select">
                            <option value="">Semua</option>
                            <?php foreach (Pendaftaran::$statusOptions as $opt): ?>
                                <option value="<?= e($opt) ?>" <?= $filter->getStatus() === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="admin_sort" class="form-label">Urutkan</label>
                        <select id="admin_sort" name="sort" class="form-select">
                            <option value="terbaru" <?= $filter->getSort() === 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
                            <option value="nilai_desc" <?= $filter->getSort() === 'nilai_desc' ? 'selected' : '' ?>>Nilai Tertinggi (Ranking)</option>
                            <option value="nama_asc" <?= $filter->getSort() === 'nama_asc' ? 'selected' : '' ?>>Nama A–Z</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 d-flex gap-2">
                        <button type="submit" class="ox-btn ox-btn--navy py-2 px-3 flex-grow-1">Filter</button>
                        <a href="admin_pendaftar.php" class="ox-btn ox-btn--outline-navy py-2 px-3">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Tabel Seleksi Panitia -->
            <div class="ox-form-surface">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
                    <div>
                        <p class="mb-1 small text-secondary">
                            Total cocok filter: <strong><?= e($pagination['total']) ?></strong> calon siswa &bull;
                            Sisa kuota: <strong>RPL <?= e($sisaKuotaRpl) ?>/<?= e($evaluator->getKuota('RPL')) ?></strong>,
                            <strong>TKJ <?= e($sisaKuotaTkj) ?>/<?= e($evaluator->getKuota('TKJ')) ?></strong>
                        </p>
                        <p class="mb-0 small text-muted">
                            Aturan kualifikasi: RPL &ge; <?= e(number_format($evaluator->getMinNilai('RPL'), 0)) ?>, TKJ &ge; <?= e(number_format($evaluator->getMinNilai('TKJ'), 0)) ?>, Usia &le; <?= e($evaluator->getMaxUsia()) ?> tahun.
                        </p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <form action="proses_seleksi_otomatis.php" method="POST">
                            <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
                            <button type="submit" class="ox-btn ox-btn--navy py-2 px-3 small">
                                Terapkan Seleksi Otomatis
                            </button>
                        </form>
                        <a href="export_csv.php<?= $exportQuery !== '' ? '?' . e($exportQuery) : '' ?>" class="ox-btn ox-btn--outline-navy py-2 px-3 small">
                            Unduh CSV (Excel) &darr;
                        </a>
                    </div>
                </div>

                <?php if (empty($pagination['items'])): ?>
                    <p class="text-center text-secondary py-5 mb-0">Belum ada data pendaftar yang sesuai filter.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 ox-data-table">
                            <thead>
                                <tr>
                                    <th scope="col">No. Reg</th>
                                    <th scope="col">Nama &amp; NISN</th>
                                    <th scope="col">Jurusan &amp; Nilai</th>
                                    <th scope="col">Rekomendasi Sistem</th>
                                    <th scope="col">Status Saat Ini</th>
                                    <th scope="col">Keputusan Panitia</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pagination['items'] as $row): ?>
                                    <?php
                                    $regNo = Pendaftaran::formatRegistrationNumber($row['id'] ?? 0, $row['tanggal_daftar'] ?? null);
                                    $currStatus = $row['status'] ?? 'Menunggu Verifikasi';
                                    $badgeClass = Pendaftaran::statusBadgeClass($currStatus);
                                    $eval = $evaluator->evaluate($row);
                                    ?>
                                    <tr>
                                        <td><code><?= e($regNo) ?></code></td>
                                        <td>
                                            <div class="fw-semibold"><?= e($row['nama_lengkap'] ?? '-') ?></div>
                                            <div class="small text-secondary">NISN: <code><?= e($row['nisn'] ?? '-') ?></code> &bull; <?= e($row['asal_sekolah'] ?? '-') ?></div>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill <?= ($row['jurusan'] ?? '') === 'RPL' ? 'text-bg-primary' : 'text-bg-success' ?>"><?= e($row['jurusan'] ?? '-') ?></span>
                                            <div class="small fw-semibold mt-1">Nilai: <?= e(number_format((float) ($row['nilai_rata_rata'] ?? 0), 2)) ?></div>
                                            <div class="small text-muted">Usia: <?= e($eval['usia'] !== null ? $eval['usia'] . ' th' : '-') ?></div>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill <?= e($eval['badge']) ?>"><?= e($eval['label']) ?></span>
                                            <div class="small text-muted mt-1"><?= e($eval['alasan']) ?></div>
                                        </td>
                                        <td><span class="badge rounded-pill <?= e($badgeClass) ?>"><?= e($currStatus) ?></span></td>
                                        <td>
                                            <form action="proses_status.php" method="POST" class="d-flex gap-2 align-items-center">
                                                <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="id" value="<?= e($row['id'] ?? 0) ?>">
                                                <input type="hidden" name="return_query" value="<?= e($currentQuery) ?>">
                                                <select name="status" class="form-select form-select-sm" aria-label="Pilih status untuk <?= e($row['nama_lengkap'] ?? '') ?>">
                                                    <?php foreach (Pendaftaran::$statusOptions as $opt): ?>
                                                        <option value="<?= e($opt) ?>" <?= $currStatus === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-dark text-nowrap">Simpan</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($pagination['total_pages'] > 1): ?>
                        <nav aria-label="Navigasi halaman panel panitia" class="mt-4">
                            <ul class="pagination pagination-sm justify-content-end mb-0">
                                <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                                    <li class="page-item <?= $p === $pagination['page'] ? 'active' : '' ?>">
                                        <a class="page-link" href="admin_pendaftar.php?<?= e($filter->toQueryString(['page' => $p])) ?>"><?= e($p) ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
