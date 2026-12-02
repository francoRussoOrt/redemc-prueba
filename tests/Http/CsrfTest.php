<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Csrf;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    #[Test]
    public function generaUnTokenAleatorioDe64Caracteres(): void
    {
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', Csrf::token());
    }

    #[Test]
    public function devuelveElMismoTokenDuranteLaSesion(): void
    {
        $this->assertSame(Csrf::token(), Csrf::token());
    }

    #[Test]
    public function generaTokensDistintosEnSesionesDistintas(): void
    {
        $tokenDeUnaSesion = Csrf::token();
        $_SESSION = [];

        $this->assertNotSame($tokenDeUnaSesion, Csrf::token());
    }

    #[Test]
    public function aceptaElTokenDeLaSesion(): void
    {
        $this->assertTrue(Csrf::esValido(Csrf::token()));
    }

    #[Test]
    public function rechazaUnTokenAusenteVacioODistinto(): void
    {
        $token = Csrf::token();

        $this->assertFalse(Csrf::esValido(null));
        $this->assertFalse(Csrf::esValido(''));
        $this->assertFalse(Csrf::esValido(strrev($token)));
    }

    #[Test]
    public function rechazaCualquierTokenSiLaSesionNoTieneUno(): void
    {
        $this->assertFalse(Csrf::esValido(str_repeat('a', 64)));
    }
}
