<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Parametro;
use App\Services\LogService;

/** R17: pantalla de configuración de parámetros (solo administración). */
final class ConfiguracionController extends Controller
{
    public function index(): string
    {
        $this->requierePermiso('config.gestionar');
        return $this->vista('configuracion/index', ['parametros' => (new Parametro())->definicion(), 'errores' => []]);
    }

    public function guardar(): string
    {
        $this->requierePermiso('config.gestionar');
        $this->requiereCsrf();
        $modelo = new Parametro();
        $def = $modelo->definicion();
        $errores = [];
        $nuevos = [];
        foreach ($def as $clave => $p) {
            $v = (string) $this->request->post($clave, '');
            if ($p['tipo'] === 'numero' && (!is_numeric($v) || (float) $v < 0)) {
                $errores[$clave] = 'Debe ser un número mayor o igual que 0.';
            } elseif ($p['tipo'] === 'email' && filter_var($v, FILTER_VALIDATE_EMAIL) === false) {
                $errores[$clave] = 'Email no válido.';
            } elseif ($v === '') {
                $errores[$clave] = 'Obligatorio.';
            }
            $nuevos[$clave] = $v;
            $def[$clave]['valor'] = $v;
        }
        if ($errores) {
            return $this->vista('configuracion/index', ['parametros' => $def, 'errores' => $errores]);
        }
        foreach ($nuevos as $clave => $v) {
            if ($v !== (string) $modelo->definicion()[$clave]['valor']) {
                $modelo->guardar($clave, $v);
                LogService::registrar('config.cambio', "$clave = " . mb_substr($v, 0, 60));
            }
        }
        Session::flash('success', 'Configuración guardada.');
        return $this->redirigir('/configuracion');
    }
}
