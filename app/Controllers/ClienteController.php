<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Cliente;
use App\Services\FuenteClientesManual;
use App\Services\LogService;

final class ClienteController extends Controller
{
    public function index(): string
    {
        $this->requierePermiso('clientes.ver');
        $q = (string) $this->request->get('q', '');
        return $this->vista('clientes/index', ['clientes' => (new Cliente())->buscarTexto($q), 'q' => $q]);
    }

    public function crear(): string
    {
        $this->requierePermiso('clientes.editar');
        return $this->vista('clientes/formulario', ['cliente' => [], 'errores' => []]);
    }

    public function guardar(): string
    {
        $this->requierePermiso('clientes.editar');
        $this->requiereCsrf();
        [$datos, $errores] = $this->validar();
        if ($errores) {
            return $this->vista('clientes/formulario', ['cliente' => $datos, 'errores' => $errores]);
        }
        $datos['origen'] = (new FuenteClientesManual())->origen();
        $id = (new Cliente())->insertar($datos);
        LogService::registrar('cliente.alta', 'Alta del cliente ' . $datos['nombre']);
        Session::flash('success', 'Cliente creado.');
        return $this->redirigir("/clientes/$id");
    }

    public function ver(string $id): string
    {
        $this->requierePermiso('clientes.ver');
        $modelo = new Cliente();
        $cliente = $modelo->buscar((int) $id) ?? $this->noEncontrado('Cliente no encontrado');
        return $this->vista('clientes/ver', ['cliente' => $cliente, 'equipos' => $modelo->equipos((int) $id)]);
    }

    public function editar(string $id): string
    {
        $this->requierePermiso('clientes.editar');
        $cliente = (new Cliente())->buscar((int) $id) ?? $this->noEncontrado('Cliente no encontrado');
        return $this->vista('clientes/formulario', ['cliente' => $cliente, 'errores' => []]);
    }

    public function actualizar(string $id): string
    {
        $this->requierePermiso('clientes.editar');
        $this->requiereCsrf();
        $modelo = new Cliente();
        $cliente = $modelo->buscar((int) $id) ?? $this->noEncontrado('Cliente no encontrado');
        [$datos, $errores] = $this->validar();
        if ($errores) {
            return $this->vista('clientes/formulario', ['cliente' => $datos + ['id' => $id], 'errores' => $errores]);
        }
        $modelo->actualizar((int) $id, $datos);
        LogService::registrar('cliente.modificado', 'Modificado el cliente ' . $cliente['nombre']);
        Session::flash('success', 'Cliente actualizado.');
        return $this->redirigir("/clientes/$id");
    }

    /** @return array{0:array,1:array<string,string>} */
    private function validar(): array
    {
        $r = $this->request;
        $datos = [
            'codigo'    => $r->post('codigo') ?: null,
            'nombre'    => (string) $r->post('nombre', ''),
            'nif'       => $r->post('nif') ?: null,
            'telefono'  => (string) $r->post('telefono', ''),
            'email'     => $r->post('email') ?: null,
            'direccion' => $r->post('direccion') ?: null,
        ];
        $errores = [];
        if (mb_strlen($datos['nombre']) < 3) {
            $errores['nombre'] = 'El nombre debe tener al menos 3 caracteres.';
        }
        if (!preg_match('/^[0-9 +]{9,20}$/', $datos['telefono'])) {
            $errores['telefono'] = 'Introduce un teléfono válido (9 a 20 dígitos).';
        }
        if ($datos['email'] !== null && filter_var($datos['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errores['email'] = 'El email no tiene un formato válido.';
        }
        return [$datos, $errores];
    }
}
