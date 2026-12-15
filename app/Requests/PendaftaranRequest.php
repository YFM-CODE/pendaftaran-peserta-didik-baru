<?php

namespace App\Requests;

use App\Models\Pendaftaran;
use DateTime;

/**
 * Information Expert (GRASP) untuk sanitasi payload dan validasi server-side.
 */
class PendaftaranRequest
{
    private $raw = [];
    private $validated = [];
    private $errors = [];

    public function __construct(array $input)
    {
        foreach (Pendaftaran::$fillable as $field) {
            $value = isset($input[$field]) && !is_array($input[$field])
                ? $this->sanitize($input[$field])
                : '';
            $this->raw[$field] = $value;
        }

        $this->validate();
    }

    private function sanitize($value)
    {
        // Hapus null-byte dan karakter kontrol berbahaya tanpa mengubah kapitalisasi asli pengguna
        $clean = str_replace("\0", '', (string) $value);
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $clean);

        return trim($clean);
    }

    private function validate()
    {
        $data = $this->raw;

        // 1. Nama lengkap
        if ($data['nama_lengkap'] === '') {
            $this->errors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
        } elseif (mb_strlen($data['nama_lengkap']) < 3) {
            $this->errors['nama_lengkap'] = 'Nama lengkap minimal 3 karakter.';
        } elseif (mb_strlen($data['nama_lengkap']) > 100) {
            $this->errors['nama_lengkap'] = 'Nama lengkap maksimal 100 karakter.';
        }

        // 2. NISN (wajib tepat 10 digit angka, disimpan sebagai teks)
        if ($data['nisn'] === '') {
            $this->errors['nisn'] = 'NISN wajib diisi.';
        } elseif (!preg_match('/^\d{10}$/', $data['nisn'])) {
            $this->errors['nisn'] = 'NISN harus terdiri dari tepat 10 digit angka.';
        }

        // 3. Tempat lahir
        if ($data['tempat_lahir'] === '') {
            $this->errors['tempat_lahir'] = 'Tempat lahir wajib diisi.';
        } elseif (mb_strlen($data['tempat_lahir']) > 50) {
            $this->errors['tempat_lahir'] = 'Tempat lahir maksimal 50 karakter.';
        }

        // 4. Tanggal lahir
        if ($data['tanggal_lahir'] === '') {
            $this->errors['tanggal_lahir'] = 'Tanggal lahir wajib diisi.';
        } else {
            $date = DateTime::createFromFormat('Y-m-d', $data['tanggal_lahir']);
            $dateErrors = DateTime::getLastErrors();
            $hasDateErrors = is_array($dateErrors)
                && (($dateErrors['warning_count'] ?? 0) > 0 || ($dateErrors['error_count'] ?? 0) > 0);

            if (!$date || $hasDateErrors || $date->format('Y-m-d') !== $data['tanggal_lahir']) {
                $this->errors['tanggal_lahir'] = 'Format tanggal lahir tidak valid.';
            } elseif ($date > new DateTime('today')) {
                $this->errors['tanggal_lahir'] = 'Tanggal lahir tidak boleh melebihi hari ini.';
            }
        }

        // 5. Jenis kelamin
        if ($data['jenis_kelamin'] === '') {
            $this->errors['jenis_kelamin'] = 'Jenis kelamin wajib dipilih.';
        } elseif (!in_array($data['jenis_kelamin'], Pendaftaran::$jenisKelaminOptions, true)) {
            $this->errors['jenis_kelamin'] = 'Pilihan jenis kelamin tidak valid.';
        }

        // 6. Alamat
        if ($data['alamat'] === '') {
            $this->errors['alamat'] = 'Alamat wajib diisi.';
        } elseif (mb_strlen($data['alamat']) < 5) {
            $this->errors['alamat'] = 'Alamat minimal 5 karakter.';
        }

        // 7. Asal sekolah
        if ($data['asal_sekolah'] === '') {
            $this->errors['asal_sekolah'] = 'Asal sekolah wajib diisi.';
        } elseif (mb_strlen($data['asal_sekolah']) > 100) {
            $this->errors['asal_sekolah'] = 'Asal sekolah maksimal 100 karakter.';
        }

        // 8. Nomor HP
        if ($data['no_hp'] === '') {
            $this->errors['no_hp'] = 'Nomor HP wajib diisi.';
        } elseif (!preg_match('/^\+?[0-9]{10,15}$/', $data['no_hp']) || strlen($data['no_hp']) > 15) {
            $this->errors['no_hp'] = 'Nomor HP hanya boleh berisi angka (opsional diawali +) dengan panjang 10–15 karakter.';
        }

        // 9. Pilihan jurusan
        if ($data['jurusan'] === '') {
            $this->errors['jurusan'] = 'Pilihan jurusan wajib dipilih.';
        } elseif (!in_array($data['jurusan'], Pendaftaran::$jurusanOptions, true)) {
            $this->errors['jurusan'] = 'Pilihan jurusan hanya boleh RPL atau TKJ.';
        }

        // 10. Nilai rata-rata rapor (kualifikasi seleksi, 0 - 100)
        $rawNilai = str_replace(',', '.', $data['nilai_rata_rata']);
        if ($rawNilai === '') {
            $this->errors['nilai_rata_rata'] = 'Nilai rata-rata rapor wajib diisi.';
        } elseif (!is_numeric($rawNilai)) {
            $this->errors['nilai_rata_rata'] = 'Nilai rata-rata rapor harus berupa angka (contoh: 82.50).';
        } else {
            $nilaiFloat = (float) $rawNilai;
            if ($nilaiFloat < 0 || $nilaiFloat > 100) {
                $this->errors['nilai_rata_rata'] = 'Nilai rata-rata rapor harus berada di antara 0 hingga 100.';
            } else {
                $data['nilai_rata_rata'] = number_format($nilaiFloat, 2, '.', '');
            }
        }

        if (empty($this->errors)) {
            $this->validated = Pendaftaran::onlyFillable($data);
        }
    }

    public function fails()
    {
        return !empty($this->errors);
    }

    public function errors()
    {
        return $this->errors;
    }

    public function validated()
    {
        return $this->validated;
    }

    public function raw()
    {
        return $this->raw;
    }
}
