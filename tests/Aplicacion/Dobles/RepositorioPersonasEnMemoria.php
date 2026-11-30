<?php

declare(strict_types=1);

namespace Tests\Aplicacion\Dobles;

use App\Aplicacion\RepositorioPersonas;
use App\Dominio\Persona;
use DateTimeImmutable;
use DateTimeZone;

final class RepositorioPersonasEnMemoria implements RepositorioPersonas
{
    /** @var list<Persona> */
    private array $personas = [];

    public function camposYaRegistrados(Persona $persona): array
    {
        $campos = [];
        foreach ($this->personas as $registrada) {
            if (strcasecmp($registrada->email, $persona->email) === 0) {
                $campos[] = 'email';
            }
            if ($persona->telefono !== null && $registrada->telefono === $persona->telefono) {
                $campos[] = 'telefono';
            }
        }
        return array_values(array_unique($campos));
    }

    public function guardar(Persona $persona): Persona
    {
        $guardada = new Persona(
            $persona->nombre,
            $persona->email,
            $persona->telefono,
            count($this->personas) + 1,
            new DateTimeImmutable('now', new DateTimeZone('UTC')),
        );
        $this->personas[] = $guardada;
        return $guardada;
    }

    public function cantidad(): int
    {
        return count($this->personas);
    }
}
