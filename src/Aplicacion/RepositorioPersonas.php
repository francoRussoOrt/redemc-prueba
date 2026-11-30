<?php

declare(strict_types=1);

namespace App\Aplicacion;

use App\Dominio\Persona;

interface RepositorioPersonas
{
    /** @return list<string> subconjunto de ['email', 'telefono'] */
    public function camposYaRegistrados(Persona $persona): array;

    /**
     * Devuelve la persona con el id y la fecha de inserción asignados por el almacenamiento.
     *
     * @throws DatosDuplicados si otra alta con los mismos datos se guardó primero
     */
    public function guardar(Persona $persona): Persona;
}
