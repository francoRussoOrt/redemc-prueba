<?php

declare(strict_types=1);

namespace Tests\Aplicacion;

use App\Aplicacion\DatosDuplicados;
use App\Aplicacion\ServicioPersona;
use App\Dominio\DatosInvalidos;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Aplicacion\Dobles\RepositorioPersonasEnMemoria;
use Tests\Aplicacion\Dobles\VerificadorDominioEmailFijo;

final class ServicioPersonaTest extends TestCase
{
    private RepositorioPersonasEnMemoria $repositorio;

    protected function setUp(): void
    {
        $this->repositorio = new RepositorioPersonasEnMemoria();
    }

    #[Test]
    public function registraLaPersonaYLaDevuelveConIdYFecha(): void
    {
        $persona = $this->servicio()->registrar('Ana Pérez', 'Ana@Mail.com', '097680102');

        $this->assertSame(1, $persona->id);
        $this->assertNotNull($persona->fechaInsertado);
        $this->assertSame('ana@mail.com', $persona->email);
        $this->assertSame(1, $this->repositorio->cantidad());
    }

    #[Test]
    public function verificaElDominioDelEmail(): void
    {
        $verificador = new VerificadorDominioEmailFijo(true);

        $this->servicio($verificador)->registrar('Ana Pérez', 'ana@adinet.com.uy', null);

        $this->assertSame(['adinet.com.uy'], $verificador->dominiosConsultados);
    }

    #[Test]
    public function rechazaElEmailSiSuDominioNoRecibeCorreo(): void
    {
        $error = $this->capturar(DatosInvalidos::class, fn () => $this->servicio(new VerificadorDominioEmailFijo(false))
            ->registrar('Ana Pérez', 'ana@gmial.con', null));

        $this->assertSame(['email'], array_keys($error->errores()));
        $this->assertSame(0, $this->repositorio->cantidad());
    }

    #[Test]
    public function noConsultaNiGuardaSiLosDatosSonInvalidos(): void
    {
        $verificador = new VerificadorDominioEmailFijo(true);

        $this->capturar(DatosInvalidos::class, fn () => $this->servicio($verificador)->registrar('Ana2', 'ana@mail.com', null));

        $this->assertSame([], $verificador->dominiosConsultados);
        $this->assertSame(0, $this->repositorio->cantidad());
    }

    #[Test]
    public function rechazaUnEmailYaRegistradoSinDistinguirMayusculas(): void
    {
        $this->servicio()->registrar('Ana Pérez', 'ana@mail.com', null);

        $error = $this->capturar(DatosDuplicados::class, fn () => $this->servicio()->registrar('Otra Ana', 'ANA@MAIL.COM', null));

        $this->assertSame(['email'], array_keys($error->errores()));
        $this->assertSame(1, $this->repositorio->cantidad());
    }

    #[Test]
    public function informaEmailYTelefonoDuplicadosALaVez(): void
    {
        $this->servicio()->registrar('Ana Pérez', 'ana@mail.com', '097680102');

        $error = $this->capturar(DatosDuplicados::class, fn () => $this->servicio()->registrar('Ana Pérez', 'ana@mail.com', '097680102'));

        $this->assertSame(['email', 'telefono'], array_keys($error->errores()));
    }

    #[Test]
    public function permiteVariasPersonasSinTelefono(): void
    {
        $this->servicio()->registrar('Juan Gómez', 'juan@mail.com', null);
        $this->servicio()->registrar('Pedro Núñez', 'pedro@mail.com', '');

        $this->assertSame(2, $this->repositorio->cantidad());
    }

    #[Test]
    public function listaOchoPorPaginaDelUltimoGuardadoAlPrimero(): void
    {
        $this->registrarPersonas(10);

        $pagina = $this->servicio()->listar(1);

        $this->assertSame([10, 9, 8, 7, 6, 5, 4, 3], array_map(static fn ($persona) => $persona->id, $pagina->personas));
        $this->assertSame(1, $pagina->pagina);
        $this->assertSame(2, $pagina->totalPaginas);
        $this->assertSame(10, $pagina->total);
    }

    #[Test]
    public function laUltimaPaginaTraeLasPersonasRestantes(): void
    {
        $this->registrarPersonas(10);

        $pagina = $this->servicio()->listar(2);

        $this->assertSame([2, 1], array_map(static fn ($persona) => $persona->id, $pagina->personas));
    }

    #[Test]
    public function unaPaginaQueNoExisteDevuelveLaUltima(): void
    {
        $this->registrarPersonas(10);

        $this->assertSame(2, $this->servicio()->listar(99)->pagina);
    }

    #[Test]
    public function conOchoPersonasHayUnaSolaPagina(): void
    {
        $this->registrarPersonas(8);

        $this->assertSame(1, $this->servicio()->listar(1)->totalPaginas);
    }

    #[Test]
    public function sinPersonasDevuelveUnaPaginaVacia(): void
    {
        $pagina = $this->servicio()->listar(1);

        $this->assertSame([], $pagina->personas);
        $this->assertSame(1, $pagina->pagina);
        $this->assertSame(1, $pagina->totalPaginas);
        $this->assertSame(0, $pagina->total);
    }

    private function registrarPersonas(int $cantidad): void
    {
        foreach (range(1, $cantidad) as $numero) {
            $letra = chr(ord('A') + $numero - 1);
            $this->servicio()->registrar("Persona {$letra}", "persona{$numero}@mail.com", null);
        }
    }

    private function servicio(?VerificadorDominioEmailFijo $verificador = null): ServicioPersona
    {
        return new ServicioPersona($this->repositorio, $verificador ?? new VerificadorDominioEmailFijo(true));
    }

    private function capturar(string $tipo, callable $accion): \Throwable
    {
        try {
            $accion();
        } catch (\Throwable $error) {
            $this->assertInstanceOf($tipo, $error);
            return $error;
        }
        $this->fail("Se esperaba {$tipo}.");
    }
}
