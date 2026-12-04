<?php

declare(strict_types=1);

namespace App\Aplicacion;

use DateTimeImmutable;

final class PersonaRegistrada
{
    public function __construct(
        public readonly int $id,
        public readonly string $nombre,
        public readonly string $email,
        public readonly ?string $telefono,
        public readonly DateTimeImmutable $fechaInsertado,
    ) {
    }
}
