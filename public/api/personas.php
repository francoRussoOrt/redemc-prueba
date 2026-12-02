<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use App\Aplicacion\ServicioPersona;
use App\Http\ControladorPersonas;
use App\Http\Csrf;
use App\Http\RespuestaJson;
use App\Infraestructura\ConexionBaseDeDatos;
use App\Infraestructura\RepositorioPersonasMySql;
use App\Infraestructura\VerificadorDominioEmailDns;

function atenderPeticion(): RespuestaJson
{
    $metodo = $_SERVER['REQUEST_METHOD'];
    if ($metodo === 'POST' && !Csrf::peticionTieneTokenValido()) {
        return new RespuestaJson(403, ['mensaje' => 'Tu sesión expiró. Recargá la página e intentá de nuevo.']);
    }

    $servicio = new ServicioPersona(
        new RepositorioPersonasMySql(ConexionBaseDeDatos::crearDesdeEntorno()),
        new VerificadorDominioEmailDns(),
    );
    return (new ControladorPersonas($servicio))->atender($metodo, $_POST);
}

try {
    $respuesta = atenderPeticion();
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
