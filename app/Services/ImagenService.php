<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Imagen;
use App\Models\Parametro;

/**
 * R10: subida segura de imágenes. Se valida el tipo REAL (finfo, no la extensión),
 * se renombra con un nombre aleatorio y se guarda fuera del directorio público.
 */
final class ImagenService
{
    public const DIR = BASE_PATH . '/storage/imagenes';
    private const TIPOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** @param array $fichero entrada de $_FILES. @throws \DomainException */
    public static function guardar(array $fichero, int $reparacionId, int $usuarioId): int
    {
        if (($fichero['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \DomainException('No se ha recibido ningún fichero o la subida ha fallado.');
        }
        $maxBytes = Parametro::entero('imagen_max_kb') * 1024;
        if ((int) $fichero['size'] > $maxBytes) {
            throw new \DomainException('La imagen supera el tamaño máximo (' . Parametro::get('imagen_max_kb') . ' KB).');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($fichero['tmp_name']) ?: '';
        if (!isset(self::TIPOS[$mime])) {
            throw new \DomainException('Solo se admiten imágenes JPEG, PNG o WebP.');
        }
        if (@getimagesize($fichero['tmp_name']) === false) {
            throw new \DomainException('El fichero no es una imagen válida.');
        }
        $nombre = bin2hex(random_bytes(16)) . '.' . self::TIPOS[$mime];
        if (!is_dir(self::DIR)) {
            mkdir(self::DIR, 0775, true);
        }
        if (!move_uploaded_file($fichero['tmp_name'], self::DIR . '/' . $nombre)) {
            throw new \DomainException('No se ha podido guardar la imagen (permisos de storage/imagenes).');
        }
        return (new Imagen())->insertar([
            'reparacion_id' => $reparacionId,
            'fichero'       => $nombre,
            'mime'          => $mime,
            'tamano'        => (int) $fichero['size'],
            'subido_por'    => $usuarioId,
        ]);
    }

    public static function eliminar(array $imagen): void
    {
        $ruta = self::DIR . '/' . basename($imagen['fichero']);
        if (is_file($ruta)) {
            unlink($ruta);
        }
        (new Imagen())->borrar((int) $imagen['id']);
    }
}
