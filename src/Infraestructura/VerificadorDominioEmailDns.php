<?php

declare(strict_types=1);

namespace App\Infraestructura;

use App\Aplicacion\VerificadorDominioEmail;

final class VerificadorDominioEmailDns implements VerificadorDominioEmail
{
    public function puedeRecibirCorreo(string $dominio): bool
    {
        $registrosMx = $this->consultarSinRespuestaComoNull($dominio, DNS_MX);
        if ($registrosMx === null) {
            return true;
        }
        if ($registrosMx !== []) {
            return !$this->declaraQueNoRecibeCorreo($registrosMx);
        }
        return $this->tieneDireccion($dominio);
    }

    private function declaraQueNoRecibeCorreo(array $registrosMx): bool
    {
        return count($registrosMx) === 1 && $registrosMx[0]['target'] === '';
    }

    private function tieneDireccion(string $dominio): bool
    {
        foreach ([DNS_A, DNS_AAAA] as $tipo) {
            if ($this->consultarSinRespuestaComoNull($dominio, $tipo) !== []) {
                return true;
            }
        }
        return false;
    }

    private function consultarSinRespuestaComoNull(string $dominio, int $tipo): ?array
    {
        set_error_handler(static fn (): bool => true, E_WARNING);
        try {
            $registros = dns_get_record($dominio . '.', $tipo);
        } finally {
            restore_error_handler();
        }
        return $registros === false ? null : $registros;
    }
}
