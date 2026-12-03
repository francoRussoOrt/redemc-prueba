<?php

declare(strict_types=1);

namespace App\Http;

final class IpDelCliente
{
    private const RED_INTERNA = '100.64.0.0';
    private const BITS_DE_RED_INTERNA = 10;

    public static function desde(array $servidor): string
    {
        $ipDeLaConexion = (string) ($servidor['REMOTE_ADDR'] ?? '');
        $ipInformadaPorElProxy = $servidor['HTTP_X_REAL_IP'] ?? null;

        if (
            self::vieneDeLaRedInterna($ipDeLaConexion)
            && is_string($ipInformadaPorElProxy)
            && filter_var($ipInformadaPorElProxy, FILTER_VALIDATE_IP) !== false
        ) {
            return $ipInformadaPorElProxy;
        }

        return $ipDeLaConexion;
    }

    private static function vieneDeLaRedInterna(string $ip): bool
    {
        $ipComoNumero = ip2long($ip);
        if ($ipComoNumero === false) {
            return false;
        }
        $mascara = -1 << (32 - self::BITS_DE_RED_INTERNA);

        return ($ipComoNumero & $mascara) === (ip2long(self::RED_INTERNA) & $mascara);
    }
}
