<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\LimitadorDeEnvios;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LimitadorDeEnviosTest extends TestCase
{
    private const IP = '203.0.113.10';
    private const OTRA_IP = '203.0.113.20';

    protected function setUp(): void
    {
        apcu_clear_cache();
    }

    #[Test]
    public function permiteHastaElMaximoDeEnvios(): void
    {
        $limitador = new LimitadorDeEnvios(20, 60);

        $permitidos = array_filter(array_map(fn () => $limitador->permitir(self::IP), range(1, 20)));

        $this->assertCount(20, $permitidos);
    }

    #[Test]
    public function rechazaElEnvioQueSuperaElMaximo(): void
    {
        $limitador = new LimitadorDeEnvios(20, 60);
        foreach (range(1, 20) as $envio) {
            $limitador->permitir(self::IP);
        }

        $this->assertFalse($limitador->permitir(self::IP));
    }

    #[Test]
    public function cadaIpTieneSuPropioLimite(): void
    {
        $limitador = new LimitadorDeEnvios(2, 60);
        $limitador->permitir(self::IP);
        $limitador->permitir(self::IP);

        $this->assertFalse($limitador->permitir(self::IP));
        $this->assertTrue($limitador->permitir(self::OTRA_IP));
    }

    #[Test]
    public function vuelveAPermitirCuandoTerminaLaVentana(): void
    {
        $limitador = new LimitadorDeEnvios(1, 1);
        $limitador->permitir(self::IP);
        $this->assertFalse($limitador->permitir(self::IP));

        sleep(2);

        $this->assertTrue($limitador->permitir(self::IP));
    }

    #[Test]
    public function informaCuantoHayQueEsperar(): void
    {
        $this->assertSame(60, (new LimitadorDeEnvios(20, 60))->segundosDeEspera());
    }
}
