<?php
declare(strict_types=1);

namespace Tests;

use App\Services\NotificacionService;
use PHPUnit\Framework\TestCase;

/** R11F02T01P01: sustitución de variables en las plantillas de correo. */
final class NotificacionPlantillaTest extends TestCase
{
    public function testSustituyeTodasLasVariables(): void
    {
        $texto = 'Hola {cliente}, su {equipo} ({codigo}) está en estado {estado}.';
        $salida = NotificacionService::renderizar($texto, ['cliente' => 'Ana', 'equipo' => 'Portátil HP', 'codigo' => 'REP-2026-00001', 'estado' => 'Listo para recoger']);
        $this->assertSame('Hola Ana, su Portátil HP (REP-2026-00001) está en estado Listo para recoger.', $salida);
    }

    public function testVariableDesconocidaSeDejaTalCual(): void
    {
        $this->assertSame('Hola {nadie}', NotificacionService::renderizar('Hola {nadie}', ['cliente' => 'Ana']));
    }

    public function testNoInterpretaLlavesDentroDeLosValores(): void
    {
        // Un valor que contiene {codigo} no debe volver a sustituirse (strtr hace una sola pasada)
        $this->assertSame('{codigo} X', NotificacionService::renderizar('{cliente} {codigo}', ['cliente' => '{codigo}', 'codigo' => 'X']));
    }
}
