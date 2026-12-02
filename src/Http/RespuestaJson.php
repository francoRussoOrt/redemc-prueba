<?php

declare(strict_types=1);

namespace App\Http;

final class RespuestaJson
{
    public function __construct(
        public readonly int $codigo,
        public readonly array $contenido,
        public readonly array $cabeceras = [],
    ) {
    }

    public function enviar(): void
    {
        $json = json_encode($this->contenido, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        http_response_code($this->codigo);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        // Las respuestas pueden incluir datos personales: no deben quedar guardadas en cachés.
        header('Cache-Control: no-store');
        foreach ($this->cabeceras as $nombre => $valor) {
            header("{$nombre}: {$valor}");
        }

        echo $json;
    }
}
