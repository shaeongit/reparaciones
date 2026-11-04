<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Session;
use App\Models\Imagen;
use App\Models\Reparacion;
use App\Services\ImagenService;
use App\Services\LogService;

final class ImagenController extends Controller
{
    public function subir(string $reparacionId): string
    {
        $this->requierePermiso('imagenes.subir');
        $this->requiereCsrf();
        $rep = (new Reparacion())->buscar((int) $reparacionId) ?? $this->noEncontrado('Reparación no encontrada');
        $this->comprobarTecnico((int) $rep['tecnico_id']);
        try {
            ImagenService::guardar($_FILES['imagen'] ?? [], (int) $reparacionId, Auth::id());
            LogService::registrar('imagen.subida', $rep['codigo']);
            Session::flash('success', 'Imagen guardada.');
        } catch (\DomainException $e) {
            Session::flash('danger', $e->getMessage());
        }
        return $this->redirigir("/reparaciones/$reparacionId");
    }

    /** Sirve el fichero desde storage/ (fuera del DocumentRoot) comprobando sesión y permisos. */
    public function ver(string $id): string
    {
        $this->requierePermiso('reparaciones.ver');
        $img = (new Imagen())->buscar((int) $id) ?? $this->noEncontrado('Imagen no encontrada');
        $this->comprobarTecnico((int) $img['tecnico_id']);
        $ruta = ImagenService::DIR . '/' . basename($img['fichero']);
        if (!is_file($ruta)) {
            $this->noEncontrado('Fichero no disponible');
        }
        header('Content-Type: ' . $img['mime']);
        header('Content-Length: ' . filesize($ruta));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        return (string) file_get_contents($ruta);
    }

    public function borrar(string $id): string
    {
        $this->requierePermiso('imagenes.subir');
        $this->requiereCsrf();
        $img = (new Imagen())->buscar((int) $id) ?? $this->noEncontrado('Imagen no encontrada');
        $this->comprobarTecnico((int) $img['tecnico_id']);
        ImagenService::eliminar($img);
        LogService::registrar('imagen.borrada', $img['codigo']);
        Session::flash('success', 'Imagen eliminada.');
        return $this->redirigir('/reparaciones/' . $img['reparacion_id']);
    }

    private function comprobarTecnico(int $tecnicoId): void
    {
        if (Auth::rol() === 'tecnico' && $tecnicoId !== Auth::id()) {
            throw new HttpException(403, 'Esta reparación no está asignada a ti.');
        }
    }
}
