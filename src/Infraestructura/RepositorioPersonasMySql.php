<?php

declare(strict_types=1);

namespace App\Infraestructura;

use App\Aplicacion\DatosDuplicados;
use App\Aplicacion\PersonaListada;
use App\Aplicacion\RepositorioPersonas;
use App\Dominio\Persona;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;
use RuntimeException;

final class RepositorioPersonasMySql implements RepositorioPersonas
{
    private const CODIGO_MYSQL_ENTRADA_DUPLICADA = 1062;

    private const INDICES_UNICOS = [
        'uq_personas_email' => 'email',
        'uq_personas_telefono' => 'telefono',
    ];

    public function __construct(private readonly PDO $conexion)
    {
    }

    public function contar(): int
    {
        return (int) $this->conexion->query('SELECT COUNT(*) FROM personas')->fetchColumn();
    }

    public function listar(int $limite, int $desplazamiento): array
    {
        $consulta = $this->conexion->prepare(
            'SELECT id, nombre, email, telefono, fecha_insertado FROM personas
             ORDER BY id DESC
             LIMIT :limite OFFSET :desplazamiento'
        );
        $consulta->bindValue('limite', $limite, PDO::PARAM_INT);
        $consulta->bindValue('desplazamiento', $desplazamiento, PDO::PARAM_INT);
        $consulta->execute();

        return array_map(
            static fn (array $fila): PersonaListada => new PersonaListada(
                (int) $fila['id'],
                $fila['nombre'],
                $fila['email'],
                $fila['telefono'],
                new DateTimeImmutable($fila['fecha_insertado'], new DateTimeZone('UTC')),
            ),
            $consulta->fetchAll(),
        );
    }

    public function camposYaRegistrados(Persona $persona): array
    {
        $consulta = $this->conexion->prepare(
            'SELECT email, telefono FROM personas
             WHERE email = :email OR telefono = :telefono
             LIMIT 2'
        );
        $consulta->execute(['email' => $persona->email, 'telefono' => $persona->telefono]);

        $campos = [];
        foreach ($consulta->fetchAll() as $fila) {
            if (strcasecmp($fila['email'], $persona->email) === 0) {
                $campos[] = 'email';
            }
            if ($persona->telefono !== null && $fila['telefono'] === $persona->telefono) {
                $campos[] = 'telefono';
            }
        }
        return array_values(array_unique($campos));
    }

    public function guardar(Persona $persona): Persona
    {
        try {
            $consulta = $this->conexion->prepare(
                'INSERT INTO personas (nombre, email, telefono) VALUES (:nombre, :email, :telefono)'
            );
            $consulta->execute([
                'nombre' => $persona->nombre,
                'email' => $persona->email,
                'telefono' => $persona->telefono,
            ]);
        } catch (PDOException $error) {
            $campo = $this->campoDuplicado($error);
            if ($campo === null) {
                throw $error;
            }
            throw DatosDuplicados::enCampos([$campo], $error);
        }

        return $this->buscarPorId((int) $this->conexion->lastInsertId());
    }

    private function buscarPorId(int $id): Persona
    {
        $consulta = $this->conexion->prepare(
            'SELECT id, nombre, email, telefono, fecha_insertado FROM personas WHERE id = :id'
        );
        $consulta->execute(['id' => $id]);
        $fila = $consulta->fetch();
        if ($fila === false) {
            throw new RuntimeException("No se encontró la persona recién guardada (id {$id}).");
        }

        return new Persona(
            $fila['nombre'],
            $fila['email'],
            $fila['telefono'],
            (int) $fila['id'],
            new DateTimeImmutable($fila['fecha_insertado'], new DateTimeZone('UTC')),
        );
    }

    private function campoDuplicado(PDOException $error): ?string
    {
        if (($error->errorInfo[1] ?? null) !== self::CODIGO_MYSQL_ENTRADA_DUPLICADA) {
            return null;
        }
        $mensaje = (string) ($error->errorInfo[2] ?? '');
        foreach (self::INDICES_UNICOS as $indice => $campo) {
            if (str_contains($mensaje, $indice)) {
                return $campo;
            }
        }
        return null;
    }
}
