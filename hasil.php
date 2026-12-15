<?php

require_once __DIR__ . '/core/bootstrap.php';

use App\Models\Pendaftaran;

$hasil = $_SESSION['_hasil_pendaftaran'] ?? null;
if (empty($hasil) || !is_array($hasil)) {
    redirect('daftar.php');
}

$pageTitle = 'Hasil Pendaftaran PPDB — SMK PGRI 2 Ponorogo';
$activePage = 'hasil';
$extraScripts = ['assets/js/hasil.js'];

$jurusanLabel = ($hasil['jurusan'] ?? '') === 'RPL'
    ? 'RPL (Rekayasa Perangkat Lunak)'
    : (($hasil['jurusan'] ?? '') === 'TKJ' ? 'TKJ (Teknik Komputer dan Jaringan)' : ($hasil['jurusan'] ?? '-'));
$regNumber = Pendaftaran::formatRegistrationNumber($hasil['id'] ?? 0, $hasil['tanggal_daftar'] ?? null);
$statusSeleksi = $hasil['status'] ?? 'Menunggu Verifikasi';
$statusBadge = Pendaftaran::statusBadgeClass($statusSeleksi);

require __DIR__ . '/views/partials/head.php';
require __DIR__ . '/views/partials/navbar.php';
?>

<main id="konten-utama" class="flex-grow-1 py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <article class="ox-receipt">
                    <div class="ox-receipt__banner">
                        <p class="text-uppercase small fw-bold mb-1 ox-receipt__kicker">
                            Bukti Registrasi Resmi &bull; <?= e($regNumber) ?>
                        </p>
                        <h1 class="ppdb-serif h2 mb-2">Pendaftaran Berhasil Disimpan</h1>
                        <p class="mb-0 small opacity-75">
                            Data pendaftaran calon siswa telah diverifikasi dan tersimpan secara resmi pada database <code>db_ppdb</code>.
                        </p>
                    </div>

                    <div class="ox-receipt__body">
                        <div class="alert alert-success rounded-3 border-0 border-start border-4 border-success mb-4" role="alert">
                            <strong>Status Penyimpanan:</strong> Data pendaftaran telah tersimpan di database MySQL.
                        </div>

                        <div class="table-responsive mb-4">
                            <table class="table table-bordered align-middle mb-0 ppdb-summary-table">
                                <tbody>
                                    <tr>
                                        <th scope="row">Nomor Registrasi</th>
                                        <td class="fw-bold"><code><?= e($regNumber) ?></code></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Status Seleksi</th>
                                        <td>
                                            <span class="badge rounded-pill <?= e($statusBadge) ?>"><?= e($statusSeleksi) ?></span>
                                            <span class="small text-secondary ms-1">(cek berkala di menu <a href="cek_status.php?nisn=<?= e($hasil['nisn'] ?? '') ?>">Cek Status</a>)</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Nama Lengkap</th>
                                        <td class="fw-semibold"><?= e($hasil['nama_lengkap'] ?? '-') ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">NISN</th>
                                        <td><code><?= e($hasil['nisn'] ?? '-') ?></code></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Pilihan Jurusan</th>
                                        <td class="fw-semibold"><?= e($jurusanLabel) ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Nilai Rata-Rata Rapor</th>
                                        <td class="fw-semibold"><?= e(number_format((float) ($hasil['nilai_rata_rata'] ?? 0), 2)) ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Asal Sekolah</th>
                                        <td><?= e($hasil['asal_sekolah'] ?? '-') ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Waktu Pendaftaran</th>
                                        <td><?= e($hasil['tanggal_daftar'] ?? '-') ?></td>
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
                                    <p class="fw-semibold mb-0"><u><?= e($hasil['nama_lengkap'] ?? '____________________') ?></u></p>
                                </div>
                                <div class="col-6">
                                    <p class="mb-5">Ponorogo, <?= e(date('d-m-Y')) ?><br>Panitia PPDB SMK PGRI 2 Ponorogo,</p>
                                    <p class="fw-semibold mb-0"><u>( ______________________ )</u></p>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between gap-2 ppdb-no-print">
                            <a href="index.php" class="ox-btn ox-btn--outline-navy py-2 px-3">Kembali ke Beranda</a>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" id="btnCetakBukti" class="ox-btn ox-btn--outline-navy py-2 px-3">
                                    Cetak Bukti
                                </button>
                                <a href="daftar.php" class="ox-btn ox-btn--navy py-2 px-4">
                                    Daftar Siswa Lainnya &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </div>
</main>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
