<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\LogService;

/**
 * Controlador base: renderizado, redirecciones y comprobaciones de seguridad
 * comunes (sesión iniciada, permiso del rol, token CSRF).
 */
abstract class Controller
{
    /** @var Request */
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /** Renderiza una vista dentro del layout con los datos comunes (usuario, flash). */
    protected function vista(string $vista, array $datos = []): string
    {
        $datos['usuarioActual'] = Auth::usuario();
        $datos['flash']         = Session::obtenerFlash();
        return View::render($vista, $datos);
    }

    protected function redirigir(string $ruta): string
    {
        header('Location: ' . url($ruta), true, 303);
        return '';
    }

    /** Exige sesión iniciada; si no, 401 (App lo convierte en redirección al login). */
    protected function requiereLogin(): void
    {
        if (!Auth::autenticado()) {
            Session::set('volver_a', $this->request->ruta());
            throw new HttpException(401, 'Es necesario iniciar sesión');
        }
    }

    /** Exige sesión y un permiso concreto del rol; si no lo tiene, 403 y se anota en el log. */
    protected function requierePermiso(string $permiso): void
    {
        $this->requiereLogin();
        if (!Auth::tiene($permiso)) {
            LogService::registrar('acceso.denegado', "Permiso $permiso en " . $this->request->ruta());
            throw new HttpException(403, 'No tienes permiso para realizar esta acción.');
        }
    }

    /** Valida el token CSRF de un POST. */
    protected function requiereCsrf(): void
    {
        if (!Csrf::validar($this->request->post('_csrf'))) {
            throw new HttpException(403, 'El formulario ha caducado o el token no es válido. Vuelve atrás e inténtalo de nuevo.');
        }
    }

    /** @return never */
    protected function noEncontrado(string $mensaje = 'Recurso no encontrado')
    {
        throw new HttpException(404, $mensaje);
    }
}
