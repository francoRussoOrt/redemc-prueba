<?php

declare(strict_types=1);

namespace App\Aplicacion;

use App\Dominio\DatosInvalidos;
use App\Dominio\Persona;

final class ServicioPersona
{
    public const PERSONAS_POR_PAGINA = 8;

    private const MENSAJE_DOMINIO_SIN_CORREO = 'El dominio de este email no recibe correos. Revisá que esté bien escrito.';

    public function __construct(
        private readonly RepositorioPersonas $repositorio,
        private readonly VerificadorDominioEmail $verificadorDominio,
    ) {
    }

    public function registrar(string $nombre, string $email, ?string $telefono): PersonaRegistrada
    {
        $persona = new Persona($nombre, $email, $telefono);

        $this->verificarDominioDelEmail($persona);
        $this->verificarQueNoEsteRegistrada($persona);

        return $this->repositorio->guardar($persona);
    }

    public function listar(int $paginaPedida): PaginaDePersonas
    {
        $total = $this->repositorio->contar();
        $totalPaginas = max(1, (int) ceil($total / self::PERSONAS_POR_PAGINA));
        $pagina = min(max(1, $paginaPedida), $totalPaginas);

        $personas = $this->repositorio->listar(
            self::PERSONAS_POR_PAGINA,
            ($pagina - 1) * self::PERSONAS_POR_PAGINA,
        );

        return new PaginaDePersonas($personas, $pagina, $totalPaginas, $total);
    }

    private function verificarDominioDelEmail(Persona $persona): void
    {
        if (!$this->verificadorDominio->puedeRecibirCorreo($persona->dominioDelEmail())) {
            throw new DatosInvalidos(['email' => self::MENSAJE_DOMINIO_SIN_CORREO]);
        }
    }

    private function verificarQueNoEsteRegistrada(Persona $persona): void
    {
        $camposRegistrados = $this->repositorio->camposYaRegistrados($persona);
        if ($camposRegistrados !== []) {
            throw DatosDuplicados::enCampos($camposRegistrados);
        }
    }
}
