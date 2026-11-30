<?php

declare(strict_types=1);

namespace App\Dominio;

use DateTimeImmutable;

final class Persona
{
    public const NOMBRE_LONGITUD_MAXIMA = 100;
    public const EMAIL_LONGITUD_MAXIMA = 254;
    private const EMAIL_PARTE_LOCAL_MAXIMA = 64;

    // En las tres regex, el modificador D impide que "$" acepte un salto de línea final:
    // sin él, "097680102\n" pasaría como celular válido.
    // Los huecos en los rangos del nombre excluyen los signos × (D7) y ÷ (F7).
    private const REGEX_NOMBRE_LETRAS_LATINAS = '/^[A-Za-z\x{00C0}-\x{00D6}\x{00D8}-\x{00F6}\x{00F8}-\x{024F} ]+$/uD';
    private const REGEX_EMAIL = '/^[A-Za-z0-9_%+-]+(?:\.[A-Za-z0-9_%+-]+)*'
        . '@(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+[A-Za-z]{2,63}$/D';
    private const REGEX_CELULAR_URUGUAYO = '/^09[0-9]{7}$/D';

    public readonly string $nombre;
    public readonly string $email;
    public readonly ?string $telefono;

    /** @throws DatosInvalidos */
    public function __construct(
        string $nombre,
        string $email,
        ?string $telefono,
        public readonly ?int $id = null,
        public readonly ?DateTimeImmutable $fechaInsertado = null,
    ) {
        $nombre = self::limpiarNombre($nombre);
        $email = self::limpiarEmail($email);
        $telefono = $telefono === '' ? null : $telefono;

        $errores = array_filter([
            'nombre' => self::errorDeNombre($nombre),
            'email' => self::errorDeEmail($email),
            'telefono' => self::errorDeTelefono($telefono),
        ]);
        if ($errores !== []) {
            throw new DatosInvalidos($errores);
        }

        $this->nombre = $nombre;
        $this->email = $email;
        $this->telefono = $telefono;
    }

    public function dominioDelEmail(): string
    {
        return substr($this->email, strrpos($this->email, '@') + 1);
    }

    private static function limpiarNombre(string $nombre): string
    {
        return preg_replace('/ {2,}/', ' ', trim($nombre)) ?? $nombre;
    }

    private static function limpiarEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private static function errorDeNombre(string $nombre): ?string
    {
        if ($nombre === '') {
            return 'El nombre es obligatorio.';
        }
        if (mb_strlen($nombre, 'UTF-8') > self::NOMBRE_LONGITUD_MAXIMA) {
            return 'El nombre no puede superar los ' . self::NOMBRE_LONGITUD_MAXIMA . ' caracteres.';
        }
        if (preg_match(self::REGEX_NOMBRE_LETRAS_LATINAS, $nombre) !== 1) {
            return 'El nombre solo puede contener letras y espacios.';
        }
        return null;
    }

    private static function errorDeEmail(string $email): ?string
    {
        if ($email === '') {
            return 'El email es obligatorio.';
        }
        if (strlen($email) > self::EMAIL_LONGITUD_MAXIMA) {
            return 'El email no puede superar los ' . self::EMAIL_LONGITUD_MAXIMA . ' caracteres.';
        }
        $parteLocal = strstr($email, '@', true);
        $parteLocalValida = $parteLocal !== false && strlen($parteLocal) <= self::EMAIL_PARTE_LOCAL_MAXIMA;
        if (!$parteLocalValida || preg_match(self::REGEX_EMAIL, $email) !== 1) {
            return 'Ingresá un email válido (por ejemplo: nombre@dominio.com).';
        }
        return null;
    }

    private static function errorDeTelefono(?string $telefono): ?string
    {
        if ($telefono === null || preg_match(self::REGEX_CELULAR_URUGUAYO, $telefono) === 1) {
            return null;
        }
        return 'El teléfono debe tener 9 dígitos y empezar con 09, sin espacios, guiones ni +598 (ej.: 097680102).';
    }
}
