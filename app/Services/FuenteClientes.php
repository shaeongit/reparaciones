<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Punto de extensión para el origen de los datos de cliente.
 * Hoy solo existe la entrada manual; en el futuro un módulo externo
 * (por ejemplo el ERP de la empresa) implementará esta misma interfaz.
 */
interface FuenteClientes
{
    /** Devuelve los datos de un cliente por su código externo, o null si no existe. */
    public function buscarPorCodigo(string $codigo): ?array;

    /** Nombre del origen que se guarda en clientes.origen ('manual' | 'externo'). */
    public function origen(): string;
}
