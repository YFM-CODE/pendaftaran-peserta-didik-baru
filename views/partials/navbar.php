<?php
$activePage = $activePage ?? 'home';
?>
<header class="ox-header sticky-top">
    <div class="container">
        <div class="ox-header__shell">
            <!-- Signature Oxford Tall Square Crest -->
            <a class="ox-header__crest" href="index.php" aria-label="Beranda SMK PGRI 2 Ponorogo">
                <span class="ox-header__crest-top">SMK PGRI 2</span>
                <svg class="my-1" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 2L4 5.5v6.2c0 4.9 3.4 9.3 8 10.3 4.6-1 8-5.4 8-10.3V5.5L12 2z"></path>
                    <path d="M8 9.5h8M12 6.5v9"></path>
                </svg>
                <span class="ox-header__crest-bottom">PONOROGO</span>
            </a>

            <!-- Right Two-Tier Oxford Navigation -->
            <div class="ox-header__right">
                <!-- Row 1: Utility Links (seperti Staff / Students / Alumni di ox.ac.uk) -->
                <div class="ox-header__utility d-none d-lg-flex justify-content-end align-items-center gap-3">
                    <a class="ox-header__utility-link" href="index.php#pilihan-jurusan">Calon Siswa</a>
                    <span class="ox-header__utility-sep" aria-hidden="true">|</span>
                    <a class="ox-header__utility-link" href="cek_status.php">Cek Status NISN</a>
                    <span class="ox-header__utility-sep" aria-hidden="true">|</span>
                    <a class="ox-header__utility-link" href="admin_login.php">Panel Panitia</a>
                    <span class="ox-header__utility-sep" aria-hidden="true">|</span>
                    <span class="ox-header__utility-meta">Tahun Ajaran 2026/2027</span>
                </div>

                <!-- Row 2: Main Navigation Bar -->
                <nav class="navbar navbar-expand-lg navbar-dark ox-header__main p-0" aria-label="Navigasi utama PPDB">
                    <a class="ox-header__mobile-title d-lg-none" href="index.php">SMK PGRI 2 Ponorogo</a>

                    <button class="navbar-toggler border-0 ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#ppdbNavbarMenu" aria-controls="ppdbNavbarMenu" aria-expanded="false" aria-label="Buka menu navigasi">
                        <span class="navbar-toggler-icon"></span>
                    </button>

                    <div class="collapse navbar-collapse" id="ppdbNavbarMenu">
                        <ul class="navbar-nav align-items-lg-center gap-lg-4 mt-3 mt-lg-0">
                            <li class="nav-item">
                                <a class="ox-header__menu-link d-inline-block <?= $activePage === 'home' ? 'ox-header__menu-link--active' : '' ?>" href="index.php" <?= $activePage === 'home' ? 'aria-current="page"' : '' ?>>Beranda</a>
                            </li>
                            <li class="nav-item">
                                <a class="ox-header__menu-link d-inline-block" href="index.php#pilihan-jurusan">Jurusan RPL &amp; TKJ</a>
                            </li>
                            <li class="nav-item">
                                <a class="ox-header__menu-link d-inline-block" href="index.php#alur-ppdb">Alur Pendaftaran</a>
                            </li>
                            <li class="nav-item">
                                <a class="ox-header__menu-link d-inline-block <?= $activePage === 'daftar' ? 'ox-header__menu-link--active' : '' ?>" href="daftar.php" <?= $activePage === 'daftar' ? 'aria-current="page"' : '' ?>>Formulir PPDB</a>
                            </li>
                            <li class="nav-item">
                                <a class="ox-header__menu-link d-inline-block <?= $activePage === 'pendaftar' ? 'ox-header__menu-link--active' : '' ?>" href="daftar_pendaftar.php" <?= $activePage === 'pendaftar' ? 'aria-current="page"' : '' ?>>Data Pendaftar</a>
                            </li>
                            <li class="nav-item">
                                <a class="ox-header__menu-link d-inline-block <?= $activePage === 'cek_status' ? 'ox-header__menu-link--active' : '' ?>" href="cek_status.php" <?= $activePage === 'cek_status' ? 'aria-current="page"' : '' ?>>Cek Status</a>
                            </li>
                        </ul>

                        <div class="ms-lg-auto mt-3 mt-lg-0">
                            <a class="ox-header__cta d-inline-block" href="daftar.php">Daftar Sekarang &rsaquo;</a>
                        </div>
                    </div>
                </nav>
            </div>
        </div>
    </div>
</header>
