<?php

declare(strict_types=1);

namespace Tests\Aplicacion\Dobles;

use App\Aplicacion\VerificadorDominioEmail;

final class VerificadorDominioEmailFijo implements VerificadorDominioEmail
{
    /** @var list<string> */
    public array $dominiosConsultados = [];

    public function __construct(private readonly bool $respuesta)
    {
    }

    public function puedeRecibirCorreo(string $dominio): bool
    {
        $this->dominiosConsultados[] = $dominio;
        return $this->respuesta;
    }
}
