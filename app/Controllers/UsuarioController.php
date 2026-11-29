<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Usuario;
use App\Services\LogService;

final class UsuarioController extends Controller
{
    public function index(): string
    {
        $this->requierePermiso('usuarios.gestionar');
        return $this->vista('usuarios/index', ['usuarios' => (new Usuario())->listar()]);
    }

    /** Quita el bloqueo por intentos fallidos antes de que caduque (solo con el permiso de gestionar usuarios). */
    public function desbloquear(string $id): string
    {
        $this->requierePermiso('usuarios.gestionar');
        $this->requiereCsrf();
        $modelo = new Usuario();
        $u = $modelo->buscar((int) $id) ?? $this->noEncontrado('Usuario no encontrado');
        $modelo->reiniciarIntentos((int) $u['id']);
        LogService::registrar('usuario.desbloqueado', 'Desbloqueado el usuario ' . $u['email']);
        Session::flash('success', 'Usuario ' . $u['email'] . ' desbloqueado.');
        return $this->redirigir('/usuarios');
    }

    public function crear(): string
    {
        $this->requierePermiso('usuarios.gestionar');
        return $this->vista('usuarios/formulario', ['usuario' => [], 'errores' => [], 'roles' => (new Usuario())->roles()]);
    }

    public function guardar(): string
    {
        $this->requierePermiso('usuarios.gestionar');
        $this->requiereCsrf();
        $modelo = new Usuario();
        [$datos, $errores] = $this->validar($modelo, null);
        if ($errores) {
            return $this->vista('usuarios/formulario', ['usuario' => $datos, 'errores' => $errores, 'roles' => $modelo->roles()]);
        }
        $modelo->insertar($datos);
        LogService::registrar('usuario.alta', 'Alta del usuario ' . $datos['email']);
        Session::flash('success', 'Usuario creado.');
        return $this->redirigir('/usuarios');
    }

    public function editar(string $id): string
    {
        $this->requierePermiso('usuarios.gestionar');
        $modelo = new Usuario();
        $u = $modelo->buscar((int) $id) ?? $this->noEncontrado('Usuario no encontrado');
        return $this->vista('usuarios/formulario', ['usuario' => $u, 'errores' => [], 'roles' => $modelo->roles()]);
    }

    public function actualizar(string $id): string
    {
        $this->requierePermiso('usuarios.gestionar');
        $this->requiereCsrf();
        $modelo = new Usuario();
        $u = $modelo->buscar((int) $id) ?? $this->noEncontrado('Usuario no encontrado');
        [$datos, $errores] = $this->validar($modelo, (int) $id);
        if ($errores) {
            return $this->vista('usuarios/formulario', ['usuario' => $datos + ['id' => $id], 'errores' => $errores, 'roles' => $modelo->roles()]);
        }
        if ((int) $id === (int) Auth::id() && (int) $datos['activo'] === 0) {
            Session::flash('danger', 'No puedes desactivar tu propio usuario.');
            return $this->redirigir("/usuarios/$id/editar");
        }
        $modelo->actualizar((int) $id, $datos);
        LogService::registrar('usuario.modificado', 'Modificado el usuario ' . $u['email'] . ' (rol ' . $datos['rol_id'] . ', activo ' . $datos['activo'] . ')');
        Session::flash('success', 'Usuario actualizado.');
        return $this->redirigir('/usuarios');
    }

    private function validar(Usuario $modelo, ?int $id): array
    {
        $r = $this->request;
        $datos = [
            'nombre' => (string) $r->post('nombre', ''),
            'email'  => mb_strtolower((string) $r->post('email', '')),
            'rol_id' => (int) $r->postInt('rol_id', 0),
            'activo' => $r->post('activo') ? 1 : 0,
        ];
        $pass = (string) $r->post('password', '');
        $errores = [];
        if (mb_strlen($datos['nombre']) < 3) {
            $errores['nombre'] = 'Nombre demasiado corto.';
        }
        if (filter_var($datos['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errores['email'] = 'Email no válido.';
        } else {
            $existente = $modelo->buscarPorEmail($datos['email']);
            if ($existente !== null && (int) $existente['id'] !== $id) {
                $errores['email'] = 'Ya existe un usuario con ese email.';
            }
        }
        $rolesValidos = array_map('intval', array_column($modelo->roles(), 'id'));
        if (!in_array($datos['rol_id'], $rolesValidos, true)) {
            $errores['rol_id'] = 'Selecciona un rol.';
        }
        if ($id === null && strlen($pass) < 8) {
            $errores['password'] = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif ($pass !== '' && strlen($pass) < 8) {
            $errores['password'] = 'La contraseña debe tener al menos 8 caracteres.';
        }
        if ($pass !== '') {
            $datos['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
        }
        return [$datos, $errores];
    }
}
