<?php

require_once __DIR__ . '/core/bootstrap.php';

use Core\Csrf;

$pageTitle = 'Formulir Pendaftaran PPDB — SMK PGRI 2 Ponorogo';
$activePage = 'daftar';
$extraScripts = ['assets/js/ppdb.js'];

$serverErrors = flash_pull('_errors', []);
$oldInput = flash_pull('_old_input', []);
$csrfToken = Csrf::token();

$val = function ($key) use ($oldInput) {
    return isset($oldInput[$key]) ? $oldInput[$key] : '';
};

require __DIR__ . '/views/partials/head.php';
require __DIR__ . '/views/partials/navbar.php';
?>

<main id="konten-utama" class="flex-grow-1">
    <section class="ox-page-banner" aria-labelledby="judul-formulir">
        <div class="container">
            <nav aria-label="Breadcrumb" class="ox-breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Beranda</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Formulir Pendaftaran</li>
                </ol>
            </nav>
            <h1 id="judul-formulir" class="ox-page-banner__title">Formulir Pendaftaran Peserta Didik Baru</h1>
            <p class="ox-page-banner__sub">
                SMK PGRI 2 Ponorogo.
            </p>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row g-4 align-items-start">
                <!-- Kolom Utama Formulir (col-lg-8) -->
                <div class="col-lg-8">
                    <!-- Alert Validasi Server (PHP) -->
                    <?php if (!empty($serverErrors)): ?>
                        <div class="alert alert-danger rounded-3 border-0 border-start border-4 border-danger shadow-sm mb-4" role="alert" aria-live="assertive">
                            <h2 class="h6 fw-bold mb-2">Pendaftaran Belum Dapat Diproses</h2>
                            <ul class="mb-0 ps-3 small">
                                <?php foreach ($serverErrors as $message): ?>
                                    <li><?= e($message) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- Alert Validasi Klien (JavaScript) -->
                    <div id="alertClient" class="alert alert-danger rounded-3 border-0 border-start border-4 border-danger shadow-sm d-none mb-4" role="alert" aria-live="polite">
                        <h2 class="h6 fw-bold mb-2">Mohon periksa kembali isian formulir Anda:</h2>
                        <ul id="alertClientList" class="mb-0 ps-3 small"></ul>
                    </div>

                    <div class="ox-form-surface">
                        <!-- Progress Bar Pengisian + Indikator Auto-Save Draft -->
                        <div class="ox-progress-wrap mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span id="formProgressText" class="small fw-semibold text-secondary">Progres pengisian: 0/9 kolom valid (0%)</span>
                                <span id="draftStatus" class="small text-muted"></span>
                            </div>
                            <div class="progress ox-progress" role="progressbar" aria-label="Progres pengisian formulir" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                                <div id="formProgressBar" class="progress-bar ox-progress__bar"></div>
                            </div>
                        </div>

                        <form id="formPendaftaran" action="proses_daftar.php" method="POST" data-has-old="<?= !empty($oldInput) ? '1' : '0' ?>" novalidate>
                            <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">

                            <h2 class="ox-form-group-title">1. Identitas Pribadi Calon Siswa</h2>
                            <div class="row g-4 mb-5">
                                <!-- 1. Nama Lengkap -->
                                <div class="col-12 col-md-6">
                                    <label for="nama_lengkap" class="form-label">
                                        Nama Lengkap <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        class="form-control <?= isset($serverErrors['nama_lengkap']) ? 'is-invalid' : '' ?>"
                                        id="nama_lengkap"
                                        name="nama_lengkap"
                                        maxlength="100"
                                        autocomplete="name"
                                        placeholder="Contoh: Budi Santoso"
                                        value="<?= e($val('nama_lengkap')) ?>"
                                        aria-describedby="namaFeedback error_nama_lengkap"
                                        required
                                    >
                                    <div id="error_nama_lengkap" class="invalid-feedback">
                                        <?= e($serverErrors['nama_lengkap'] ?? '') ?>
                                    </div>
                                    <div id="namaFeedback" class="form-text text-muted">
                                        Masukkan nama lengkap sesuai ijazah/akta kelahiran.
                                    </div>
                                </div>

                                <!-- 2. NISN -->
                                <div class="col-12 col-md-6">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label for="nisn" class="form-label mb-0">
                                            NISN (10 Digit) <span class="text-danger">*</span>
                                        </label>
                                        <span id="nisnCounter" class="badge text-bg-secondary ppdb-counter-badge">0/10 digit</span>
                                    </div>
                                    <input
                                        type="text"
                                        class="form-control <?= isset($serverErrors['nisn']) ? 'is-invalid' : '' ?>"
                                        id="nisn"
                                        name="nisn"
                                        maxlength="10"
                                        inputmode="numeric"
                                        placeholder="Contoh: 0081234567"
                                        value="<?= e($val('nisn')) ?>"
                                        aria-describedby="nisnKeyupStatus error_nisn"
                                        required
                                    >
                                    <div id="error_nisn" class="invalid-feedback">
                                        <?= e($serverErrors['nisn'] ?? '') ?>
                                    </div>
                                    <div id="nisnKeyupStatus" class="form-text text-muted">
                                        Wajib tepat 10 digit angka (disimpan sebagai teks).
                                    </div>
                                </div>

                                <!-- 3. Tempat Lahir -->
                                <div class="col-12 col-md-6">
                                    <label for="tempat_lahir" class="form-label">
                                        Tempat Lahir <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        class="form-control <?= isset($serverErrors['tempat_lahir']) ? 'is-invalid' : '' ?>"
                                        id="tempat_lahir"
                                        name="tempat_lahir"
                                        maxlength="50"
                                        placeholder="Contoh: Ponorogo"
                                        value="<?= e($val('tempat_lahir')) ?>"
                                        aria-describedby="error_tempat_lahir"
                                        required
                                    >
                                    <div id="error_tempat_lahir" class="invalid-feedback">
                                        <?= e($serverErrors['tempat_lahir'] ?? '') ?>
                                    </div>
                                </div>

                                <!-- 4. Tanggal Lahir -->
                                <div class="col-12 col-md-6">
                                    <label for="tanggal_lahir" class="form-label">
                                        Tanggal Lahir <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="date"
                                        class="form-control <?= isset($serverErrors['tanggal_lahir']) ? 'is-invalid' : '' ?>"
                                        id="tanggal_lahir"
                                        name="tanggal_lahir"
                                        max="<?= e(date('Y-m-d')) ?>"
                                        value="<?= e($val('tanggal_lahir')) ?>"
                                        aria-describedby="error_tanggal_lahir"
                                        required
                                    >
                                    <div id="error_tanggal_lahir" class="invalid-feedback">
                                        <?= e($serverErrors['tanggal_lahir'] ?? '') ?>
                                    </div>
                                </div>

                                <!-- 5. Jenis Kelamin -->
                                <div class="col-12 col-md-6">
                                    <fieldset class="ppdb-form-card__fieldset">
                                        <legend class="ppdb-form-card__legend">
                                            Jenis Kelamin <span class="text-danger">*</span>
                                        </legend>
                                        <div class="d-flex flex-wrap gap-4 pt-1">
                                            <div class="form-check">
                                                <input
                                                    class="form-check-input <?= isset($serverErrors['jenis_kelamin']) ? 'is-invalid' : '' ?>"
                                                    type="radio"
                                                    name="jenis_kelamin"
                                                    id="jk_laki"
                                                    value="Laki-laki"
                                                    <?= $val('jenis_kelamin') === 'Laki-laki' ? 'checked' : '' ?>
                                                    required
                                                >
                                                <label class="form-check-label" for="jk_laki">Laki-laki</label>
                                            </div>
                                            <div class="form-check">
                                                <input
                                                    class="form-check-input <?= isset($serverErrors['jenis_kelamin']) ? 'is-invalid' : '' ?>"
                                                    type="radio"
                                                    name="jenis_kelamin"
                                                    id="jk_perempuan"
                                                    value="Perempuan"
                                                    <?= $val('jenis_kelamin') === 'Perempuan' ? 'checked' : '' ?>
                                                    required
                                                >
                                                <label class="form-check-label" for="jk_perempuan">Perempuan</label>
                                            </div>
                                        </div>
                                        <div id="errorJenisKelamin" class="text-danger small mt-1 <?= isset($serverErrors['jenis_kelamin']) ? '' : 'd-none' ?>">
                                            <?= e($serverErrors['jenis_kelamin'] ?? '') ?>
                                        </div>
                                    </fieldset>
                                </div>

                                <!-- 6. Alamat Lengkap -->
                                <div class="col-12">
                                    <label for="alamat" class="form-label">
                                        Alamat Lengkap <span class="text-danger">*</span>
                                    </label>
                                    <textarea
                                        class="form-control <?= isset($serverErrors['alamat']) ? 'is-invalid' : '' ?>"
                                        id="alamat"
                                        name="alamat"
                                        rows="3"
                                        autocomplete="street-address"
                                        placeholder="Masukkan alamat lengkap (jalan, RT/RW, desa/kelurahan, kecamatan)"
                                        aria-describedby="error_alamat"
                                        required
                                    ><?= e($val('alamat')) ?></textarea>
                                    <div id="error_alamat" class="invalid-feedback">
                                        <?= e($serverErrors['alamat'] ?? '') ?>
                                    </div>
                                </div>
                            </div>

                            <h2 class="ox-form-group-title">2. Asal Sekolah, Kontak &amp; Pilihan Jurusan</h2>
                            <div class="row g-4">
                                <!-- 7. Asal Sekolah -->
                                <div class="col-12 col-md-6">
                                    <label for="asal_sekolah" class="form-label">
                                        Asal Sekolah <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        class="form-control <?= isset($serverErrors['asal_sekolah']) ? 'is-invalid' : '' ?>"
                                        id="asal_sekolah"
                                        name="asal_sekolah"
                                        maxlength="100"
                                        placeholder="Contoh: SMPN 1 Ponorogo"
                                        value="<?= e($val('asal_sekolah')) ?>"
                                        aria-describedby="error_asal_sekolah"
                                        required
                                    >
                                    <div id="error_asal_sekolah" class="invalid-feedback">
                                        <?= e($serverErrors['asal_sekolah'] ?? '') ?>
                                    </div>
                                </div>

                                <!-- 8. Nomor HP -->
                                <div class="col-12 col-md-6">
                                    <label for="no_hp" class="form-label">
                                        Nomor HP <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="tel"
                                        class="form-control <?= isset($serverErrors['no_hp']) ? 'is-invalid' : '' ?>"
                                        id="no_hp"
                                        name="no_hp"
                                        maxlength="15"
                                        inputmode="tel"
                                        autocomplete="tel"
                                        placeholder="Contoh: 081234567890"
                                        value="<?= e($val('no_hp')) ?>"
                                        aria-describedby="noHpKeyupStatus error_no_hp"
                                        required
                                    >
                                    <div id="error_no_hp" class="invalid-feedback">
                                        <?= e($serverErrors['no_hp'] ?? '') ?>
                                    </div>
                                    <div id="noHpKeyupStatus" class="form-text text-muted">
                                        Contoh: 081234567890 (10–15 digit angka).
                                    </div>
                                </div>

                                <!-- 9. Pilihan Jurusan -->
                                <div class="col-12 col-md-6">
                                    <label for="jurusan" class="form-label">
                                        Pilihan Jurusan <span class="text-danger">*</span>
                                    </label>
                                    <select
                                        class="form-select <?= isset($serverErrors['jurusan']) ? 'is-invalid' : '' ?>"
                                        id="jurusan"
                                        name="jurusan"
                                        aria-describedby="error_jurusan"
                                        required
                                    >
                                        <option value="">-- Pilih Jurusan --</option>
                                        <option value="RPL" <?= $val('jurusan') === 'RPL' ? 'selected' : '' ?>>RPL (Rekayasa Perangkat Lunak — Min. Nilai 75)</option>
                                        <option value="TKJ" <?= $val('jurusan') === 'TKJ' ? 'selected' : '' ?>>TKJ (Teknik Komputer dan Jaringan — Min. Nilai 70)</option>
                                    </select>
                                    <div id="error_jurusan" class="invalid-feedback">
                                        <?= e($serverErrors['jurusan'] ?? '') ?>
                                    </div>
                                </div>

                                <!-- 10. Nilai Rata-Rata Rapor (Kualifikasi Seleksi) -->
                                <div class="col-12 col-md-6">
                                    <label for="nilai_rata_rata" class="form-label">
                                        Nilai Rata-Rata Rapor (0–100) <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        inputmode="decimal"
                                        class="form-control <?= isset($serverErrors['nilai_rata_rata']) ? 'is-invalid' : '' ?>"
                                        id="nilai_rata_rata"
                                        name="nilai_rata_rata"
                                        placeholder="Contoh: 84.50"
                                        value="<?= e($val('nilai_rata_rata')) ?>"
                                        aria-describedby="nilaiFeedback error_nilai_rata_rata"
                                        required
                                    >
                                    <div id="error_nilai_rata_rata" class="invalid-feedback">
                                        <?= e($serverErrors['nilai_rata_rata'] ?? '') ?>
                                    </div>
                                    <div id="nilaiFeedback" class="form-text text-muted">
                                        Ambang kualifikasi: RPL minimal 75.00, TKJ minimal 70.00.
                                    </div>
                                </div>

                                <!-- Info Jurusan Dinamis (Event onchange) -->
                                <div class="col-12">
                                    <div id="infoJurusan" class="ppdb-jurusan-preview d-none" aria-live="polite">
                                        <p id="infoJurusanTitle" class="ppdb-serif fw-bold mb-1"></p>
                                        <p id="infoJurusanDesc" class="mb-0 small"></p>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-3">
                                <div class="d-flex gap-2">
                                    <a href="index.php" class="ox-btn ox-btn--outline-navy py-2 px-3">Kembali</a>
                                    <button type="reset" id="btnReset" class="btn btn-link text-secondary text-decoration-none px-3 small fw-semibold">Reset</button>
                                </div>
                                <button type="button" id="btnKonfirmasi" class="ox-btn ox-btn--navy">
                                    Konfirmasi &amp; Daftar &rarr;
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Sidebar Panduan Pengisian Sticky (col-lg-4) -->
                <div class="col-lg-4">
                    <aside class="ox-guide-panel ox-guide-panel--sticky" aria-label="Panduan pengisian formulir">
                        <h2 class="ox-guide-panel__title">Panduan Pengisian</h2>
                        <ul class="ox-guide-panel__list">
                            <li><strong>Kualifikasi Minimal:</strong> Nilai rata-rata rapor <strong>&ge; 75.00</strong> untuk RPL dan <strong>&ge; 70.00</strong> untuk TKJ, usia maksimal <strong>21 tahun</strong>.</li>
                            <li>Pastikan <strong>NISN terdiri dari tepat 10 digit angka</strong> dan belum pernah didaftarkan sebelumnya.</li>
                            <li>Nomor HP hanya boleh berisi karakter angka (opsional diawali <code>+</code>), panjang 10–15 digit.</li>
                            <li>Setelah klik <strong>Konfirmasi &amp; Daftar</strong>, periksa kembali ringkasan data pada jendela konfirmasi sebelum dikirim ke server.</li>
                        </ul>
                    </aside>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Bootstrap Modal Konfirmasi Pendaftaran -->
<div class="modal fade ox-modal" id="modalKonfirmasi" tabindex="-1" aria-labelledby="modalKonfirmasiLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow">
            <div class="modal-header ox-modal__header">
                <h2 class="modal-title fs-5 ppdb-serif" id="modalKonfirmasiLabel">Konfirmasi Data Pendaftaran</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup dialog konfirmasi"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-secondary small mb-3">
                    Pastikan seluruh data berikut telah benar sebelum dikirim dan disimpan ke database PPDB SMK PGRI 2 Ponorogo:
                </p>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle mb-0 ppdb-summary-table">
                        <tbody>
                            <tr>
                                <th scope="row">Nama Lengkap</th>
                                <td id="confirm_nama_lengkap"></td>
                            </tr>
                            <tr>
                                <th scope="row">NISN</th>
                                <td id="confirm_nisn"></td>
                            </tr>
                            <tr>
                                <th scope="row">Tempat, Tanggal Lahir</th>
                                <td id="confirm_ttl"></td>
                            </tr>
                            <tr>
                                <th scope="row">Jenis Kelamin</th>
                                <td id="confirm_jenis_kelamin"></td>
                            </tr>
                            <tr>
                                <th scope="row">Alamat</th>
                                <td id="confirm_alamat"></td>
                            </tr>
                            <tr>
                                <th scope="row">Asal Sekolah</th>
                                <td id="confirm_asal_sekolah"></td>
                            </tr>
                            <tr>
                                <th scope="row">Nomor HP</th>
                                <td id="confirm_no_hp"></td>
                            </tr>
                            <tr>
                                <th scope="row">Pilihan Jurusan</th>
                                <td id="confirm_jurusan" class="fw-semibold"></td>
                            </tr>
                            <tr>
                                <th scope="row">Nilai Rata-Rata Rapor</th>
                                <td id="confirm_nilai_rata_rata" class="fw-semibold"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" id="btnPerbaiki" class="ox-btn ox-btn--outline-navy py-2 px-3">Perbaiki Data</button>
                <button type="button" id="btnKirimFinal" class="ox-btn ox-btn--navy py-2 px-4">
                    Setuju &amp; Kirim Pendaftaran &rarr;
                </button>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
