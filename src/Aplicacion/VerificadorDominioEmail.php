<?php

declare(strict_types=1);

namespace App\Aplicacion;

interface VerificadorDominioEmail
{
    public function puedeRecibirCorreo(string $dominio): bool;
}
