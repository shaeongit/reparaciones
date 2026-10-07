<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/** Clase base de los modelos: acceso a PDO y utilidades comunes. */
abstract class Modelo
{
    /** @var PDO */
    protected $db;

    public function __construct()
    {
        $this->db = Database::conexion();
    }

    /** Inserta un registro a partir de un array columna => valor y devuelve el id. */
    protected function insertarEn(string $tabla, array $datos): int
    {
        $columnas = array_keys($datos);
        $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', $tabla, implode(', ', $columnas),
            implode(', ', array_fill(0, count($columnas), '?')));
        $this->db->prepare($sql)->execute(array_values($datos));
        return (int) $this->db->lastInsertId();
    }

    /** Actualiza un registro por id a partir de un array columna => valor. */
    protected function actualizarEn(string $tabla, int $id, array $datos): void
    {
        $set = implode(', ', array_map(function ($c) { return "$c = ?"; }, array_keys($datos)));
        $valores = array_values($datos);
        $valores[] = $id;
        $this->db->prepare("UPDATE $tabla SET $set WHERE id = ?")->execute($valores);
    }
}
