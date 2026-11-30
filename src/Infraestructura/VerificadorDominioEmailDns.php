<?php

declare(strict_types=1);

namespace App\Infraestructura;

use App\Aplicacion\VerificadorDominioEmail;

final class VerificadorDominioEmailDns implements VerificadorDominioEmail
{
    // Según el estándar de correo (RFC 5321), un dominio sin registro MX recibe correo
    // en su dirección A o AAAA: por eso no alcanza con consultar solo MX.
    private const TIPOS_DE_REGISTRO = [DNS_MX, DNS_A, DNS_AAAA];

    public function puedeRecibirCorreo(string $dominio): bool
    {
        foreach (self::TIPOS_DE_REGISTRO as $tipo) {
            $registros = $this->consultarSinRespuestaComoNull($dominio, $tipo);
            if ($registros === null) {
                return true;
            }
            if ($registros !== []) {
                return true;
            }
        }
        return false;
    }

    /** @return array<mixed>|null [] si el dominio no tiene registros de ese tipo; null si el DNS no respondió */
    private function consultarSinRespuestaComoNull(string $dominio, int $tipo): ?array
    {
        // El punto final marca el nombre como completo: sin él, el sistema puede agregarle
        // dominios locales y encontrar registros que no son del dominio real.
        // dns_get_record informa sus fallas con un warning, no con una excepción: se captura acá.
        set_error_handler(static fn (): bool => true, E_WARNING);
        try {
            $registros = dns_get_record($dominio . '.', $tipo);
        } finally {
            restore_error_handler();
        }
        return $registros === false ? null : $registros;
    }
}
