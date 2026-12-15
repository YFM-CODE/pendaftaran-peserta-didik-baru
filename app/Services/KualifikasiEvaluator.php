<?php

namespace App\Services;

use DateTime;

/**
 * Evaluator Kualifikasi PPDB (Single Responsibility Principle).
 * Menghitung usia dari tanggal_lahir, memeriksa ambang nilai per jurusan,
 * dan menghasilkan rekomendasi kelayakan objektif bagi Panitia PPDB.
 */
class KualifikasiEvaluator
{
    private $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function getMinNilai($jurusan)
    {
        $map = $this->config['min_nilai'] ?? [];
        return isset($map[$jurusan]) ? (float) $map[$jurusan] : 70.00;
    }

    public function getMaxUsia()
    {
        return (int) ($this->config['max_usia'] ?? 21);
    }

    public function getKuota($jurusan)
    {
        $map = $this->config['kuota'] ?? [];
        return isset($map[$jurusan]) ? (int) $map[$jurusan] : 36;
    }

    public function calculateAge($tanggalLahir)
    {
        if (empty($tanggalLahir)) {
            return null;
        }

        $dob = DateTime::createFromFormat('Y-m-d', (string) $tanggalLahir);
        if (!$dob) {
            return null;
        }

        $today = new DateTime('today');
        return (int) $dob->diff($today)->y;
    }

    public function evaluate(array $record)
    {
        $jurusan = (string) ($record['jurusan'] ?? '');
        $nilai = isset($record['nilai_rata_rata']) ? (float) $record['nilai_rata_rata'] : 0.00;
        $minNilai = $this->getMinNilai($jurusan);
        $maxUsia = $this->getMaxUsia();
        $usia = $this->calculateAge($record['tanggal_lahir'] ?? '');

        $alasanList = [];
        if ($nilai < $minNilai) {
            $alasanList[] = 'Nilai ' . number_format($nilai, 2) . ' < minimal ' . number_format($minNilai, 2) . ' (' . $jurusan . ')';
        }
        if ($usia !== null && $usia > $maxUsia) {
            $alasanList[] = 'Usia ' . $usia . ' th > maksimal ' . $maxUsia . ' th';
        }

        $layak = empty($alasanList);

        return [
            'layak'     => $layak,
            'usia'      => $usia,
            'nilai'     => $nilai,
            'min_nilai' => $minNilai,
            'max_usia'  => $maxUsia,
            'label'     => $layak ? 'Layak Diterima' : 'Tidak Memenuhi Syarat',
            'alasan'    => $layak
                ? 'Nilai >= ' . number_format($minNilai, 0) . ' & usia <= ' . $maxUsia . ' th'
                : implode('; ', $alasanList),
            'badge'     => $layak ? 'text-bg-success' : 'text-bg-secondary',
        ];
    }
}
