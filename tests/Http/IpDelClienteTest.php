<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\IpDelCliente;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class IpDelClienteTest extends TestCase
{
    #[Test]
    public function usaLaIpDeLaConexionSiNoHayProxy(): void
    {
        $this->assertSame('203.0.113.10', IpDelCliente::desde(['REMOTE_ADDR' => '203.0.113.10']));
    }

    #[Test]
    public function usaLaIpQueInformaElProxyDeRailway(): void
    {
        $servidor = ['REMOTE_ADDR' => '100.64.0.7', 'HTTP_X_REAL_IP' => '203.0.113.10'];

        $this->assertSame('203.0.113.10', IpDelCliente::desde($servidor));
    }

    #[Test]
    public function ignoraLaCabeceraSiElPedidoNoVieneDelProxy(): void
    {
        $servidor = ['REMOTE_ADDR' => '203.0.113.10', 'HTTP_X_REAL_IP' => '198.51.100.99'];

        $this->assertSame('203.0.113.10', IpDelCliente::desde($servidor));
    }

    #[Test]
    public function ignoraUnaCabeceraQueNoEsUnaIp(): void
    {
        $servidor = ['REMOTE_ADDR' => '100.64.0.7', 'HTTP_X_REAL_IP' => 'cualquier-cosa'];

        $this->assertSame('100.64.0.7', IpDelCliente::desde($servidor));
    }

    #[Test]
    public function elLimiteDeLaRedInternaEsElCorrecto(): void
    {
        $fueraDeLaRed = ['REMOTE_ADDR' => '100.128.0.1', 'HTTP_X_REAL_IP' => '203.0.113.10'];
        $dentroDeLaRed = ['REMOTE_ADDR' => '100.127.255.254', 'HTTP_X_REAL_IP' => '203.0.113.10'];

        $this->assertSame('100.128.0.1', IpDelCliente::desde($fueraDeLaRed));
        $this->assertSame('203.0.113.10', IpDelCliente::desde($dentroDeLaRed));
    }
}
