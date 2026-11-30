<?php

declare(strict_types=1);

namespace App\Dominio;

use DomainException;
use Throwable;

abstract class ErrorDeCampos extends DomainException
{
    /** @param array<string, string> $errores campo => mensaje */
    public function __construct(private readonly array $errores, ?Throwable $previa = null)
    {
        parent::__construct('Datos rechazados en: ' . implode(', ', array_keys($errores)), 0, $previa);
    }

    /** @return array<string, string> campo => mensaje */
    public function errores(): array
    {
        return $this->errores;
    }
}
