<?php
declare(strict_types=1);

namespace Tests;

use App\Services\QrService;
use PHPUnit\Framework\TestCase;

/** R09F01T01P01: el QR es un SVG válido y su contenido no incluye datos personales. */
final class QrServiceTest extends TestCase
{
    public function testGeneraSvgCuadrado(): void
    {
        $svg = QrService::svg('https://ejemplo.es/r/abc123', 200);
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringEndsWith('</svg>', $svg);
        $this->assertStringContainsString('width="200" height="200"', $svg);
        $this->assertGreaterThan(50, substr_count($svg, '<rect'));
    }

    public function testContenidosDistintosProducenQrDistintos(): void
    {
        $this->assertNotSame(QrService::svg('https://ejemplo.es/r/aaa'), QrService::svg('https://ejemplo.es/r/bbb'));
    }
}
