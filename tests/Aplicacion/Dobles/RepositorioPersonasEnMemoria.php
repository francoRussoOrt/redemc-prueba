<?php

declare(strict_types=1);

namespace Tests\Aplicacion\Dobles;

use App\Aplicacion\PersonaRegistrada;
use App\Aplicacion\RepositorioPersonas;
use App\Dominio\Persona;
use DateTimeImmutable;
use DateTimeZone;

final class RepositorioPersonasEnMemoria implements RepositorioPersonas
{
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

    public function guardar(Persona $persona): PersonaRegistrada
    {
        $registrada = new PersonaRegistrada(
            count($this->personas) + 1,
            $persona->nombre,
            $persona->email,
            $persona->telefono,
            new DateTimeImmutable('now', new DateTimeZone('UTC')),
        );
        $this->personas[] = $registrada;
        return $registrada;
    }

    public function contar(): int
    {
        return count($this->personas);
    }

    public function listar(int $limite, int $desplazamiento): array
    {
        return array_slice(array_reverse($this->personas), $desplazamiento, $limite);
    }

    public function cantidad(): int
    {
        return count($this->personas);
    }
}
