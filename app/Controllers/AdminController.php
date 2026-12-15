<?php

namespace App\Controllers;

use App\Contracts\PendaftaranInterface;
use App\Models\Pendaftaran;
use App\Services\KualifikasiEvaluator;
use Core\Auth;
use Core\Csrf;
use Core\Database;
use Core\RateLimiter;
use mysqli_sql_exception;

/**
 * Controller Panel Panitia PPDB (Login, Logout, & Pembaruan Status Seleksi).
 * Menerapkan Constructor DI ($this->pendaftaranInterface), CSRF, dan RateLimiter (/yz-1).
 */
class AdminController
{
    private $pendaftaranInterface;
    private $database;

    public function __construct(PendaftaranInterface $pendaftaranInterface, Database $database)
    {
        $this->pendaftaranInterface = $pendaftaranInterface;
        $this->database = $database;
    }

    public function login(array $postData, array $adminConfig, $requestMethod = 'POST')
    {
        if (strtoupper((string) $requestMethod) !== 'POST') {
            redirect('admin_login.php');
        }

        if (!Csrf::verify($postData['_csrf_token'] ?? '')) {
            $_SESSION['_admin_error'] = 'Sesi login tidak valid. Silakan muat ulang halaman dan coba lagi.';
            redirect('admin_login.php');
        }

        $rateKey = 'admin_login';
        if (RateLimiter::tooManyAttempts($rateKey, 5, 60)) {
            $wait = RateLimiter::availableIn($rateKey, 60);
            $_SESSION['_admin_error'] = 'Terlalu banyak percobaan login. Coba lagi dalam ' . $wait . ' detik.';
            redirect('admin_login.php');
        }

        $username = trim((string) ($postData['username'] ?? ''));
        $password = (string) ($postData['password'] ?? '');

        if (!Auth::attempt($username, $password, $adminConfig)) {
            RateLimiter::hit($rateKey, 60);
            $_SESSION['_admin_error'] = 'Username atau password Panitia tidak sesuai.';
            redirect('admin_login.php');
        }

        RateLimiter::clear($rateKey);
        $_SESSION['_admin_success'] = 'Selamat datang, ' . ($adminConfig['display_name'] ?? 'Panitia PPDB') . '.';
        redirect('admin_pendaftar.php');
    }

    public function updateStatus(array $postData, $requestMethod = 'POST')
    {
        Auth::requireAdmin();

        if (strtoupper((string) $requestMethod) !== 'POST') {
            redirect('admin_pendaftar.php');
        }

        if (!Csrf::verify($postData['_csrf_token'] ?? '')) {
            $_SESSION['_admin_error'] = 'Token keamanan tidak valid. Silakan coba ulang.';
            redirect('admin_pendaftar.php');
        }

        $id = isset($postData['id']) ? (int) $postData['id'] : 0;
        $status = trim((string) ($postData['status'] ?? ''));
        $returnQuery = trim((string) ($postData['return_query'] ?? ''));
        $redirectTarget = 'admin_pendaftar.php' . ($returnQuery !== '' ? '?' . ltrim($returnQuery, '?') : '');

        if ($id <= 0 || !in_array($status, Pendaftaran::$statusOptions, true)) {
            $_SESSION['_admin_error'] = 'Data pendaftar atau pilihan status seleksi tidak valid.';
            redirect($redirectTarget);
        }

        try {
            $this->database->beginTransaction();
            $this->pendaftaranInterface->updateStatus($id, $status);
            $this->database->commit();

            $_SESSION['_admin_success'] = 'Status seleksi pendaftar #' . $id . ' berhasil diperbarui menjadi "' . $status . '".';
        } catch (mysqli_sql_exception $e) {
            $this->database->rollBack();
            $_SESSION['_admin_error'] = 'Gagal memperbarui status di database.';
        }

        redirect($redirectTarget);
    }

    /**
     * Memproses seleksi otomatis seluruh pendaftar 'Menunggu Verifikasi'
     * berdasarkan ambang nilai, batas usia, ranking nilai tertinggi, & sisa kuota jurusan.
     */
    public function runAutoSelection(array $postData, array $kualifikasiConfig, $requestMethod = 'POST')
    {
        Auth::requireAdmin();

        if (strtoupper((string) $requestMethod) !== 'POST') {
            redirect('admin_pendaftar.php');
        }

        if (!Csrf::verify($postData['_csrf_token'] ?? '')) {
            $_SESSION['_admin_error'] = 'Token keamanan tidak valid. Silakan coba ulang.';
            redirect('admin_pendaftar.php');
        }

        $evaluator = new KualifikasiEvaluator($kualifikasiConfig);

        try {
            $stats = $this->pendaftaranInterface->countStats();
            $sisaKuota = [
                'RPL' => max(0, $evaluator->getKuota('RPL') - (int) ($stats['diterima_RPL'] ?? 0)),
                'TKJ' => max(0, $evaluator->getKuota('TKJ') - (int) ($stats['diterima_TKJ'] ?? 0)),
            ];

            $pendingRows = $this->pendaftaranInterface->getPendingOrderedByScore();
            if (empty($pendingRows)) {
                $_SESSION['_admin_success'] = 'Tidak ada pendaftar berstatus "Menunggu Verifikasi" untuk diseleksi.';
                redirect('admin_pendaftar.php');
            }

            $acceptedCount = 0;
            $rejectedCount = 0;

            $this->database->beginTransaction();
            foreach ($pendingRows as $row) {
                $eval = $evaluator->evaluate($row);
                $jurusan = (string) ($row['jurusan'] ?? '');
                $hasQuota = isset($sisaKuota[$jurusan]) && $sisaKuota[$jurusan] > 0;

                if ($eval['layak'] && $hasQuota) {
                    $this->pendaftaranInterface->updateStatus($row['id'], 'Diterima');
                    $sisaKuota[$jurusan]--;
                    $acceptedCount++;
                } else {
                    $this->pendaftaranInterface->updateStatus($row['id'], 'Ditolak');
                    $rejectedCount++;
                }
            }
            $this->database->commit();

            $_SESSION['_admin_success'] = 'Seleksi otomatis selesai: ' . $acceptedCount . ' pendaftar Diterima, ' . $rejectedCount . ' pendaftar Ditolak (berdasarkan ambang nilai, usia, & kuota).';
        } catch (mysqli_sql_exception $e) {
            $this->database->rollBack();
            $_SESSION['_admin_error'] = 'Gagal menjalankan seleksi otomatis di database.';
        }

        redirect('admin_pendaftar.php');
    }
}
