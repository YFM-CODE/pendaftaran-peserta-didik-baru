<div align="center">

# Sistem Pendaftaran Peserta Didik Baru (PPDB)

**Aplikasi Web PPDB Digital, Validasi Ganda, Cek NISN Real-Time, Kualifikasi & Seleksi Otomatis, serta Panel Panitia**  
*Kompetensi Keahlian RPL & TKJ · SMK PGRI 2 Ponorogo*

![PHP](https://img.shields.io/badge/PHP-8.x%20Native%20OOP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3.3%20Lokal-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla%20ES6-F7DF1E?style=for-the-badge&logo=javascript&logoColor=111827)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-InnoDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Role](https://img.shields.io/badge/2%20Role-Calon%20Siswa%20%26%20Panitia-002147?style=for-the-badge)
![Created](https://img.shields.io/badge/Created-12%20Des%202026-0F172A?style=for-the-badge)
![Updated](https://img.shields.io/badge/Updated-15%20Des%202026-0F6B75?style=for-the-badge)

> **Dibuat:** 12 Desember 2026 · **Terakhir Diperbarui:** 15 Desember 2026

[Teknologi](#teknologi-utama) · [Struktur Proyek](#struktur-proyek) · [Fitur Per Role](#fitur-lengkap-2-role) · [Event Handling JS](#implementasi-5-event-handling-javascript) · [Skema Database](#skema-database-db_ppdb) · [Cara Menjalankan](#cara-menjalankan-di-lokal-windows--xampp) · [Riwayat Pembaruan](#riwayat-pembaruan)

</div>

---

Dibangun dengan **PHP Native OOP (SOLID & GRASP, tanpa framework & tanpa Composer)**, **MySQLi OOP Prepared Statements (`InnoDB`, `utf8mb4`)**, **Semantic HTML5 & ARIA**, **BEM CSS di atas Bootstrap 5 Lokal (100% Offline-First)**, serta **Vanilla JavaScript (*Unidirectional State & Event Delegation*)**.

---

## Teknologi Utama

| Layer | Teknologi & Standar |
| :--- | :--- |
| **Database** | MySQL / MariaDB (`db_ppdb`, tabel `pendaftaran`, `InnoDB`, `utf8mb4_unicode_ci`, `UNIQUE(nisn)`) |
| **Backend PHP** | PHP Native OOP (PSR-4 `Autoloader` native tanpa Composer, Constructor DI, `PendaftaranInterface` → `PendaftaranRepository`, `PendaftaranRequest`, `PendaftaranFilter`, `PendaftaranExport`, `KualifikasiEvaluator`) |
| **Driver & Query** | MySQLi OOP (`MYSQLI_REPORT_STRICT`, `MYSQLI_OPT_INT_AND_FLOAT_NATIVE`, 100% *Prepared Statements*, transaksi ACID) |
| **Frontend UI** | Semantic HTML5 + ARIA, **Bootstrap 5.3.3 Lokal** (`assets/vendor/bootstrap/`), BEM CSS bergaya akademik Oxford Blue (`#002147`), `@media print` |
| **Interaktivitas JS** | Vanilla JS (5 event wajib: `onclick`, `onchange`, `oninput`, `onsubmit`, `onkeyup`), Bootstrap Modal, *live* `fetch()` cek NISN, *progress bar*, & *auto-save draft* (`localStorage`) |
| **Keamanan** | Validasi ganda (klien & server), CSRF Token, `RateLimiter` (anti brute-force & flooding), `password_verify` (bcrypt), regenerasi Session ID, *User-Agent fingerprinting*, XSS escaping (`e()`), masking No HP publik, & anti *Spreadsheet Formula Injection* pada ekspor CSV |

---

## Struktur Proyek

```text
ppdb/
├── sql/
│   └── db_ppdb.sql                         # Skema database db_ppdb & tabel pendaftaran siap impor
├── config/
│   ├── database.php                        # Konfigurasi koneksi MySQL (XAMPP default)
│   ├── admin.php                           # Kredensial Panitia PPDB (hash bcrypt)
│   └── kualifikasi.php                     # Ambang nilai (RPL >= 75, TKJ >= 70), usia <= 21 th, kuota 36/jurusan
├── core/
│   ├── Autoloader.php                      # PSR-4 autoloader native (tanpa Composer)
│   ├── Database.php                        # Wrapper MySQLi OOP (STRICT, NATIVE INT/FLOAT, utf8mb4, ACID)
│   ├── Auth.php                            # Autentikasi Panitia (session regeneration & UA fingerprinting)
│   ├── Csrf.php                            # Generator & validator CSRF Token berbasis Session
│   ├── RateLimiter.php                     # Anti brute-force login & anti-flooding submit
│   ├── helpers.php                         # Helper e(), old(), flash_pull(), redirect(), mask_phone()
│   └── bootstrap.php                       # HTTP Security Headers, Session Hardening, & Autoloader
├── app/
│   ├── Contracts/
│   │   └── PendaftaranInterface.php        # Kontrak Repository (Dependency Inversion Principle)
│   ├── Models/
│   │   └── Pendaftaran.php                 # Definisi $table, $fillable, opsi enum, format No. Reg & badge status
│   ├── Requests/
│   │   └── PendaftaranRequest.php          # Sanitasi payload & validasi server-side seluruh field
│   ├── Repositories/
│   │   └── PendaftaranRepository.php       # Implementasi SQL 100% Prepared Statements (CRUD, stats, paginate, updateStatus)
│   ├── Filters/
│   │   └── PendaftaranFilter.php           # Pencarian, filter jurusan/status/tanggal, sorting aman (termasuk ranking)
│   ├── Services/
│   │   └── KualifikasiEvaluator.php        # Evaluator kelayakan otomatis (nilai minimal, usia, & kuota)
│   ├── Exports/
│   │   └── PendaftaranExport.php           # Generator CSV siap Excel + proteksi Formula Injection
│   └── Controllers/
│       ├── PendaftaranController.php       # Alur pendaftaran calon siswa (PRG Pattern, anti duplikat 1062)
│       └── AdminController.php             # Login Panitia, ubah status manual, & seleksi otomatis 1-klik
├── views/
│   └── partials/
│       ├── head.php                        # Head HTML5 & aset Bootstrap 5 lokal
│       ├── navbar.php                      # Header dua tingkat bergaya akademik Oxford Blue
│       └── footer.php                      # Footer institusional & pemuatan skrip lokal
├── assets/
│   ├── vendor/bootstrap/                   # Bootstrap 5.3.3 CSS & JS Bundle lokal (Offline-First)
│   ├── css/style.css                       # BEM CSS & aturan @media print
│   └── js/
│       ├── ppdb.js                         # 5 Event Handling, cek NISN live, Modal, progress bar, & auto-save draft
│       └── hasil.js                        # Tombol cetak bukti & pembersih draft pasca registrasi
├── index.php                               # Halaman utama PPDB (info sekolah, statistik live, jurusan & sisa kuota)
├── daftar.php                              # Formulir pendaftaran + Bootstrap Modal konfirmasi + panduan sticky
├── proses_daftar.php                       # Entry-point POST penyimpanan pendaftaran
├── hasil.php                               # Bukti pendaftaran resmi (No. Reg PPDB-2026-XXXX, siap cetak)
├── daftar_pendaftar.php                    # Transparansi data pendaftar (filter, ranking, masking No HP, paginasi)
├── cek_status.php                          # Cek status kelulusan & cetak ulang bukti via NISN 10 digit
├── api_cek_nisn.php                        # Endpoint JSON cek duplikat NISN real-time
├── export_csv.php                          # Endpoint unduh CSV siap Excel (mengikuti filter aktif)
├── admin_login.php                         # Halaman login Panitia PPDB
├── admin_pendaftar.php                     # Dashboard seleksi Panitia (rekomendasi kelayakan & seleksi otomatis)
├── proses_status.php                       # Entry-point POST ubah status manual oleh Panitia
├── proses_seleksi_otomatis.php             # Entry-point POST seleksi otomatis berbasis nilai, usia, & kuota
└── admin_logout.php                        # Logout sesi Panitia PPDB
```

---

## Fitur Lengkap 2 Role

### 1. Role Calon Siswa (Publik / Tanpa Login)
- **Beranda PPDB (`index.php`):** Identitas SMK PGRI 2 Ponorogo, statistik pendaftar *live* dari MySQL (`Total`, `RPL`, `TKJ`), informasi kualifikasi minimal & sisa kuota kursi per jurusan, alur pendaftaran 3 tahap, serta tombol **DAFTAR SEKARANG**.
- **Formulir Pendaftaran Interaktif (`daftar.php`):**
  - 10 input tervalidasi ganda (Nama Lengkap, NISN 10 digit, Tempat Lahir, Tanggal Lahir, Jenis Kelamin, Alamat, Asal Sekolah, No HP, Pilihan Jurusan RPL/TKJ, dan Nilai Rata-Rata Rapor).
  - *Progress bar* pengisian (`0–100%`), *auto-save draft* (`localStorage`), cek duplikat NISN *real-time* (`api_cek_nisn.php`), serta **Bootstrap Modal** konfirmasi sebelum dikirim ke server.
- **Bukti Pendaftaran Resmi (`hasil.php`):** Pola PRG (*Post-Redirect-Get*), Nomor Registrasi otomatis (`PPDB-2026-XXXX`), status seleksi, serta format cetak resmi lengkap dengan blok tanda tangan (`@media print`).
- **Transparansi Data Pendaftar (`daftar_pendaftar.php`):** Daftar pendaftar *live* dengan masking privasi No HP, pencarian, filter jurusan, urutan nilai tertinggi, paginasi, dan unduh CSV.
- **Cek Status Kelulusan (`cek_status.php`):** Calon siswa cukup memasukkan NISN 10 digit untuk memeriksa keputusan resmi (**Menunggu Verifikasi**, **Diterima**, atau **Ditolak**) dan mencetak ulang bukti pendaftaran.

### 2. Role Panitia PPDB (Wajib Login — `admin_login.php`)
- **Autentikasi Aman:** Verifikasi `password_verify` (bcrypt), `RateLimiter` (maks 5 percobaan/menit), regenerasi Session ID, dan *User-Agent fingerprinting*.
- **Dashboard Seleksi (`admin_pendaftar.php`):** Ringkasan jumlah `Total`, `Menunggu Verifikasi`, `Diterima`, `Ditolak`, sisa kuota per jurusan, filter pencarian/jurusan/status, serta urutan **Nilai Tertinggi (Ranking)**.
- **Rekomendasi Kelayakan Otomatis (`KualifikasiEvaluator`):** Menghitung usia otomatis dari `tanggal_lahir` dan membandingkan nilai rapor terhadap ambang batas (`RPL ≥ 75.00`, `TKJ ≥ 70.00`, `Usia ≤ 21 tahun`).
- **Keputusan Manual & Seleksi Otomatis 1-Klik:** Panitia dapat mengubah status siswa satu per satu atau menjalankan **Terapkan Seleksi Otomatis** (`proses_seleksi_otomatis.php`) yang memproses pendaftar *Menunggu Verifikasi* berdasarkan ranking nilai tertinggi dan sisa kuota dalam transaksi ACID.
- **Ekspor CSV Siap Excel (`export_csv.php`):** Mendukung UTF-8 BOM, mengikuti filter aktif, dan dilindungi dari *Spreadsheet Formula Injection*.

---

## Implementasi 5 Event Handling JavaScript

Seluruh 5 event wajib diterapkan menggunakan `addEventListener()` dan *event delegation* di [assets/js/ppdb.js](assets/js/ppdb.js):

| No. | Event | Target Elemen | Fungsi Nyata |
| :-: | :--- | :--- | :--- |
| 1 | `onclick` (`click`) | `#btnKonfirmasi`, `#btnPerbaiki`, `#btnKirimFinal`, `#btnReset` | Memvalidasi formulir & membuka Bootstrap Modal ringkasan, kembali memperbaiki data, mengirim form final, atau mereset form & draft. |
| 2 | `onchange` (`change`) | `#jurusan`, radio `jenis_kelamin` | Menampilkan deskripsi kompetensi jurusan RPL/TKJ secara dinamis & memperbarui status kualifikasi nilai. |
| 3 | `oninput` (`input`) | `#nama_lengkap`, `#nisn`, `#nilai_rata_rata` | Umpan balik panjang nama *real-time*, penghitung digit NISN (`X/10 digit`), cek ketersediaan NISN *live*, serta pembaruan *progress bar* & *auto-save draft*. |
| 4 | `onsubmit` (`submit`) | `#formPendaftaran` | Menahan pengiriman (`e.preventDefault()`) jika validasi klien belum lolos atau belum melewati persetujuan Modal Konfirmasi. |
| 5 | `onkeyup` (`keyup`) | `#no_hp`, `#nisn` | Memeriksa format nomor HP (10–15 digit angka) dan status digit NISN secara instan setiap tombol keyboard dilepas. |

---

## Skema Database (`db_ppdb`)

File SQL siap impor tersedia di [sql/db_ppdb.sql](sql/db_ppdb.sql).

| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | `INT` (`PK`, `AUTO_INCREMENT`) | ID unik pendaftar (basis Nomor Registrasi) |
| `nama_lengkap` | `VARCHAR(100)` | Nama lengkap calon siswa |
| `nisn` | `VARCHAR(10)` (`UNIQUE`) | NISN tepat 10 digit (disimpan sebagai teks) |
| `tempat_lahir` | `VARCHAR(50)` | Tempat lahir |
| `tanggal_lahir` | `DATE` | Tanggal lahir (dipakai juga untuk hitung usia) |
| `jenis_kelamin` | `VARCHAR(20)` | `Laki-laki` atau `Perempuan` |
| `alamat` | `TEXT` | Alamat lengkap calon siswa |
| `asal_sekolah` | `VARCHAR(100)` | Nama sekolah asal (SMP/MTs) |
| `no_hp` | `VARCHAR(15)` | Nomor HP aktif |
| `jurusan` | `VARCHAR(10)` | `RPL` atau `TKJ` |
| `nilai_rata_rata` | `DECIMAL(5,2)` | Nilai rata-rata rapor (0.00–100.00) |
| `tanggal_daftar` | `TIMESTAMP` | Default `CURRENT_TIMESTAMP` |
| `status` | `VARCHAR(25)` | Default `'Menunggu Verifikasi'` (`Diterima` / `Ditolak`) |

---

## Cara Menjalankan di Lokal (Windows / XAMPP)

1. **Jalankan Apache & MySQL** di XAMPP (atau pastikan layanan MySQL berjalan di `127.0.0.1:3306`).
2. **Impor Database:** Buka `phpMyAdmin`, buat/impor file [sql/db_ppdb.sql](sql/db_ppdb.sql) (otomatis membuat database `db_ppdb` dan tabel `pendaftaran`).
3. **Sesuaikan Kredensial DB (bila perlu):** Periksa [config/database.php](config/database.php) (default XAMPP: `root` tanpa password).
4. **Jalankan Aplikasi:**
   - **Via PHP Built-in Server:**
     ```powershell
     php -S localhost:8000
     ```
     Lalu buka `http://localhost:8000/index.php`.
   - **Atau via XAMPP `htdocs`:** Salin folder proyek ke `C:\xampp\htdocs\ppdb` lalu buka `http://localhost/ppdb/index.php`.

### Kredensial Login Panitia PPDB (`admin_login.php`)

| Role | URL Login | Username | Password |
| :--- | :--- | :--- | :--- |
| **Panitia PPDB** | `/admin_login.php` | `panitia` | `ppdb2026` |

---

## Riwayat Pembaruan

- **15 Desember 2026:** Penambahan `.gitignore`, dokumentasi lengkap `README.md`, serta publikasi repositori ke GitHub.
- **12 Desember 2026:**
  - Pembangunan inti Aplikasi PPDB sesuai Jobsheet SMK PGRI 2 Ponorogo (PHP Native SOLID, MySQLi OOP Prepared Statements, Bootstrap 5 Lokal, 5 Event JS).
  - Penyempurnaan UI/UX bergaya akademik Oxford Blue dengan tata letak asimetris dan cetak bukti resmi (`@media print`).
  - Penambahan fitur nilai tambah: Cek NISN Duplikat *real-time*, halaman Cek Status via NISN, Nomor Registrasi otomatis, statistik pendaftar *live*, halaman Data Pendaftar (`PendaftaranFilter` + masking No HP + paginasi), Ekspor CSV (`PendaftaranExport` + anti Formula Injection), *progress bar* + *auto-save draft*, Panel Panitia PPDB (`Auth` + `RateLimiter`), serta sistem Kualifikasi & Seleksi Otomatis (`KualifikasiEvaluator`).
