<?php

declare(strict_types=1);

namespace App\Infraestructura;

use PDO;
use RuntimeException;

final class ConexionBaseDeDatos
{
    private const PUERTO_POR_DEFECTO = 3306;

    public static function crearDesdeEntorno(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            self::variableObligatoria('DB_HOST'),
            self::puerto(),
            self::variableObligatoria('DB_NAME'),
        );

        $conexion = new PDO($dsn, self::variableObligatoria('DB_USER'), self::variableObligatoria('DB_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Local corre en hora de Uruguay y Railway en UTC: se fija UTC para que las fechas sean coherentes (D14).
        $conexion->exec("SET time_zone = '+00:00'");

        return $conexion;
    }

    private static function puerto(): int
    {
        $puerto = getenv('DB_PORT');
        if ($puerto === false || $puerto === '') {
            return self::PUERTO_POR_DEFECTO;
        }
        if (!ctype_digit($puerto)) {
            throw new RuntimeException('La variable de entorno DB_PORT debe ser un número.');
        }
        return (int) $puerto;
    }

    private static function variableObligatoria(string $nombre): string
    {
        $valor = getenv($nombre);
        if ($valor === false || $valor === '') {
            // Solo el nombre: el valor puede ser una contraseña y el mensaje termina en los logs.
            throw new RuntimeException("Falta la variable de entorno {$nombre}.");
        }
        return $valor;
    }
}
