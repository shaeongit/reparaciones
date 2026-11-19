<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Config;
use PHPUnit\Framework\TestCase;

/** Lectura del fichero .env: comentarios de línea, comentarios al final y comillas. */
final class ConfigTest extends TestCase
{
    public function testComentariosYComillas(): void
    {
        $env = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($env, implode("\n", [
            '# comentario de línea',
            'A=hola',
            'B=          # vacío, tls o ssl',
            'C=valor # comentario',
            'D="con # almohadilla"',
            "E='simple'",
            'F=sin#comentario',
            'G=',
        ]));
        Config::cargar($env);
        unlink($env);

        $this->assertSame('hola', Config::get('A'));
        $this->assertSame('', Config::get('B'));
        $this->assertSame('valor', Config::get('C'));
        $this->assertSame('con # almohadilla', Config::get('D'));
        $this->assertSame('simple', Config::get('E'));
        $this->assertSame('sin#comentario', Config::get('F'));
        $this->assertSame('', Config::get('G'));
    }
}
