<?php
$extraScripts = $extraScripts ?? [];
?>
<footer class="ox-footer mt-auto pt-5 pb-4">
    <div class="container">
        <div class="row g-4 pb-4">
            <div class="col-lg-5">
                <h2 class="ox-footer__heading">SMK PGRI 2 Ponorogo</h2>
                <p class="small mb-0 opacity-75">
                    Layanan resmi Penerimaan Peserta Didik Baru (PPDB) berbasis web.
                    Menyelenggarakan pendidikan vokasi unggulan pada kompetensi keahlian
                    Rekayasa Perangkat Lunak (RPL) dan Teknik Komputer dan Jaringan (TKJ).
                </p>
            </div>
            <div class="col-6 col-lg-3">
                <h2 class="ox-footer__heading">Navigasi PPDB</h2>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a class="ox-footer__link" href="index.php">Beranda Sekolah</a></li>
                    <li><a class="ox-footer__link" href="index.php#pilihan-jurusan">Pilihan Jurusan</a></li>
                    <li><a class="ox-footer__link" href="daftar.php">Formulir Pendaftaran</a></li>
                    <li><a class="ox-footer__link" href="daftar_pendaftar.php">Data Pendaftar</a></li>
                    <li><a class="ox-footer__link" href="cek_status.php">Cek Status Pendaftaran</a></li>
                    <li><a class="ox-footer__link" href="admin_login.php">Login Panitia PPDB</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-4">
                <h2 class="ox-footer__heading">Informasi Layanan</h2>
                <ul class="list-unstyled d-grid gap-2 mb-0 small opacity-75">
                    <li>Ponorogo, Jawa Timur</li>
                    <li>Tahun Ajaran 2026/2027</li>
                    <li>Sistem Penyimpanan Terverifikasi MySQL</li>
                </ul>
            </div>
        </div>

        <div class="ox-footer__bottom pt-3 d-flex flex-column flex-sm-row justify-content-between gap-2">
            <span>&copy; <?= date('Y') ?> SMK PGRI 2 Ponorogo. Seluruh hak cipta dilindungi.</span>
            <span>Portal PPDB Online</span>
        </div>
    </div>
</footer>

<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<?php foreach ($extraScripts as $scriptPath): ?>
<script src="<?= e($scriptPath) ?>"></script>
<?php endforeach; ?>
</body>
</html>
