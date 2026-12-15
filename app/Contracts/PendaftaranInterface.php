<?php

namespace App\Contracts;

use App\Filters\PendaftaranFilter;

/**
 * Kontrak Repository Pendaftaran (Dependency Inversion Principle).
 */
interface PendaftaranInterface
{
    public function existsByNisn($nisn);

    public function create(array $data);

    public function findByNisn($nisn);

    public function countStats();

    public function paginate(PendaftaranFilter $filter);

    public function getAllFiltered(PendaftaranFilter $filter);

    public function updateStatus($id, $status);

    public function getPendingOrderedByScore();
}
