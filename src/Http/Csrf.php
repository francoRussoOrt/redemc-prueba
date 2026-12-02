<?php

declare(strict_types=1);

namespace App\Http;

final class Csrf
{
    private const CLAVE_EN_SESION = 'csrf_token';
    private const CABECERA = 'HTTP_X_CSRF_TOKEN';

    public static function iniciarSesion(): void
    {
        // Modo estricto: la sesión no acepta identificadores inventados por quien la pide.
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => self::conexionSegura(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }

    public static function token(): string
    {
        if (!isset($_SESSION[self::CLAVE_EN_SESION])) {
            $_SESSION[self::CLAVE_EN_SESION] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CLAVE_EN_SESION];
    }

    public static function esValido(?string $tokenRecibido): bool
    {
        $tokenEsperado = $_SESSION[self::CLAVE_EN_SESION] ?? null;
        // hash_equals compara en tiempo constante: el tiempo de respuesta no revela cuántos caracteres coinciden.
        return is_string($tokenEsperado)
            && $tokenRecibido !== null
            && hash_equals($tokenEsperado, $tokenRecibido);
    }

    public static function peticionTieneTokenValido(): bool
    {
        self::iniciarSesion();
        $valido = self::esValido($_SERVER[self::CABECERA] ?? null);
        session_write_close();
        return $valido;
    }

    // Railway atiende el HTTPS en su proxy y reenvía la petición por HTTP, avisándolo en esta cabecera.
    private static function conexionSegura(): bool
    {
        return ($_SERVER['HTTPS'] ?? '') === 'on'
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }
}
