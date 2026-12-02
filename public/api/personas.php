<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use App\Aplicacion\ServicioPersona;
use App\Http\ControladorPersonas;
use App\Http\RespuestaJson;
use App\Infraestructura\ConexionBaseDeDatos;
use App\Infraestructura\RepositorioPersonasMySql;
use App\Infraestructura\VerificadorDominioEmailDns;

try {
    $servicio = new ServicioPersona(
        new RepositorioPersonasMySql(ConexionBaseDeDatos::crearDesdeEntorno()),
        new VerificadorDominioEmailDns(),
    );
    $respuesta = (new ControladorPersonas($servicio))->atender($_SERVER['REQUEST_METHOD'], $_POST);
} catch (Throwable $error) {
    // No se registra el mensaje: los errores de MySQL pueden incluir datos de la persona.
    error_log(sprintf(
        'Error inesperado: %s [%s] en %s:%d',
        $error::class,
        $error->getCode(),
        $error->getFile(),
        $error->getLine(),
    ));
    $respuesta = new RespuestaJson(500, ['mensaje' => 'Ocurrió un error inesperado. Intentá de nuevo en unos minutos.']);
}

$respuesta->enviar();
