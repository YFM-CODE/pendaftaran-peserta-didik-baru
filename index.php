<?php

require_once __DIR__ . '/core/bootstrap.php';

use App\Repositories\PendaftaranRepository;
use App\Services\KualifikasiEvaluator;
use Core\Database;

$pageTitle = 'SMK PGRI 2 Ponorogo — Penerimaan Peserta Didik Baru (PPDB)';
$activePage = 'home';

$kualifikasiConfig = require BASE_PATH . '/config/kualifikasi.php';
$evaluator = new KualifikasiEvaluator($kualifikasiConfig);

$stats = [
    'total'        => 0,
    'RPL'          => 0,
    'TKJ'          => 0,
    'diterima_RPL' => 0,
    'diterima_TKJ' => 0,
];

try {
    $dbConfig = require BASE_PATH . '/config/database.php';
    $database = new Database($dbConfig);
    $pendaftaranInterface = new PendaftaranRepository($database);
    $stats = $pendaftaranInterface->countStats();
} catch (Throwable $e) {
    // Tetap tampilkan beranda secara normal meskipun MySQL belum dinyalakan
}

$sisaKuotaRpl = max(0, $evaluator->getKuota('RPL') - (int) ($stats['diterima_RPL'] ?? 0));
$sisaKuotaTkj = max(0, $evaluator->getKuota('TKJ') - (int) ($stats['diterima_TKJ'] ?? 0));

require __DIR__ . '/views/partials/head.php';
require __DIR__ . '/views/partials/navbar.php';
?>

<main id="konten-utama" class="flex-grow-1">
    <!-- 1. Hero: Oxford Blue + Logo Transparan di Latar Belakang -->
    <section class="ox-hero" aria-labelledby="judul-hero">
        <div class="ox-hero__watermark" aria-hidden="true">
            <svg viewBox="0 0 240 260" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M120 14L24 52v72c0 60 41 112 96 126 55-14 96-66 96-126V52L120 14z"></path>
                <path d="M120 34L42 64v58c0 48 33 91 78 103 45-12 78-55 78-103V64L120 34z"></path>
                <path d="M78 102h84M120 66v106"></path>
                <path d="M84 146c12 10 24 15 36 15s24-5 36-15"></path>
                <circle cx="120" cy="102" r="14"></circle>
            </svg>
        </div>

        <div class="container ox-hero__content">
            <div class="row">
                <div class="col-lg-8">
                    <h1 id="judul-hero" class="ox-hero__title">
                        Mulai Langkah Vokasi Bersama SMK PGRI 2 Ponorogo
                    </h1>
                    <p class="ox-hero__lead">
                        Portal resmi pendaftaran peserta didik baru berbasis web. Isi formulir secara digital,
                        tinjau ringkasan data sebelum dikirim, dan dapatkan bukti pendaftaran resmi yang tersimpan
                        langsung di sistem database sekolah.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a id="btnDaftarSekarang" href="daftar.php" class="ox-btn ox-btn--white">
                            DAFTAR SEKARANG &rarr;
                        </a>
                        <a href="#pilihan-jurusan" class="ox-btn ox-btn--ghost-light">
                            Lihat Jurusan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 1B. Live Registration Statistics Strip (Data Real-Time dari MySQL) -->
    <section class="ox-stats-bar" aria-label="Statistik pendaftar PPDB saat ini">
        <div class="container">
            <div class="row g-3 align-items-center">
                <div class="col-6 col-md-3 ox-stats-bar__item">
                    <span class="ox-stats-bar__value"><?= e($stats['total']) ?></span>
                    <span class="ox-stats-bar__label">Total Pendaftar</span>
                </div>
                <div class="col-6 col-md-3 ox-stats-bar__item">
                    <span class="ox-stats-bar__value"><?= e($stats['RPL']) ?></span>
                    <span class="ox-stats-bar__label">Peminat RPL</span>
                </div>
                <div class="col-6 col-md-3 ox-stats-bar__item">
                    <span class="ox-stats-bar__value"><?= e($stats['TKJ']) ?></span>
                    <span class="ox-stats-bar__label">Peminat TKJ</span>
                </div>
                <div class="col-6 col-md-3 text-md-end">
                    <a href="cek_status.php" class="ox-stats-bar__link">Cek Status via NISN &rarr;</a>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Pilihan Jurusan: 2 Kartu Besar Melengkung dengan Kontras Gelap vs Terang -->
    <section id="pilihan-jurusan" class="ox-section" aria-labelledby="judul-jurusan">
        <div class="container">
            <div class="row align-items-end mb-4 gy-2">
                <div class="col-lg-8">
                    <span class="ox-section__eyebrow">Kompetensi Keahlian</span>
                    <h2 id="judul-jurusan" class="ox-section__title">Pilihan Jurusan RPL &amp; TKJ</h2>
                    <p class="text-secondary mb-0">Dua program keahlian teknologi informasi yang dirancang selaras dengan kebutuhan industri.</p>
                </div>
            </div>

            <div class="row g-4">
                <!-- Blok Besar Gelap (RPL) -->
                <div class="col-lg-7">
                    <article class="ox-program-card ox-program-card--dark">
                        <span class="ox-program-card__tag">RPL &bull; Rekayasa Perangkat Lunak</span>
                        <h3 class="ox-program-card__title">Membangun Aplikasi Web, Mobile &amp; Basis Data</h3>
                        <p class="ox-program-card__desc">
                            Mempelajari seluruh siklus pengembangan perangkat lunak dari perancangan sistem (UML &amp; Flowchart),
                            desain antarmuka responsif, hingga pemrograman backend yang aman dan terstruktur.
                        </p>
                        <ul class="ox-program-card__list">
                            <li>Kualifikasi: Nilai rata-rata <strong>&ge; <?= e(number_format($evaluator->getMinNilai('RPL'), 0)) ?></strong> &bull; Usia &le; <?= e($evaluator->getMaxUsia()) ?> tahun</li>
                            <li>Sisa Kuota Tersedia: <strong><?= e($sisaKuotaRpl) ?> / <?= e($evaluator->getKuota('RPL')) ?> kursi</strong></li>
                            <li>Pemrograman Web, Basis Data MySQL, OOP &amp; UI/UX</li>
                        </ul>
                        <a class="ox-program-card__cta" href="daftar.php">
                            Pilih jurusan RPL di formulir &rarr;
                        </a>
                    </article>
                </div>

                <!-- Blok Terang Melengkung (TKJ) -->
                <div class="col-lg-5">
                    <article class="ox-program-card ox-program-card--light">
                        <span class="ox-program-card__tag">TKJ &bull; Teknik Komputer &amp; Jaringan</span>
                        <h3 class="ox-program-card__title">Infrastruktur Jaringan, Server &amp; Keamanan</h3>
                        <p class="ox-program-card__desc">
                            Mempelajari instalasi jaringan komputer, administrasi server, routing skala perusahaan,
                            serta pemeliharaan perangkat keras dan keamanan siber.
                        </p>
                        <ul class="ox-program-card__list">
                            <li>Kualifikasi: Nilai rata-rata <strong>&ge; <?= e(number_format($evaluator->getMinNilai('TKJ'), 0)) ?></strong> &bull; Usia &le; <?= e($evaluator->getMaxUsia()) ?> tahun</li>
                            <li>Sisa Kuota Tersedia: <strong><?= e($sisaKuotaTkj) ?> / <?= e($evaluator->getKuota('TKJ')) ?> kursi</strong></li>
                            <li>Jaringan LAN/WAN, Server Linux/Windows &amp; Keamanan Siber</li>
                        </ul>
                        <a class="ox-program-card__cta" href="daftar.php">
                            Pilih jurusan TKJ di formulir &rarr;
                        </a>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Alur PPDB: Area Terbuka (Tanpa Kotak Berulang -> Jeda Visual Alami) -->
    <section id="alur-ppdb" class="ox-section ox-section--white border-top" aria-labelledby="judul-alur">
        <div class="container">
            <div class="mb-5">
                <span class="ox-section__eyebrow">Panduan Pendaftaran</span>
                <h2 id="judul-alur" class="ox-section__title">Tiga Tahap Mudah Mendaftar</h2>
            </div>

            <div class="row g-5 mb-5">
                <div class="col-md-4">
                    <article class="ox-flow-step">
                        <span class="ox-flow-step__label">Tahap 1</span>
                        <h3 class="ox-flow-step__title">Isi Formulir Pendaftaran</h3>
                        <p class="ox-flow-step__desc">
                            Lengkapi 9 data identitas calon siswa termasuk NISN tepat 10 digit, asal sekolah, nomor HP aktif, dan pilihan jurusan.
                        </p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="ox-flow-step">
                        <span class="ox-flow-step__label">Tahap 2</span>
                        <h3 class="ox-flow-step__title">Tinjau &amp; Konfirmasi Data</h3>
                        <p class="ox-flow-step__desc">
                            Sistem memvalidasi isian secara langsung lalu menampilkan dialog konfirmasi agar Anda dapat memeriksa ulang sebelum mengirim.
                        </p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="ox-flow-step">
                        <span class="ox-flow-step__label">Tahap 3</span>
                        <h3 class="ox-flow-step__title">Terima Bukti Pendaftaran</h3>
                        <p class="ox-flow-step__desc">
                            Data diverifikasi ulang di server, disimpan ke database MySQL sekolah, dan bukti pendaftaran langsung tampil siap cetak.
                        </p>
                    </article>
                </div>
            </div>

            <!-- 1 Rounded Callout Banner di Bawah -->
            <div class="ox-cta-banner d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">
                <div>
                    <h3 class="ppdb-serif h4 text-dark mb-1">Siap mendaftar di SMK PGRI 2 Ponorogo?</h3>
                    <p class="text-secondary small mb-0">
                        Siapkan NISN 10 digit dan data asal sekolah Anda sebelum mengisi formulir pendaftaran.
                    </p>
                </div>
                <a href="daftar.php" class="ox-btn ox-btn--navy flex-shrink-0">
                    DAFTAR SEKARANG &rarr;
                </a>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
