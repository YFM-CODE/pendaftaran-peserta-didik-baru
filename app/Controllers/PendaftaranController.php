<?php

namespace App\Controllers;

use App\Contracts\PendaftaranInterface;
use App\Requests\PendaftaranRequest;
use Core\Csrf;
use Core\Database;
use Core\RateLimiter;
use mysqli_sql_exception;

/**
 * Controller Pendaftaran (SOLID + GRASP, tanpa PendaftaranHandler untuk CRUD 1 tabel).
 * Menerima PendaftaranInterface via Constructor Dependency Injection.
 */
class PendaftaranController
{
    private $pendaftaranInterface;
    private $database;

    public function __construct(PendaftaranInterface $pendaftaranInterface, Database $database)
    {
        $this->pendaftaranInterface = $pendaftaranInterface;
        $this->database = $database;
    }

    public function store(array $postData, $requestMethod = 'POST')
    {
        if (strtoupper((string) $requestMethod) !== 'POST') {
            redirect('daftar.php');
        }

        // Verifikasi token CSRF
        if (!Csrf::verify($postData['_csrf_token'] ?? '')) {
            $_SESSION['_errors'] = ['csrf' => 'Sesi formulir tidak valid atau kedaluwarsa. Silakan kirim ulang.'];
            $_SESSION['_old_input'] = $postData;
            redirect('daftar.php');
        }

        // Anti-Flooding / RateLimiter (Standar keamanan /yz-1)
        if (RateLimiter::tooManyAttempts('ppdb_submit', 10, 60)) {
            $wait = RateLimiter::availableIn('ppdb_submit', 60);
            $_SESSION['_errors'] = ['rate' => 'Terlalu banyak percobaan pengiriman. Silakan tunggu ' . $wait . ' detik.'];
            $_SESSION['_old_input'] = $postData;
            redirect('daftar.php');
        }
        RateLimiter::hit('ppdb_submit', 60);

        // Validasi ulang di sisi server melalui PendaftaranRequest
        $request = new PendaftaranRequest($postData);
        if ($request->fails()) {
            $_SESSION['_errors'] = $request->errors();
            $_SESSION['_old_input'] = $request->raw();
            redirect('daftar.php');
        }

        $validated = $request->validated();

        try {
            // Cek duplikasi NISN sebelum menyimpan
            if ($this->pendaftaranInterface->existsByNisn($validated['nisn'])) {
                $_SESSION['_errors'] = [
                    'nisn' => 'NISN ' . $validated['nisn'] . ' sudah terdaftar sebelumnya. Setiap NISN hanya dapat mendaftar satu kali.',
                ];
                $_SESSION['_old_input'] = $request->raw();
                redirect('daftar.php');
            }

            // Transaksi ACID untuk penyimpanan data
            $this->database->beginTransaction();
            $this->pendaftaranInterface->create($validated);
            $this->database->commit();

            $savedRecord = $this->pendaftaranInterface->findByNisn($validated['nisn']);

            // Bersihkan old input, regenerasi CSRF, simpan ringkasan ke Session (PRG Pattern)
            unset($_SESSION['_old_input'], $_SESSION['_errors']);
            Csrf::regenerate();

            $_SESSION['_hasil_pendaftaran'] = $savedRecord ?: array_merge($validated, [
                'tanggal_daftar' => date('Y-m-d H:i:s'),
            ]);

            redirect('hasil.php');
        } catch (mysqli_sql_exception $e) {
            $this->database->rollBack();

            // Tangani race condition duplikat UNIQUE key MySQL (error code 1062)
            if ((int) $e->getCode() === 1062) {
                $_SESSION['_errors'] = [
                    'nisn' => 'NISN ' . $validated['nisn'] . ' sudah terdaftar di sistem.',
                ];
            } else {
                $_SESSION['_errors'] = [
                    'database' => 'Terjadi gangguan saat menyimpan data ke database. Pastikan layanan MySQL XAMPP aktif dan database db_ppdb sudah diimpor.',
                ];
            }

            $_SESSION['_old_input'] = $request->raw();
            redirect('daftar.php');
        }
    }
}
