<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use App\Aplicacion\ServicioPersona;
use App\Http\ControladorPersonas;
use App\Http\Csrf;
use App\Http\IpDelCliente;
use App\Http\LimitadorDeEnvios;
use App\Http\RespuestaJson;
use App\Infraestructura\ConexionBaseDeDatos;
use App\Infraestructura\RepositorioPersonasMySql;
use App\Infraestructura\VerificadorDominioEmailDns;

const MAXIMO_ENVIOS_POR_MINUTO = 20;
const SEGUNDOS_POR_MINUTO = 60;

function atenderPeticion(): RespuestaJson
{
    $metodo = $_SERVER['REQUEST_METHOD'];
    $limitador = new LimitadorDeEnvios(MAXIMO_ENVIOS_POR_MINUTO, SEGUNDOS_POR_MINUTO);
    if ($metodo === 'POST' && !$limitador->permitir(IpDelCliente::desde($_SERVER))) {
        return new RespuestaJson(
            429,
            ['mensaje' => 'Hiciste muchos intentos seguidos. Esperá un minuto e intentá de nuevo.'],
            ['Retry-After' => (string) $limitador->segundosDeEspera()],
        );
    }
    if ($metodo === 'POST' && !Csrf::peticionTieneTokenValido()) {
        return new RespuestaJson(403, ['mensaje' => 'Tu sesión expiró. Recargá la página e intentá de nuevo.']);
    }

    $servicio = new ServicioPersona(
        new RepositorioPersonasMySql(ConexionBaseDeDatos::crearDesdeEntorno()),
        new VerificadorDominioEmailDns(),
    );
    return (new ControladorPersonas($servicio))->atender($metodo, $_POST, $_GET);
}

try {
    $respuesta = atenderPeticion();
} catch (Throwable $error) {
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
