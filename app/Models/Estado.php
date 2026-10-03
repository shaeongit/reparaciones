<?php
declare(strict_types=1);

namespace App\Models;

final class Estado extends Modelo
{
    public function todos(): array
    {
        return $this->db->query('SELECT * FROM estados ORDER BY orden')->fetchAll();
    }

    public function idPorCodigo(string $codigo): int
    {
        $st = $this->db->prepare('SELECT id FROM estados WHERE codigo = ?');
        $st->execute([$codigo]);
        $id = $st->fetchColumn();
        if ($id === false) {
            throw new \RuntimeException("Estado desconocido: $codigo");
        }
        return (int) $id;
    }

    /** @return array<string,string> codigo => nombre */
    public function mapaNombres(): array
    {
        $out = [];
        foreach ($this->todos() as $e) {
            $out[$e['codigo']] = $e['nombre'];
        }
        return $out;
    }
}
