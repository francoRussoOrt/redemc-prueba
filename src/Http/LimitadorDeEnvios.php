<?php

declare(strict_types=1);

namespace App\Http;

final class LimitadorDeEnvios
{
    private const PREFIJO_CLAVE = 'envios:';

    public function __construct(
        private readonly int $maximoPorVentana,
        private readonly int $ventanaEnSegundos,
    ) {
    }

    public function permitir(string $ip): bool
    {
        $clave = self::PREFIJO_CLAVE . $ip;
        apcu_add($clave, 0, $this->ventanaEnSegundos);
        $cantidad = apcu_inc($clave);

        return $cantidad === false || $cantidad <= $this->maximoPorVentana;
    }

    public function segundosDeEspera(): int
    {
        return $this->ventanaEnSegundos;
    }
}
