<?php

declare(strict_types=1);

namespace App\Aplicacion;

use App\Dominio\ErrorDeCampos;
use Throwable;

final class DatosDuplicados extends ErrorDeCampos
{
    private const MENSAJE = 'Este dato ya está registrado.';

    /** @param list<string> $campos */
    public static function enCampos(array $campos, ?Throwable $previa = null): self
    {
        return new self(array_fill_keys($campos, self::MENSAJE), $previa);
    }
}
