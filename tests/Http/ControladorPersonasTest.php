<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Aplicacion\ServicioPersona;
use App\Http\ControladorPersonas;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Aplicacion\Dobles\RepositorioPersonasEnMemoria;
use Tests\Aplicacion\Dobles\VerificadorDominioEmailFijo;

final class ControladorPersonasTest extends TestCase
{
    private const DATOS_VALIDOS = [
        'nombre' => 'Ana Pérez',
        'email' => 'ana@mail.com',
        'telefono' => '097680102',
    ];

    private RepositorioPersonasEnMemoria $repositorio;
    private ControladorPersonas $controlador;

    protected function setUp(): void
    {
        $this->repositorio = new RepositorioPersonasEnMemoria();
        $this->controlador = new ControladorPersonas(
            new ServicioPersona($this->repositorio, new VerificadorDominioEmailFijo(true)),
        );
    }

    #[Test]
    public function responde201ConLaPersonaGuardada(): void
    {
        $respuesta = $this->controlador->atender('POST', self::DATOS_VALIDOS);

        $persona = $respuesta->contenido['persona'];
        $this->assertSame(201, $respuesta->codigo);
        $this->assertSame(['id', 'nombre', 'email', 'telefono', 'fechaInsertado'], array_keys($persona));
        $this->assertSame(self::DATOS_VALIDOS, array_intersect_key($persona, self::DATOS_VALIDOS));
        $this->assertSame(1, $persona['id']);
        $this->assertStringEndsWith('+00:00', $persona['fechaInsertado']);
    }

    #[Test]
    public function aceptaUnaPersonaSinTelefono(): void
    {
        $datos = self::DATOS_VALIDOS;
        unset($datos['telefono']);

        $respuesta = $this->controlador->atender('POST', $datos);

        $this->assertSame(201, $respuesta->codigo);
        $this->assertNull($respuesta->contenido['persona']['telefono']);
    }

    #[Test]
    public function responde422SiFaltanLosCamposObligatorios(): void
    {
        $respuesta = $this->controlador->atender('POST', []);

        $this->assertSame(422, $respuesta->codigo);
        $this->assertSame(['nombre', 'email'], array_keys($respuesta->contenido['errores']));
    }

    #[Test]
    #[DataProvider('camposDelFormulario')]
    public function responde422SiUnDatoNoEsTexto(string $campo): void
    {
        $respuesta = $this->controlador->atender('POST', [$campo => ['x']] + self::DATOS_VALIDOS);

        $this->assertSame(422, $respuesta->codigo);
        $this->assertSame([$campo], array_keys($respuesta->contenido['errores']));
        $this->assertSame(0, $this->repositorio->cantidad());
    }

    public static function camposDelFormulario(): array
    {
        return [
            'nombre' => ['nombre'],
            'email' => ['email'],
            'telefono' => ['telefono'],
        ];
    }

    #[Test]
    public function responde409SiElEmailYElTelefonoYaEstanRegistrados(): void
    {
        $this->controlador->atender('POST', self::DATOS_VALIDOS);

        $respuesta = $this->controlador->atender('POST', self::DATOS_VALIDOS);

        $this->assertSame(409, $respuesta->codigo);
        $this->assertSame(['email', 'telefono'], array_keys($respuesta->contenido['errores']));
        $this->assertSame(1, $this->repositorio->cantidad());
    }

    #[Test]
    #[DataProvider('metodosNoPermitidos')]
    public function responde405SiElMetodoNoEsGetNiPost(string $metodo): void
    {
        $respuesta = $this->controlador->atender($metodo, self::DATOS_VALIDOS);

        $this->assertSame(405, $respuesta->codigo);
        $this->assertSame('GET, POST', $respuesta->cabeceras['Allow']);
        $this->assertSame(0, $this->repositorio->cantidad());
    }

    public static function metodosNoPermitidos(): array
    {
        return [
            'PUT' => ['PUT'],
            'PATCH' => ['PATCH'],
            'DELETE' => ['DELETE'],
        ];
    }

    #[Test]
    public function getDevuelveLaPaginaConLasPersonasYLosTotales(): void
    {
        $this->controlador->atender('POST', self::DATOS_VALIDOS);

        $respuesta = $this->controlador->atender('GET', [], ['pagina' => '1']);

        $this->assertSame(200, $respuesta->codigo);
        $this->assertSame(['personas', 'pagina', 'totalPaginas', 'total'], array_keys($respuesta->contenido));
        $this->assertSame(['id', 'nombre', 'email', 'telefono', 'fechaInsertado'], array_keys($respuesta->contenido['personas'][0]));
        $this->assertSame('Ana Pérez', $respuesta->contenido['personas'][0]['nombre']);
        $this->assertSame(1, $respuesta->contenido['total']);
    }

    #[Test]
    public function getSinPaginaDevuelveLaPrimera(): void
    {
        $respuesta = $this->controlador->atender('GET', []);

        $this->assertSame(200, $respuesta->codigo);
        $this->assertSame(1, $respuesta->contenido['pagina']);
        $this->assertSame([], $respuesta->contenido['personas']);
    }

    #[Test]
    #[DataProvider('paginasInvalidas')]
    public function getConPaginaInvalidaResponde400(mixed $pagina): void
    {
        $respuesta = $this->controlador->atender('GET', [], ['pagina' => $pagina]);

        $this->assertSame(400, $respuesta->codigo);
    }

    public static function paginasInvalidas(): array
    {
        return [
            'texto' => ['abc'],
            'cero' => ['0'],
            'negativa' => ['-1'],
            'decimal' => ['1.5'],
            'array' => [['1']],
        ];
    }
}
