<?php

declare(strict_types=1);

/**
 * Comprueba la conexión a la base de datos desde la consola.
 * Uso: docker compose exec app php bin/verificar-conexion.php
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Infraestructura\ConexionBaseDeDatos;

try {
    $conexion = ConexionBaseDeDatos::crearDesdeEntorno();

    $usuario = $conexion->query('SELECT CURRENT_USER()')->fetchColumn();
    $version = $conexion->query('SELECT VERSION()')->fetchColumn();
    $personas = $conexion->query('SELECT COUNT(*) FROM personas')->fetchColumn();

    echo "Conexión correcta\n";
    echo "  Usuario:            {$usuario}\n";
    echo "  Versión de MySQL:   {$version}\n";
    echo "  Personas guardadas: {$personas}\n";
    exit(0);
} catch (Throwable $error) {
    fwrite(STDERR, "No se pudo conectar: {$error->getMessage()}\n");
    exit(1);
}
