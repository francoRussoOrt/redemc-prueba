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

    private function servicio(?VerificadorDominioEmailFijo $verificador = null): ServicioPersona
    {
        return new ServicioPersona($this->repositorio, $verificador ?? new VerificadorDominioEmailFijo(true));
    }

    /**
     * @template T of \Throwable
     * @param class-string<T> $tipo
     * @return T
     */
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
