<?php

namespace App\Filters;

use App\Models\Pendaftaran;

/**
 * Filter pencarian, jurusan, pengurutan, dan paginasi (Standar /yz-1 app/Filters/).
 */
class PendaftaranFilter
{
    private $search = '';
    private $jurusan = '';
    private $status = '';
    private $dateFrom = '';
    private $dateTo = '';
    private $sort = 'terbaru';
    private $page = 1;
    private $perPage = 10;

    public function __construct(array $query = [], $perPage = 10)
    {
        $rawSearch = isset($query['search']) && !is_array($query['search'])
            ? trim(str_replace("\0", '', (string) $query['search']))
            : '';
        $this->search = mb_substr($rawSearch, 0, 100);

        $rawJurusan = isset($query['jurusan']) && !is_array($query['jurusan'])
            ? trim((string) $query['jurusan'])
            : '';
        if (in_array($rawJurusan, Pendaftaran::$jurusanOptions, true)) {
            $this->jurusan = $rawJurusan;
        }

        $rawStatus = isset($query['status']) && !is_array($query['status'])
            ? trim((string) $query['status'])
            : '';
        if (in_array($rawStatus, Pendaftaran::$statusOptions, true)) {
            $this->status = $rawStatus;
        }

        $rawFrom = isset($query['date_from']) && !is_array($query['date_from'])
            ? trim((string) $query['date_from'])
            : '';
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawFrom)) {
            $this->dateFrom = $rawFrom;
        }

        $rawTo = isset($query['date_to']) && !is_array($query['date_to'])
            ? trim((string) $query['date_to'])
            : '';
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawTo)) {
            $this->dateTo = $rawTo;
        }

        $rawSort = isset($query['sort']) && !is_array($query['sort'])
            ? trim((string) $query['sort'])
            : 'terbaru';
        if (in_array($rawSort, ['terbaru', 'nama_asc', 'nilai_desc'], true)) {
            $this->sort = $rawSort;
        }

        $rawPage = isset($query['page']) && !is_array($query['page']) ? (int) $query['page'] : 1;
        $this->page = max(1, $rawPage);
        $this->perPage = max(1, min(50, (int) $perPage));
    }

    public function getSearch()
    {
        return $this->search;
    }

    public function getJurusan()
    {
        return $this->jurusan;
    }

    public function getStatus()
    {
        return $this->status;
    }

    public function getDateFrom()
    {
        return $this->dateFrom;
    }

    public function getDateTo()
    {
        return $this->dateTo;
    }

    public function getSort()
    {
        return $this->sort;
    }

    public function getPage()
    {
        return $this->page;
    }

    public function getPerPage()
    {
        return $this->perPage;
    }

    public function getOffset()
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function getOrderByClause()
    {
        if ($this->sort === 'nama_asc') {
            return 'ORDER BY `nama_lengkap` ASC, `id` DESC';
        }

        if ($this->sort === 'nilai_desc') {
            return 'ORDER BY `nilai_rata_rata` DESC, `tanggal_daftar` ASC, `id` ASC';
        }

        return 'ORDER BY `tanggal_daftar` DESC, `id` DESC';
    }

    /**
     * Menghasilkan klausa WHERE terparameterisasi untuk MySQLi Prepared Statement.
     */
    public function buildWhereClause()
    {
        $conditions = [];
        $types = '';
        $params = [];

        if ($this->search !== '') {
            $like = '%' . $this->search . '%';
            $conditions[] = '(`nama_lengkap` LIKE ? OR `nisn` LIKE ? OR `asal_sekolah` LIKE ?)';
            $types .= 'sss';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($this->jurusan !== '') {
            $conditions[] = '`jurusan` = ?';
            $types .= 's';
            $params[] = $this->jurusan;
        }

        if ($this->status !== '') {
            $conditions[] = '`status` = ?';
            $types .= 's';
            $params[] = $this->status;
        }

        if ($this->dateFrom !== '') {
            $conditions[] = 'DATE(`tanggal_daftar`) >= ?';
            $types .= 's';
            $params[] = $this->dateFrom;
        }

        if ($this->dateTo !== '') {
            $conditions[] = 'DATE(`tanggal_daftar`) <= ?';
            $types .= 's';
            $params[] = $this->dateTo;
        }

        $sql = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);

        return [
            'sql'    => $sql,
            'types'  => $types,
            'params' => $params,
        ];
    }

    public function toQueryString(array $overrides = [])
    {
        $base = [
            'search'    => $this->search,
            'jurusan'   => $this->jurusan,
            'status'    => $this->status,
            'date_from' => $this->dateFrom,
            'date_to'   => $this->dateTo,
            'sort'      => $this->sort,
            'page'      => $this->page,
        ];

        $merged = array_merge($base, $overrides);
        $clean = [];
        foreach ($merged as $key => $val) {
            if ($val !== '' && $val !== null) {
                $clean[$key] = $val;
            }
        }

        return http_build_query($clean);
    }
}
