<?php

declare(strict_types=1);

namespace App\Aplicacion;

final class PaginaDePersonas
{
    public function __construct(
        public readonly array $personas,
        public readonly int $pagina,
        public readonly int $totalPaginas,
        public readonly int $total,
    ) {
    }
}
