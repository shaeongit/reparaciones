<?php
declare(strict_types=1);

namespace App\Models;

final class Cliente extends Modelo
{
    public function buscar(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM clientes WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Búsqueda por nombre, teléfono, email, NIF o código. */
    public function buscarTexto(string $q, int $limite = 50): array
    {
        if ($q === '') {
            return $this->db->query("SELECT * FROM clientes ORDER BY creado_en DESC LIMIT $limite")->fetchAll();
        }
        $like = '%' . $q . '%';
        $st = $this->db->prepare("SELECT * FROM clientes
            WHERE nombre LIKE ? OR telefono LIKE ? OR email LIKE ? OR nif LIKE ? OR codigo LIKE ?
            ORDER BY nombre LIMIT $limite");
        $st->execute([$like, $like, $like, $like, $like]);
        return $st->fetchAll();
    }

    public function insertar(array $datos): int
    {
        return $this->insertarEn('clientes', $datos);
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->actualizarEn('clientes', $id, $datos);
    }

    public function equipos(int $clienteId): array
    {
        $st = $this->db->prepare('SELECT e.*, (SELECT COUNT(*) FROM reparaciones r WHERE r.equipo_id = e.id) AS num_reparaciones
                                  FROM equipos e WHERE e.cliente_id = ? ORDER BY e.id DESC');
        $st->execute([$clienteId]);
        return $st->fetchAll();
    }
}
