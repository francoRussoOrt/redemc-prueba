<?php

declare(strict_types=1);

namespace App\Aplicacion;

use App\Dominio\DatosInvalidos;
use App\Dominio\Persona;

final class ServicioPersona
{
    private const MENSAJE_DOMINIO_SIN_CORREO = 'El dominio de este email no recibe correos. Revisá que esté bien escrito.';

    public function __construct(
        private readonly RepositorioPersonas $repositorio,
        private readonly VerificadorDominioEmail $verificadorDominio,
    ) {
    }

    /**
     * @throws DatosInvalidos
     * @throws DatosDuplicados
     */
    public function registrar(string $nombre, string $email, ?string $telefono): Persona
    {
        $persona = new Persona($nombre, $email, $telefono);

        $this->verificarDominioDelEmail($persona);
        $this->verificarQueNoEsteRegistrada($persona);

        return $this->repositorio->guardar($persona);
    }

    private function verificarDominioDelEmail(Persona $persona): void
    {
        if (!$this->verificadorDominio->puedeRecibirCorreo($persona->dominioDelEmail())) {
            throw new DatosInvalidos(['email' => self::MENSAJE_DOMINIO_SIN_CORREO]);
        }
    }

    // Esta consulta solo permite informar email y teléfono duplicados a la vez: ante dos altas
    // simultáneas, la garantía son los índices únicos de la base (ver RepositorioPersonasMySql).
    private function verificarQueNoEsteRegistrada(Persona $persona): void
    {
        $camposRegistrados = $this->repositorio->camposYaRegistrados($persona);
        if ($camposRegistrados !== []) {
            throw DatosDuplicados::enCampos($camposRegistrados);
        }
    }
}
