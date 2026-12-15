<?php

namespace App\Exports;

use App\Models\Pendaftaran;

/**
 * Definisi Ekspor CSV Pendaftar (Standar /yz-1 app/Exports/)
 * Dilengkapi proteksi Spreadsheet Formula Injection (=, +, -, @).
 */
class PendaftaranExport
{
    public function headings()
    {
        return [
            'Nomor Registrasi',
            'Nama Lengkap',
            'NISN',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Jenis Kelamin',
            'Alamat',
            'Asal Sekolah',
            'Nomor HP',
            'Pilihan Jurusan',
            'Nilai Rata-Rata',
            'Status Seleksi',
            'Waktu Daftar',
        ];
    }

    public function map(array $row)
    {
        $regNumber = Pendaftaran::formatRegistrationNumber($row['id'] ?? 0, $row['tanggal_daftar'] ?? null);

        return [
            $this->sanitizeFormula($regNumber),
            $this->sanitizeFormula($row['nama_lengkap'] ?? ''),
            $this->sanitizeFormula($row['nisn'] ?? ''),
            $this->sanitizeFormula($row['tempat_lahir'] ?? ''),
            $this->sanitizeFormula($row['tanggal_lahir'] ?? ''),
            $this->sanitizeFormula($row['jenis_kelamin'] ?? ''),
            $this->sanitizeFormula($row['alamat'] ?? ''),
            $this->sanitizeFormula($row['asal_sekolah'] ?? ''),
            $this->sanitizeFormula($row['no_hp'] ?? ''),
            $this->sanitizeFormula($row['jurusan'] ?? ''),
            $this->sanitizeFormula(number_format((float) ($row['nilai_rata_rata'] ?? 0), 2, '.', '')),
            $this->sanitizeFormula($row['status'] ?? 'Menunggu Verifikasi'),
            $this->sanitizeFormula($row['tanggal_daftar'] ?? ''),
        ];
    }

    /**
     * Proteksi Spreadsheet Formula Injection sesuai standar keamanan /yz-1.
     */
    public function sanitizeFormula($value)
    {
        $str = str_replace("\0", '', (string) $value);
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }

        return $str;
    }

    public function streamCsv(array $rows, $filename = 'data_pendaftar_ppdb.csv')
    {
        $safeFilename = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', (string) $filename);

        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
            header('Cache-Control: no-store, no-cache, must-revalidate');
        }

        $output = fopen('php://output', 'w');
        // UTF-8 BOM agar Microsoft Excel membaca karakter teks dengan benar
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $this->headings());

        foreach ($rows as $row) {
            fputcsv($output, $this->map($row));
        }

        fclose($output);
    }
}
