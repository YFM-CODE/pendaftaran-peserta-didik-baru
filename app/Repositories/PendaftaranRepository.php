<?php

namespace App\Repositories;

use App\Contracts\PendaftaranInterface;
use App\Filters\PendaftaranFilter;
use App\Models\Pendaftaran;
use Core\Database;

/**
 * Implementasi Repository Pendaftaran berbasis MySQLi OOP & 100% Prepared Statements.
 */
class PendaftaranRepository implements PendaftaranInterface
{
    private $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    public function existsByNisn($nisn)
    {
        $conn = $this->database->getConnection();
        $table = Pendaftaran::$table;

        $stmt = $conn->prepare("SELECT 1 FROM `{$table}` WHERE `nisn` = ? LIMIT 1");
        $stmt->bind_param('s', $nisn);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result->num_rows > 0;
        $stmt->close();

        return $exists;
    }

    public function create(array $data)
    {
        $conn = $this->database->getConnection();
        $table = Pendaftaran::$table;
        $payload = Pendaftaran::onlyFillable($data);

        $sql = "INSERT INTO `{$table}` (
                    `nama_lengkap`,
                    `nisn`,
                    `tempat_lahir`,
                    `tanggal_lahir`,
                    `jenis_kelamin`,
                    `alamat`,
                    `asal_sekolah`,
                    `no_hp`,
                    `jurusan`,
                    `nilai_rata_rata`
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $nilaiRata = isset($payload['nilai_rata_rata']) ? (float) $payload['nilai_rata_rata'] : 0.00;
        $stmt->bind_param(
            'sssssssssd',
            $payload['nama_lengkap'],
            $payload['nisn'],
            $payload['tempat_lahir'],
            $payload['tanggal_lahir'],
            $payload['jenis_kelamin'],
            $payload['alamat'],
            $payload['asal_sekolah'],
            $payload['no_hp'],
            $payload['jurusan'],
            $nilaiRata
        );

        $stmt->execute();
        $insertedId = $stmt->insert_id;
        $stmt->close();

        return $insertedId;
    }

    public function findByNisn($nisn)
    {
        $conn = $this->database->getConnection();
        $table = Pendaftaran::$table;

        $sql = "SELECT
                    `id`,
                    `nama_lengkap`,
                    `nisn`,
                    `tempat_lahir`,
                    `tanggal_lahir`,
                    `jenis_kelamin`,
                    `alamat`,
                    `asal_sekolah`,
                    `no_hp`,
                    `jurusan`,
                    `nilai_rata_rata`,
                    `tanggal_daftar`,
                    `status`
                FROM `{$table}`
                WHERE `nisn` = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $nisn);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row ?: null;
    }

    public function countStats()
    {
        $conn = $this->database->getConnection();
        $table = Pendaftaran::$table;

        $stats = [
            'total'        => 0,
            'RPL'          => 0,
            'TKJ'          => 0,
            'menunggu'     => 0,
            'diterima'     => 0,
            'ditolak'      => 0,
            'diterima_RPL' => 0,
            'diterima_TKJ' => 0,
        ];

        $sql = "SELECT `jurusan`, `status`, COUNT(*) AS `jumlah` FROM `{$table}` GROUP BY `jurusan`, `status`";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $jurusan = (string) ($row['jurusan'] ?? '');
            $status = (string) ($row['status'] ?? 'Menunggu Verifikasi');
            $jumlah = (int) ($row['jumlah'] ?? 0);

            $stats['total'] += $jumlah;
            if (array_key_exists($jurusan, $stats)) {
                $stats[$jurusan] += $jumlah;
            }

            if ($status === 'Diterima') {
                $stats['diterima'] += $jumlah;
                $keyDiterima = 'diterima_' . $jurusan;
                if (array_key_exists($keyDiterima, $stats)) {
                    $stats[$keyDiterima] += $jumlah;
                }
            } elseif ($status === 'Ditolak') {
                $stats['ditolak'] += $jumlah;
            } else {
                $stats['menunggu'] += $jumlah;
            }
        }

        $stmt->close();

        return $stats;
    }

    public function paginate(PendaftaranFilter $filter)
    {
        $conn = $this->database->getConnection();
        $table = Pendaftaran::$table;
        $where = $filter->buildWhereClause();

        // Hitung total baris sesuai filter
        $countSql = "SELECT COUNT(*) AS `total` FROM `{$table}` {$where['sql']}";
        $countStmt = $conn->prepare($countSql);
        if ($where['types'] !== '') {
            $countStmt->bind_param($where['types'], ...$where['params']);
        }
        $countStmt->execute();
        $countRow = $countStmt->get_result()->fetch_assoc();
        $total = (int) ($countRow['total'] ?? 0);
        $countStmt->close();

        $perPage = $filter->getPerPage();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $currentPage = min($filter->getPage(), $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $orderBy = $filter->getOrderByClause();
        $dataSql = "SELECT
                        `id`,
                        `nama_lengkap`,
                        `nisn`,
                        `tempat_lahir`,
                        `tanggal_lahir`,
                        `jenis_kelamin`,
                        `alamat`,
                        `asal_sekolah`,
                        `no_hp`,
                        `jurusan`,
                        `nilai_rata_rata`,
                        `tanggal_daftar`,
                        `status`
                    FROM `{$table}`
                    {$where['sql']}
                    {$orderBy}
                    LIMIT ? OFFSET ?";

        $dataStmt = $conn->prepare($dataSql);
        $types = $where['types'] . 'ii';
        $params = array_merge($where['params'], [$perPage, $offset]);
        $dataStmt->bind_param($types, ...$params);
        $dataStmt->execute();
        $items = $dataStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $dataStmt->close();

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $currentPage,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public function getAllFiltered(PendaftaranFilter $filter)
    {
        $conn = $this->database->getConnection();
        $table = Pendaftaran::$table;
        $where = $filter->buildWhereClause();
        $orderBy = $filter->getOrderByClause();

        $sql = "SELECT
                    `id`,
                    `nama_lengkap`,
                    `nisn`,
                    `tempat_lahir`,
                    `tanggal_lahir`,
                    `jenis_kelamin`,
                    `alamat`,
                    `asal_sekolah`,
                    `no_hp`,
                    `jurusan`,
                    `nilai_rata_rata`,
                    `tanggal_daftar`,
                    `status`
                FROM `{$table}`
                {$where['sql']}
                {$orderBy}";

        $stmt = $conn->prepare($sql);
        if ($where['types'] !== '') {
            $stmt->bind_param($where['types'], ...$where['params']);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    public function updateStatus($id, $status)
    {
        $conn = $this->database->getConnection();
        $table = Pendaftaran::$table;

        $sql = "UPDATE `{$table}` SET `status` = ? WHERE `id` = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $intId = (int) $id;
        $stmt->bind_param('si', $status, $intId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        return $affected >= 0;
    }

    public function getPendingOrderedByScore()
    {
        $conn = $this->database->getConnection();
        $table = Pendaftaran::$table;
        $pending = 'Menunggu Verifikasi';

        $sql = "SELECT
                    `id`,
                    `nama_lengkap`,
                    `nisn`,
                    `tanggal_lahir`,
                    `jurusan`,
                    `nilai_rata_rata`,
                    `tanggal_daftar`,
                    `status`
                FROM `{$table}`
                WHERE `status` = ?
                ORDER BY `nilai_rata_rata` DESC, `tanggal_daftar` ASC, `id` ASC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $pending);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }
}
