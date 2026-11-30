<?php

declare(strict_types=1);

namespace App\Aplicacion;

interface VerificadorDominioEmail
{
    /** Si la consulta falla, debe devolver true: no se bloquea a nadie por una falla ajena (D5). */
    public function puedeRecibirCorreo(string $dominio): bool;
}
