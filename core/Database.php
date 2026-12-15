<?php

namespace Core;

use mysqli;
use mysqli_sql_exception;

/**
 * Wrapper koneksi MySQLi OOP.
 * Menerapkan MYSQLI_REPORT_STRICT, MYSQLI_OPT_INT_AND_FLOAT_NATIVE, dan utf8mb4.
 */
class Database
{
    private $connection;
    private $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function getConnection()
    {
        if ($this->connection instanceof mysqli) {
            return $this->connection;
        }

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $mysqli = mysqli_init();
        if ($mysqli === false) {
            throw new mysqli_sql_exception('Gagal menginisialisasi ekstensi MySQLi.');
        }

        $mysqli->options(MYSQLI_OPT_INT_AND_FLOAT_NATIVE, 1);

        $mysqli->real_connect(
            $this->config['host'],
            $this->config['username'],
            $this->config['password'],
            $this->config['database'],
            (int) ($this->config['port'] ?? 3306)
        );

        $mysqli->set_charset($this->config['charset'] ?? 'utf8mb4');

        $this->connection = $mysqli;

        return $this->connection;
    }

    public function beginTransaction()
    {
        $this->getConnection()->begin_transaction();
    }

    public function commit()
    {
        $this->getConnection()->commit();
    }

    public function rollBack()
    {
        if ($this->connection instanceof mysqli) {
            $this->connection->rollback();
        }
    }
}
