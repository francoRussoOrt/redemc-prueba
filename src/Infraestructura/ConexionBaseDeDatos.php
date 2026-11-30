<?php

declare(strict_types=1);

namespace App\Infraestructura;

use PDO;
use RuntimeException;

/** Crea la conexión a MySQL con los datos de las variables de entorno DB_*. */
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

        return new PDO($dsn, self::variableObligatoria('DB_USER'), self::variableObligatoria('DB_PASSWORD'), [
            // Los errores de la base se lanzan como excepciones en vez de fallar en silencio.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Consultas preparadas reales: MySQL recibe la consulta y los valores por separado.
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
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

    /** El mensaje de error nombra la variable que falta, nunca su valor. */
    private static function variableObligatoria(string $nombre): string
    {
        $valor = getenv($nombre);
        if ($valor === false || $valor === '') {
            throw new RuntimeException("Falta la variable de entorno {$nombre}.");
        }
        return $valor;
    }
}
