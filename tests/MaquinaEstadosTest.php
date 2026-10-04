<?php
declare(strict_types=1);

use App\Services\MaquinaEstados;
use PHPUnit\Framework\TestCase;

/** R05F02T02P01: cubre transiciones válidas e inválidas por rol. */
final class MaquinaEstadosTest extends TestCase
{
    /** @var MaquinaEstados */
    private $maquina;

    protected function setUp(): void
    {
        $this->maquina = MaquinaEstados::desdeConfiguracion();
    }

    public function testTecnicoPuedeIniciarDiagnostico(): void
    {
        $this->assertTrue($this->maquina->puedeTransicionar('RECIBIDO', 'DIAGNOSTICO', 'tecnico'));
    }

    public function testComercialNoPuedeIniciarDiagnostico(): void
    {
        $this->assertFalse($this->maquina->puedeTransicionar('RECIBIDO', 'DIAGNOSTICO', 'comercial'));
    }

    public function testNoSePuedeSaltarDeRecibidoAEntregado(): void
    {
        foreach (['comercial', 'tecnico', 'administracion', 'sistema'] as $rol) {
            $this->assertFalse($this->maquina->puedeTransicionar('RECIBIDO', 'ENTREGADO', $rol), "rol $rol");
        }
    }

    public function testSoloAdministracionEnviaPresupuesto(): void
    {
        $this->assertTrue($this->maquina->puedeTransicionar('PTE_PRESUP', 'PTE_APROB', 'administracion'));
        $this->assertFalse($this->maquina->puedeTransicionar('PTE_PRESUP', 'PTE_APROB', 'tecnico'));
        $this->assertFalse($this->maquina->puedeTransicionar('PTE_PRESUP', 'PTE_APROB', 'comercial'));
    }

    public function testAprobacionPorEnlaceUsaRolSistema(): void
    {
        $this->assertTrue($this->maquina->puedeTransicionar('PTE_APROB', 'REPARACION', 'sistema'));
        $this->assertTrue($this->maquina->puedeTransicionar('PTE_APROB', 'LISTO', 'sistema'));
        $this->assertFalse($this->maquina->puedeTransicionar('PTE_APROB', 'REPARACION', 'tecnico'));
    }

    public function testEntregaSoloDesdeListo(): void
    {
        $this->assertTrue($this->maquina->puedeTransicionar('LISTO', 'ENTREGADO', 'comercial'));
        $this->assertFalse($this->maquina->puedeTransicionar('REPARACION', 'ENTREGADO', 'comercial'));
    }

    public function testEstadoFinalNoTieneSalidas(): void
    {
        foreach (['comercial', 'tecnico', 'administracion', 'sistema'] as $rol) {
            $this->assertSame([], $this->maquina->destinosPara('CERRADO', $rol));
        }
    }

    public function testDestinosParaTecnicoEnReparacion(): void
    {
        $destinos = $this->maquina->destinosPara('REPARACION', 'tecnico');
        sort($destinos);
        $this->assertSame(['LISTO', 'PTE_REPUESTO'], $destinos);
    }

    public function testEstadoDesconocidoNuncaTransiciona(): void
    {
        $this->assertFalse($this->maquina->puedeTransicionar('INEXISTENTE', 'RECIBIDO', 'administracion'));
        $this->assertFalse($this->maquina->puedeTransicionar('RECIBIDO', 'INEXISTENTE', 'administracion'));
    }

    public function testTodosLosEstadosSalvoCerradoSonAlcanzables(): void
    {
        $cfg = require BASE_PATH . '/config/estados.php';
        $alcanzables = ['RECIBIDO' => true];
        foreach ($cfg['transiciones'] as [$origen, $destino]) {
            $alcanzables[$destino] = true;
        }
        foreach (array_keys($cfg['estados']) as $codigo) {
            $this->assertArrayHasKey($codigo, $alcanzables, "El estado $codigo no es alcanzable");
        }
    }
}
