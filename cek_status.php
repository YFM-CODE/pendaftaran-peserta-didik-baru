<?php

require_once __DIR__ . '/core/bootstrap.php';

use App\Models\Pendaftaran;
use App\Repositories\PendaftaranRepository;
use Core\Database;

$pageTitle = 'Cek Status Pendaftaran — SMK PGRI 2 Ponorogo';
$activePage = 'cek_status';
$extraScripts = ['assets/js/hasil.js'];

$queryNisn = isset($_GET['nisn']) && !is_array($_GET['nisn'])
    ? trim(str_replace("\0", '', (string) $_GET['nisn']))
    : '';

$searchPerformed = isset($_GET['nisn']);
$errorMsg = '';
$record = null;

if ($searchPerformed) {
    if ($queryNisn === '') {
        $errorMsg = 'Silakan masukkan NISN 10 digit untuk memeriksa status pendaftaran.';
    } elseif (!preg_match('/^\d{10}$/', $queryNisn)) {
        $errorMsg = 'Format NISN tidak valid. NISN harus terdiri dari tepat 10 digit angka.';
    } else {
        try {
            $dbConfig = require BASE_PATH . '/config/database.php';
            $database = new Database($dbConfig);
            $pendaftaranInterface = new PendaftaranRepository($database);
            $record = $pendaftaranInterface->findByNisn($queryNisn);

            if ($record === null) {
                $errorMsg = 'Data pendaftaran dengan NISN ' . $queryNisn . ' tidak ditemukan di database.';
            }
        } catch (Throwable $e) {
            $errorMsg = 'Gagal menghubungkan ke database. Pastikan layanan MySQL XAMPP aktif.';
        }
    }
}

$jurusanLabel = '';
$regNumber = '';
$statusSeleksi = 'Menunggu Verifikasi';
$statusBadge = 'text-bg-warning';
if ($record !== null) {
    $jurusanLabel = ($record['jurusan'] ?? '') === 'RPL'
        ? 'RPL (Rekayasa Perangkat Lunak)'
        : (($record['jurusan'] ?? '') === 'TKJ' ? 'TKJ (Teknik Komputer dan Jaringan)' : ($record['jurusan'] ?? '-'));
    $regNumber = Pendaftaran::formatRegistrationNumber($record['id'] ?? 0, $record['tanggal_daftar'] ?? null);
    $statusSeleksi = $record['status'] ?? 'Menunggu Verifikasi';
    $statusBadge = Pendaftaran::statusBadgeClass($statusSeleksi);
}

require __DIR__ . '/views/partials/head.php';
require __DIR__ . '/views/partials/navbar.php';
?>

<main id="konten-utama" class="flex-grow-1">
    <section class="ox-page-banner" aria-labelledby="judul-cek-status">
        <div class="container">
            <nav aria-label="Breadcrumb" class="ox-breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Beranda</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Cek Status Pendaftaran</li>
                </ol>
            </nav>
            <h1 id="judul-cek-status" class="ox-page-banner__title">Cek Status Pendaftaran</h1>
            <p class="ox-page-banner__sub">
                Masukkan NISN 10 digit untuk memeriksa data pendaftaran dan mencetak ulang bukti registrasi.
            </p>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <!-- Form Pencarian NISN (HTTP GET Idempotent) -->
                    <div class="ox-form-surface mb-4 ppdb-no-print">
                        <form action="cek_status.php" method="GET" novalidate>
                            <label for="nisn_cari" class="form-label">Nomor Induk Siswa Nasional (NISN — 10 Digit)</label>
                            <div class="row g-2 align-items-stretch">
                                <div class="col-sm-8">
                                    <input
                                        type="text"
                                        id="nisn_cari"
                                        name="nisn"
                                        maxlength="10"
                                        inputmode="numeric"
                                        class="form-control h-100"
                                        placeholder="Contoh: 0081234567"
                                        value="<?= e($queryNisn) ?>"
                                        required
                                    >
                                </div>
                                <div class="col-sm-4 d-grid">
                                    <button type="submit" class="ox-btn ox-btn--navy">
                                        Periksa Status &rarr;
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <?php if ($errorMsg !== ''): ?>
                        <div class="alert alert-warning rounded-3 border-0 border-start border-4 border-warning shadow-sm" role="alert">
                            <p class="mb-2 fw-semibold"><?= e($errorMsg) ?></p>
                            <a href="daftar.php" class="small fw-semibold text-decoration-none">Belum mendaftar? Isi Formulir PPDB &rarr;</a>
                        </div>
                    <?php endif; ?>

                    <?php if ($record !== null): ?>
                        <article class="ox-receipt">
                            <div class="ox-receipt__banner">
                                <p class="text-uppercase small fw-bold mb-1 ox-receipt__kicker">
                                    Bukti Registrasi Terverifikasi &bull; <?= e($regNumber) ?>
                                </p>
                                <h2 class="ppdb-serif h3 mb-1"><?= e($record['nama_lengkap'] ?? '-') ?></h2>
                                <p class="mb-0 small opacity-75">
                                    Terdaftar secara resmi pada database PPDB SMK PGRI 2 Ponorogo.
                                </p>
                            </div>

                            <div class="ox-receipt__body">
                                <?php if ($statusSeleksi === 'Diterima'): ?>
                                    <div class="alert alert-success rounded-3 border-0 border-start border-4 border-success mb-4" role="alert">
                                        <strong>Selamat! Anda Dinyatakan DITERIMA</strong> di SMK PGRI 2 Ponorogo. Silakan cetak bukti ini untuk keperluan daftar ulang.
                                    </div>
                                <?php elseif ($statusSeleksi === 'Ditolak'): ?>
                                    <div class="alert alert-danger rounded-3 border-0 border-start border-4 border-danger mb-4" role="alert">
                                        <strong>Status Seleksi: BELUM DITERIMA.</strong> Terima kasih telah mendaftar di SMK PGRI 2 Ponorogo. Silakan hubungi panitia untuk informasi lebih lanjut.
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning rounded-3 border-0 border-start border-4 border-warning mb-4" role="alert">
                                        <strong>Status Seleksi: MENUNGGU VERIFIKASI.</strong> Data Anda telah tersimpan dan sedang dalam proses verifikasi oleh Panitia PPDB.
                                    </div>
                                <?php endif; ?>

                                <div class="table-responsive mb-4">
                                    <table class="table table-bordered align-middle mb-0 ppdb-summary-table">
                                        <tbody>
                                            <tr>
                                                <th scope="row">Nomor Registrasi</th>
                                                <td class="fw-bold"><code><?= e($regNumber) ?></code></td>
                                            </tr>
                                            <tr>
                                                <th scope="row">Status Seleksi</th>
                                                <td><span class="badge rounded-pill <?= e($statusBadge) ?>"><?= e($statusSeleksi) ?></span></td>
                                            </tr>
                                            <tr>
                                                <th scope="row">Nama Lengkap</th>
                                                <td class="fw-semibold"><?= e($record['nama_lengkap'] ?? '-') ?></td>
                                            </tr>
                                            <tr>
                                                <th scope="row">NISN</th>
                                                <td><code><?= e($record['nisn'] ?? '-') ?></code></td>
                                            </tr>
                                            <tr>
                                                <th scope="row">Tempat, Tanggal Lahir</th>
                                                <td><?= e(($record['tempat_lahir'] ?? '-') . ', ' . ($record['tanggal_lahir'] ?? '-')) ?></td>
                                            </tr>
                                            <tr>
                                                <th scope="row">Jenis Kelamin</th>
                                                <td><?= e($record['jenis_kelamin'] ?? '-') ?></td>
                                            </tr>
                                            <tr>
                                                <th scope="row">Asal Sekolah</th>
                                                <td><?= e($record['asal_sekolah'] ?? '-') ?></td>
                                            </tr>
                                            <tr>
                                                <th scope="row">Pilihan Jurusan</th>
                                                <td class="fw-semibold"><?= e($jurusanLabel) ?></td>
                                            </tr>
                                            <tr>
                                                <th scope="row">Nilai Rata-Rata Rapor</th>
                                                <td class="fw-semibold"><?= e(number_format((float) ($record['nilai_rata_rata'] ?? 0), 2)) ?></td>
                                            </tr>
                                            <tr>
                                                <th scope="row">Waktu Pendaftaran</th>
                                                <td><?= e($record['tanggal_daftar'] ?? '-') ?></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Blok Tanda Tangan Resmi (Hanya Tampil Saat Dicetak / @media print) -->
                                <div class="ox-print-only mt-4 pt-3 border-top">
                                    <p class="small mb-4">
                                        <strong>Catatan Daftar Ulang:</strong> Harap membawa bukti pendaftaran cetak ini beserta fotokopi ijazah/SKL dan Kartu Keluarga saat verifikasi berkas di SMK PGRI 2 Ponorogo.
                                    </p>
                                    <div class="row text-center small mt-4">
                                        <div class="col-6">
                                            <p class="mb-5">Calon Peserta Didik,</p>
                                            <p class="fw-semibold mb-0"><u><?= e($record['nama_lengkap'] ?? '____________________') ?></u></p>
                                        </div>
                                        <div class="col-6">
                                            <p class="mb-5">Ponorogo, <?= e(date('d-m-Y')) ?><br>Panitia PPDB SMK PGRI 2 Ponorogo,</p>
                                            <p class="fw-semibold mb-0"><u>( ______________________ )</u></p>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap justify-content-between gap-2 ppdb-no-print">
                                    <a href="index.php" class="ox-btn ox-btn--outline-navy py-2 px-3">Kembali ke Beranda</a>
                                    <button type="button" id="btnCetakBukti" class="ox-btn ox-btn--navy py-2 px-4">
                                        Cetak Bukti Pendaftaran
                                    </button>
                                </div>
                            </div>
                        </article>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
