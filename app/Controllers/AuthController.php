<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Usuario;
use App\Services\LogService;

final class AuthController extends Controller
{
    public function formulario(): string
    {
        if (Auth::autenticado()) {
            return $this->redirigir('/');
        }
        return \App\Core\View::render('auth/login', ['flash' => Session::obtenerFlash(), 'usuarioActual' => null], null);
    }

    public function entrar(): string
    {
        $this->requiereCsrf();
        $email = mb_strtolower((string) $this->request->post('email', ''));
        $pass  = (string) $this->request->post('password', '');
        $modelo = new Usuario();
        $u = $modelo->buscarPorEmail($email);
        $ip = $this->request->ip();

        if ($u !== null && $u['bloqueado_hasta'] !== null && strtotime($u['bloqueado_hasta']) > time()) {
            LogService::registrar('login.bloqueado', "Intento con cuenta bloqueada: $email", (int) $u['id'], $ip);
            Session::flash('danger', 'Cuenta bloqueada temporalmente por intentos fallidos. Inténtalo más tarde.');
            return $this->redirigir('/login');
        }

        if ($u === null || (int) $u['activo'] !== 1 || !password_verify($pass, $u['password_hash'])) {
            if ($u !== null) {
                $modelo->registrarIntentoFallido((int) $u['id'], (int) Config::get('LOGIN_MAX_INTENTOS', '5'), (int) Config::get('LOGIN_BLOQUEO_MIN', '15'));
            }
            LogService::registrar('login.fallido', "Login fallido: $email", $u ? (int) $u['id'] : null, $ip);
            Session::flash('danger', 'Credenciales incorrectas.');
            return $this->redirigir('/login');
        }

        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            $modelo->actualizar((int) $u['id'], ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
        }
        $modelo->reiniciarIntentos((int) $u['id']);
        Auth::iniciar((int) $u['id']);
        LogService::registrar('login.ok', 'Inicio de sesión', (int) $u['id'], $ip);
        $volver = Session::get('volver_a', '/');
        Session::borrar('volver_a');
        return $this->redirigir($volver === '/login' ? '/' : $volver);
    }

    public function salir(): string
    {
        $this->requiereCsrf();
        LogService::registrar('logout', 'Cierre de sesión');
        Auth::cerrar();
        return $this->redirigir('/login');
    }
}
