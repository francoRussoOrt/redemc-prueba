<?php

declare(strict_types=1);

namespace App\Http;

use App\Aplicacion\DatosDuplicados;
use App\Aplicacion\PersonaListada;
use App\Aplicacion\ServicioPersona;
use App\Dominio\DatosInvalidos;
use App\Dominio\ErrorDeCampos;
use App\Dominio\Persona;

final class ControladorPersonas
{
    private const CODIGOS_HTTP = [
        DatosInvalidos::class => 422,
        DatosDuplicados::class => 409,
    ];

    private const CAMPOS = ['nombre', 'email', 'telefono'];

    public function __construct(private readonly ServicioPersona $servicio)
    {
    }

    public function atender(string $metodo, array $datos, array $consulta = []): RespuestaJson
    {
        return match ($metodo) {
            'GET' => $this->listar($consulta),
            'POST' => $this->registrar($datos),
            default => new RespuestaJson(405, ['mensaje' => 'Método no permitido.'], ['Allow' => 'GET, POST']),
        };
    }

    private function listar(array $consulta): RespuestaJson
    {
        $pagina = $this->paginaPedida($consulta);
        if ($pagina === null) {
            return new RespuestaJson(400, ['mensaje' => 'El número de página no es válido.']);
        }

        $resultado = $this->servicio->listar($pagina);

        return new RespuestaJson(200, [
            'personas' => array_map($this->personaListadaComoArray(...), $resultado->personas),
            'pagina' => $resultado->pagina,
            'totalPaginas' => $resultado->totalPaginas,
            'total' => $resultado->total,
        ]);
    }

    private function paginaPedida(array $consulta): ?int
    {
        $valor = $consulta['pagina'] ?? '1';
        if (!is_string($valor)) {
            return null;
        }
        $pagina = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $pagina === false ? null : $pagina;
    }

    private function registrar(array $datos): RespuestaJson
    {
        try {
            $this->rechazarDatosQueNoSonTexto($datos);
            $persona = $this->servicio->registrar(
                $datos['nombre'] ?? '',
                $datos['email'] ?? '',
                $datos['telefono'] ?? null,
            );
        } catch (ErrorDeCampos $error) {
            return new RespuestaJson(self::CODIGOS_HTTP[$error::class], ['errores' => $error->errores()]);
        }

        return new RespuestaJson(201, ['persona' => $this->personaGuardadaComoArray($persona)]);
    }

    private function rechazarDatosQueNoSonTexto(array $datos): void
    {
        $errores = [];
        foreach (self::CAMPOS as $campo) {
            if (isset($datos[$campo]) && !is_string($datos[$campo])) {
                $errores[$campo] = 'El dato enviado debe ser un texto.';
            }
        }
        if ($errores !== []) {
            throw new DatosInvalidos($errores);
        }
    }

    private function personaGuardadaComoArray(Persona $persona): array
    {
        return [
            'id' => $persona->id,
            'nombre' => $persona->nombre,
            'email' => $persona->email,
            'telefono' => $persona->telefono,
            'fechaInsertado' => $persona->fechaInsertado?->format(DATE_ATOM),
        ];
    }

    private function personaListadaComoArray(PersonaListada $persona): array
    {
        return [
            'id' => $persona->id,
            'nombre' => $persona->nombre,
            'email' => $persona->email,
            'telefono' => $persona->telefono,
            'fechaInsertado' => $persona->fechaInsertado->format(DATE_ATOM),
        ];
    }
}
