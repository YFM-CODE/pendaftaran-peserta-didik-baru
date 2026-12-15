<?php

namespace App\Models;

/**
 * Model entitas tabel `pendaftaran` dengan proteksi mass-assignment ($fillable).
 */
class Pendaftaran
{
    public static $table = 'pendaftaran';

    public static $fillable = [
        'nama_lengkap',
        'nisn',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat',
        'asal_sekolah',
        'no_hp',
        'jurusan',
        'nilai_rata_rata',
    ];

    public static $jenisKelaminOptions = [
        'Laki-laki',
        'Perempuan',
    ];

    public static $jurusanOptions = [
        'RPL',
        'TKJ',
    ];

    public static $statusOptions = [
        'Menunggu Verifikasi',
        'Diterima',
        'Ditolak',
    ];

    public static function onlyFillable(array $input)
    {
        $filtered = [];
        foreach (self::$fillable as $column) {
            if (array_key_exists($column, $input)) {
                $filtered[$column] = $input[$column];
            }
        }

        return $filtered;
    }

    public static function formatRegistrationNumber($id, $tanggalDaftar = null)
    {
        $year = date('Y');
        if (!empty($tanggalDaftar)) {
            $timestamp = strtotime((string) $tanggalDaftar);
            if ($timestamp !== false) {
                $year = date('Y', $timestamp);
            }
        }

        return sprintf('PPDB-%s-%04d', $year, max(0, (int) $id));
    }

    public static function statusBadgeClass($status)
    {
        switch ((string) $status) {
            case 'Diterima':
                return 'text-bg-success';
            case 'Ditolak':
                return 'text-bg-danger';
            default:
                return 'text-bg-warning';
        }
    }
}
