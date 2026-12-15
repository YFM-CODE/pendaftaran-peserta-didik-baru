<?php

require_once __DIR__ . '/core/bootstrap.php';

use App\Filters\PendaftaranFilter;
use App\Models\Pendaftaran;
use App\Repositories\PendaftaranRepository;
use Core\Database;

$pageTitle = 'Data Pendaftar PPDB — SMK PGRI 2 Ponorogo';
$activePage = 'pendaftar';

$filter = new PendaftaranFilter($_GET, 10);
$pagination = [
    'items'       => [],
    'total'       => 0,
    'page'        => 1,
    'per_page'    => 10,
    'total_pages' => 1,
];
$dbError = '';

try {
    $dbConfig = require BASE_PATH . '/config/database.php';
    $database = new Database($dbConfig);
    $pendaftaranInterface = new PendaftaranRepository($database);
    $pagination = $pendaftaranInterface->paginate($filter);
} catch (Throwable $e) {
    $dbError = 'Gagal memuat data dari database. Pastikan layanan MySQL XAMPP aktif.';
}

$exportQuery = $filter->toQueryString(['page' => '']);

require __DIR__ . '/views/partials/head.php';
require __DIR__ . '/views/partials/navbar.php';
?>

<main id="konten-utama" class="flex-grow-1">
    <section class="ox-page-banner" aria-labelledby="judul-pendaftar">
        <div class="container">
            <nav aria-label="Breadcrumb" class="ox-breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Beranda</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Data Pendaftar</li>
                </ol>
            </nav>
            <h1 id="judul-pendaftar" class="ox-page-banner__title">Data Pendaftar PPDB</h1>
            <p class="ox-page-banner__sub">
                Transparansi pendaftar SMK PGRI 2 Ponorogo yang tercatat secara resmi.
            </p>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <!-- Panel Filter & Ekspor -->
            <div class="ox-form-surface mb-4">
                <form action="daftar_pendaftar.php" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label for="search" class="form-label">Cari Pendaftar</label>
                        <input
                            type="text"
                            id="search"
                            name="search"
                            class="form-control"
                            placeholder="Nama lengkap, NISN, atau asal sekolah..."
                            value="<?= e($filter->getSearch()) ?>"
                        >
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="filter_jurusan" class="form-label">Jurusan</label>
                        <select id="filter_jurusan" name="jurusan" class="form-select">
                            <option value="">Semua</option>
                            <option value="RPL" <?= $filter->getJurusan() === 'RPL' ? 'selected' : '' ?>>RPL</option>
                            <option value="TKJ" <?= $filter->getJurusan() === 'TKJ' ? 'selected' : '' ?>>TKJ</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="filter_sort" class="form-label">Urutkan</label>
                        <select id="filter_sort" name="sort" class="form-select">
                            <option value="terbaru" <?= $filter->getSort() === 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
                            <option value="nilai_desc" <?= $filter->getSort() === 'nilai_desc' ? 'selected' : '' ?>>Nilai Tertinggi</option>
                            <option value="nama_asc" <?= $filter->getSort() === 'nama_asc' ? 'selected' : '' ?>>Nama A–Z</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="ox-btn ox-btn--navy py-2 px-3 flex-grow-1">Terapkan</button>
                        <a href="daftar_pendaftar.php" class="ox-btn ox-btn--outline-navy py-2 px-3">Reset</a>
                    </div>
                </form>
            </div>

            <?php if ($dbError !== ''): ?>
                <div class="alert alert-danger rounded-3 border-0 border-start border-4 border-danger shadow-sm" role="alert">
                    <?= e($dbError) ?>
                </div>
            <?php else: ?>
                <div class="ox-form-surface">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                        <p class="mb-0 small text-secondary">
                            Menampilkan <strong><?= e(count($pagination['items'])) ?></strong> dari <strong><?= e($pagination['total']) ?></strong> pendaftar terdaftar.
                        </p>
                        <a href="export_csv.php<?= $exportQuery !== '' ? '?' . e($exportQuery) : '' ?>" class="ox-btn ox-btn--outline-navy py-2 px-3 small">
                            Unduh CSV (Excel) &darr;
                        </a>
                    </div>

                    <?php if (empty($pagination['items'])): ?>
                        <div class="text-center py-5">
                            <p class="ppdb-serif h5 text-dark mb-2">Belum ada data pendaftar yang cocok</p>
                            <p class="text-secondary small mb-3">Silakan ubah kata kunci pencarian atau mulai pendaftaran baru.</p>
                            <a href="daftar.php" class="ox-btn ox-btn--navy py-2 px-4">Isi Formulir PPDB &rarr;</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 ox-data-table">
                                <thead>
                                    <tr>
                                        <th scope="col">No. Registrasi</th>
                                        <th scope="col">Nama Lengkap</th>
                                        <th scope="col">NISN</th>
                                        <th scope="col">Asal Sekolah</th>
                                        <th scope="col">No. HP</th>
                                        <th scope="col">Jurusan</th>
                                        <th scope="col">Nilai</th>
                                        <th scope="col">Status Seleksi</th>
                                        <th scope="col">Waktu Daftar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pagination['items'] as $row): ?>
                                        <?php
                                        $regNo = Pendaftaran::formatRegistrationNumber($row['id'] ?? 0, $row['tanggal_daftar'] ?? null);
                                        $isRpl = ($row['jurusan'] ?? '') === 'RPL';
                                        $rowStatus = $row['status'] ?? 'Menunggu Verifikasi';
                                        $rowStatusBadge = Pendaftaran::statusBadgeClass($rowStatus);
                                        ?>
                                        <tr>
                                            <td><code><?= e($regNo) ?></code></td>
                                            <td class="fw-semibold"><?= e($row['nama_lengkap'] ?? '-') ?></td>
                                            <td><code><?= e($row['nisn'] ?? '-') ?></code></td>
                                            <td><?= e($row['asal_sekolah'] ?? '-') ?></td>
                                            <td class="text-secondary small"><?= e(mask_phone($row['no_hp'] ?? '')) ?></td>
                                            <td>
                                                <span class="badge rounded-pill <?= $isRpl ? 'text-bg-primary' : 'text-bg-success' ?>">
                                                    <?= e($row['jurusan'] ?? '-') ?>
                                                </span>
                                            </td>
                                            <td class="fw-semibold"><?= e(number_format((float) ($row['nilai_rata_rata'] ?? 0), 2)) ?></td>
                                            <td>
                                                <span class="badge rounded-pill <?= e($rowStatusBadge) ?>">
                                                    <?= e($rowStatus) ?>
                                                </span>
                                            </td>
                                            <td class="small text-secondary"><?= e($row['tanggal_daftar'] ?? '-') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($pagination['total_pages'] > 1): ?>
                            <nav aria-label="Navigasi halaman pendaftar" class="mt-4">
                                <ul class="pagination pagination-sm justify-content-end mb-0">
                                    <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                                        <li class="page-item <?= $p === $pagination['page'] ? 'active' : '' ?>">
                                            <a class="page-link" href="daftar_pendaftar.php?<?= e($filter->toQueryString(['page' => $p])) ?>">
                                                <?= e($p) ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
