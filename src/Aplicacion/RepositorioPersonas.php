<?php

declare(strict_types=1);

namespace App\Aplicacion;

use App\Dominio\Persona;

interface RepositorioPersonas
{
    public function camposYaRegistrados(Persona $persona): array;

    public function guardar(Persona $persona): PersonaRegistrada;

    public function contar(): int;

    public function listar(int $limite, int $desplazamiento): array;
}
