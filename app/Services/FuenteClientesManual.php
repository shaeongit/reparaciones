<?php
declare(strict_types=1);

namespace App\Services;

/** Implementación por defecto: los datos los introduce el comercial a mano. */
final class FuenteClientesManual implements FuenteClientes
{
    public function buscarPorCodigo(string $codigo): ?array
    {
        return null; // no hay fuente externa: el formulario se rellena manualmente
    }

    public function origen(): string
    {
        return 'manual';
    }
}
