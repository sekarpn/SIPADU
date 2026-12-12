<?php

namespace App\Database;

use DateTimeInterface;
use Illuminate\Database\PostgresConnection;
use PDO;

/**
 * Koneksi PostgreSQL yang mengirim nilai boolean sebagai boolean.
 *
 * Secara bawaan Laravel mengubah true/false menjadi 1/0 sebelum dikirim. Pada beberapa
 * versi PHP/driver pdo_pgsql, angka itu dikirim sebagai integer sehingga query seperti
 * where('is_active', true) gagal dengan "operator does not exist: boolean = integer".
 */
class SipaduPostgresConnection extends PostgresConnection
{
    public function prepareBindings(array $bindings)
    {
        $grammar = $this->getQueryGrammar();

        foreach ($bindings as $key => $value) {
            if ($value instanceof DateTimeInterface) {
                $bindings[$key] = $value->format($grammar->getDateFormat());
            }
            // boolean sengaja dibiarkan apa adanya (tidak diubah menjadi integer)
        }

        return $bindings;
    }

    public function bindValues($statement, $bindings)
    {
        foreach ($bindings as $key => $value) {
            $statement->bindValue(
                is_string($key) ? $key : $key + 1,
                $value,
                match (true) {
                    is_bool($value) => PDO::PARAM_BOOL,
                    is_int($value) => PDO::PARAM_INT,
                    is_resource($value) => PDO::PARAM_LOB,
                    default => PDO::PARAM_STR,
                },
            );
        }
    }
}
