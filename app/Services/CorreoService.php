<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Models\Notificacion;
use App\Models\Parametro;
use PHPMailer\PHPMailer\PHPMailer;

/** R13F01: procesa la cola de correos con PHPMailer (SMTP del .env) y reintentos. */
final class CorreoService
{
    public const MAX_INTENTOS = 3;

    /** Envía los pendientes. Devuelve [enviados, fallidos]. */
    public static function procesarCola(int $limite = 50): array
    {
        $cola = new Notificacion();
        $ok = 0; $ko = 0;
        foreach ($cola->pendientes(self::MAX_INTENTOS, $limite) as $c) {
            try {
                self::enviar($c['destinatario'], $c['asunto'], $c['cuerpo']);
                $cola->marcarEnviado((int) $c['id']);
                $ok++;
            } catch (\Throwable $e) {
                $cola->marcarIntentoFallido((int) $c['id'], $e->getMessage(), self::MAX_INTENTOS);
                $ko++;
            }
        }
        return [$ok, $ko];
    }

    /** Envío directo por SMTP. @throws \PHPMailer\PHPMailer\Exception */
    public static function enviar(string $destinatario, string $asunto, string $cuerpo): void
    {
        require_once BASE_PATH . '/lib/phpmailer/Exception.php';
        require_once BASE_PATH . '/lib/phpmailer/PHPMailer.php';
        require_once BASE_PATH . '/lib/phpmailer/SMTP.php';

        $m = new PHPMailer(true);
        $m->CharSet = 'UTF-8';
        $m->isSMTP();
        $m->Host = (string) Config::get('MAIL_HOST', '127.0.0.1');
        $m->Port = (int) Config::get('MAIL_PORT', '1025');
        $usuario = (string) Config::get('MAIL_USER', '');
        if ($usuario !== '') {
            $m->SMTPAuth = true;
            $m->Username = $usuario;
            $m->Password = (string) Config::get('MAIL_PASS', '');
        }
        $seguro = (string) Config::get('MAIL_SECURE', '');
        $m->SMTPSecure  = $seguro !== '' ? $seguro : false;
        $m->SMTPAutoTLS = $seguro !== '';
        $m->Timeout = 10;
        $m->setFrom((string) Config::get('MAIL_FROM', Parametro::get('empresa_email')), (string) Config::get('MAIL_FROM_NOMBRE', Parametro::get('empresa_nombre')));
        $m->addAddress($destinatario);
        $m->Subject = $asunto;
        $m->Body    = $cuerpo;
        $m->send();
    }
}
