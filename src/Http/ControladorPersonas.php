<?php

declare(strict_types=1);

namespace App\Http;

use App\Aplicacion\DatosDuplicados;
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

    public function atender(string $metodo, array $datos): RespuestaJson
    {
        if ($metodo !== 'POST') {
            return new RespuestaJson(405, ['mensaje' => 'Método no permitido.'], ['Allow' => 'POST']);
        }

        try {
            return $this->registrar($datos);
        } catch (ErrorDeCampos $error) {
            return new RespuestaJson(self::CODIGOS_HTTP[$error::class], ['errores' => $error->errores()]);
        }
    }

    private function registrar(array $datos): RespuestaJson
    {
        $this->rechazarDatosQueNoSonTexto($datos);

        $persona = $this->servicio->registrar(
            $datos['nombre'] ?? '',
            $datos['email'] ?? '',
            $datos['telefono'] ?? null,
        );

        return new RespuestaJson(201, ['persona' => $this->convertirEnArray($persona)]);
    }

    // PHP convierte "nombre[]=x" en un array: sin este control, llegaría al servicio
    // y un error de quien envía los datos se respondería como error interno.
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

    private function convertirEnArray(Persona $persona): array
    {
        return [
            'id' => $persona->id,
            'nombre' => $persona->nombre,
            'email' => $persona->email,
            'telefono' => $persona->telefono,
            'fechaInsertado' => $persona->fechaInsertado?->format(DATE_ATOM),
        ];
    }
}
