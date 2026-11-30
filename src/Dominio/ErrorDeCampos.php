<?php

declare(strict_types=1);

namespace App\Dominio;

use DomainException;
use Throwable;

abstract class ErrorDeCampos extends DomainException
{
    public function __construct(private readonly array $errores, ?Throwable $previa = null)
    {
        parent::__construct('Datos rechazados en: ' . implode(', ', array_keys($errores)), 0, $previa);
    }

    public function errores(): array
    {
        return $this->errores;
    }
}
