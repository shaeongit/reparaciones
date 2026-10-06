<?php
declare(strict_types=1);

use App\Services\PresupuestoService;
use PHPUnit\Framework\TestCase;

/** R07F02T02P01: token válido, alterado, caducado y reutilizado. */
final class PresupuestoTokenTest extends TestCase
{
    public function testTokenGeneradoEsAleatorioYSoloSeGuardaElHash(): void
    {
        $a = PresupuestoService::generarToken();
        $b = PresupuestoService::generarToken();
        $this->assertNotSame($a['plano'], $b['plano']);
        $this->assertSame(64, strlen($a['plano']));
        $this->assertSame(hash('sha256', $a['plano']), $a['hash']);
        $this->assertNotSame($a['plano'], $a['hash']);
    }

    public function testTokenValido(): void
    {
        $t = PresupuestoService::generarToken();
        $r = PresupuestoService::validarToken($t['plano'], $t['hash'], '2030-01-01 00:00:00', null, strtotime('2026-01-01'));
        $this->assertSame('ok', $r);
    }

    public function testTokenAlterado(): void
    {
        $t = PresupuestoService::generarToken();
        $alterado = substr($t['plano'], 0, -1) . ($t['plano'][63] === 'a' ? 'b' : 'a');
        $this->assertSame('invalido', PresupuestoService::validarToken($alterado, $t['hash'], '2030-01-01 00:00:00', null));
    }

    public function testTokenConFormatoIncorrecto(): void
    {
        $t = PresupuestoService::generarToken();
        $this->assertSame('invalido', PresupuestoService::validarToken('123', $t['hash'], '2030-01-01 00:00:00', null));
        $this->assertSame('invalido', PresupuestoService::validarToken($t['plano'], null, '2030-01-01 00:00:00', null));
    }

    public function testTokenCaducado(): void
    {
        $t = PresupuestoService::generarToken();
        $r = PresupuestoService::validarToken($t['plano'], $t['hash'], '2026-01-01 00:00:00', null, strtotime('2026-02-01'));
        $this->assertSame('caducado', $r);
    }

    public function testTokenReutilizado(): void
    {
        $t = PresupuestoService::generarToken();
        $r = PresupuestoService::validarToken($t['plano'], $t['hash'], '2030-01-01 00:00:00', '2026-01-15 10:00:00', strtotime('2026-01-16'));
        $this->assertSame('usado', $r);
    }
}
