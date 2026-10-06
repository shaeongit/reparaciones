<?php
declare(strict_types=1);

use App\Services\PresupuestoService;
use PHPUnit\Framework\TestCase;

/** R07F01T04P01: cálculo de base, IVA y total con decimales y redondeo. */
final class PresupuestoCalculoTest extends TestCase
{
    public function testCalculoSimple(): void
    {
        $t = PresupuestoService::calcular([
            ['cantidad' => 1, 'precio_unitario' => 100],
            ['cantidad' => 2, 'precio_unitario' => 25.5],
        ], 21.0);
        $this->assertSame(151.0, $t['base']);
        $this->assertSame(31.71, $t['iva']);
        $this->assertSame(182.71, $t['total']);
    }

    public function testRedondeoADosDecimales(): void
    {
        $t = PresupuestoService::calcular([['cantidad' => 3, 'precio_unitario' => 33.333]], 21.0);
        $this->assertSame(100.0, $t['base']);      // 99.999 → 100.00
        $this->assertSame(21.0, $t['iva']);
        $this->assertSame(121.0, $t['total']);
    }

    public function testCantidadesDecimales(): void
    {
        $t = PresupuestoService::calcular([['cantidad' => 1.5, 'precio_unitario' => 40]], 10.0);
        $this->assertSame(60.0, $t['base']);
        $this->assertSame(6.0, $t['iva']);
        $this->assertSame(66.0, $t['total']);
    }

    public function testSinLineasEsCero(): void
    {
        $t = PresupuestoService::calcular([], 21.0);
        $this->assertSame(0.0, $t['total']);
    }

    public function testValoresRecibidosComoTexto(): void
    {
        $t = PresupuestoService::calcular([['cantidad' => '2', 'precio_unitario' => '9.99']], 21.0);
        $this->assertSame(19.98, $t['base']);
        $this->assertSame(24.18, $t['total']);
    }
}
