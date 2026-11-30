<?php

declare(strict_types=1);

namespace Tests\Dominio;

use App\Dominio\DatosInvalidos;
use App\Dominio\Persona;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PersonaTest extends TestCase
{
    private const NOMBRE_VALIDO = 'Ana Pérez';
    private const EMAIL_VALIDO = 'ana@mail.com';

    private const NOMBRE_OBLIGATORIO = 'El nombre es obligatorio.';
    private const NOMBRE_FORMATO = 'El nombre solo puede contener letras y espacios.';
    private const EMAIL_OBLIGATORIO = 'El email es obligatorio.';
    private const EMAIL_FORMATO = 'Ingresá un email válido (por ejemplo: nombre@dominio.com).';
    private const TELEFONO_FORMATO = 'El teléfono debe tener 9 dígitos y empezar con 09, sin espacios, guiones ni +598 (ej.: 097680102).';

    #[Test]
    #[DataProvider('nombresValidos')]
    public function aceptaNombresConLetrasYEspacios(string $nombre): void
    {
        $persona = new Persona($nombre, self::EMAIL_VALIDO, null);

        $this->assertSame($nombre, $persona->nombre);
    }

    /** @return array<string, array{string}> */
    public static function nombresValidos(): array
    {
        return [
            'simple' => ['Ana'],
            'compuesto' => ['María José'],
            'con tildes y ñ' => ['Ñandú Núñez'],
            'con diéresis' => ['Martín Güemes'],
            'con otros acentos (D3)' => ['François Müller'],
        ];
    }

    #[Test]
    #[DataProvider('nombresInvalidos')]
    public function rechazaNombresInvalidos(string $nombre, string $mensajeEsperado): void
    {
        $error = $this->errorDelCampo('nombre', fn () => new Persona($nombre, self::EMAIL_VALIDO, null));

        $this->assertSame($mensajeEsperado, $error);
    }

    /** @return array<string, array{string, string}> */
    public static function nombresInvalidos(): array
    {
        return [
            'vacío' => ['', self::NOMBRE_OBLIGATORIO],
            'solo espacios' => ['    ', self::NOMBRE_OBLIGATORIO],
            'con números' => ['Juan2', self::NOMBRE_FORMATO],
            'con guion' => ['Ana-María', self::NOMBRE_FORMATO],
            'con apóstrofo' => ["O'Brien", self::NOMBRE_FORMATO],
            'con etiquetas HTML' => ['<script>', self::NOMBRE_FORMATO],
            'con salto de línea' => ["Ana\nPérez", self::NOMBRE_FORMATO],
            'otro alfabeto' => ['Αλέξης', self::NOMBRE_FORMATO],
            'signo de multiplicar' => ['Ana × Juan', self::NOMBRE_FORMATO],
            'más de 100 caracteres' => [str_repeat('a', 101), 'El nombre no puede superar los 100 caracteres.'],
        ];
    }

    #[Test]
    public function limpiaLosEspaciosSobrantesDelNombre(): void
    {
        $persona = new Persona('  Ana    María  ', self::EMAIL_VALIDO, null);

        $this->assertSame('Ana María', $persona->nombre);
    }

    #[Test]
    #[DataProvider('emailsValidos')]
    public function aceptaEmailsConFormatoValido(string $email): void
    {
        $persona = new Persona(self::NOMBRE_VALIDO, $email, null);

        $this->assertSame($email, $persona->email);
    }

    /** @return array<string, array{string}> */
    public static function emailsValidos(): array
    {
        return [
            'simple' => ['ana@mail.com'],
            'con punto y subdominio' => ['ana.perez@mail.com.uy'],
            'con signo más' => ['ana+test@sub.dominio.com'],
            'con guion bajo y porcentaje' => ['x_y%z@d-1.io'],
        ];
    }

    #[Test]
    public function guardaElEmailSinEspaciosYEnMinusculas(): void
    {
        $persona = new Persona(self::NOMBRE_VALIDO, '  Ana.Perez@Mail.COM ', null);

        $this->assertSame('ana.perez@mail.com', $persona->email);
    }

    #[Test]
    #[DataProvider('emailsInvalidos')]
    public function rechazaEmailsInvalidos(string $email, string $mensajeEsperado): void
    {
        $error = $this->errorDelCampo('email', fn () => new Persona(self::NOMBRE_VALIDO, $email, null));

        $this->assertSame($mensajeEsperado, $error);
    }

    /** @return array<string, array{string, string}> */
    public static function emailsInvalidos(): array
    {
        return [
            'vacío' => ['', self::EMAIL_OBLIGATORIO],
            'solo espacios' => ['   ', self::EMAIL_OBLIGATORIO],
            'sin arroba' => ['ana', self::EMAIL_FORMATO],
            'sin dominio' => ['ana@', self::EMAIL_FORMATO],
            'sin casilla' => ['@mail.com', self::EMAIL_FORMATO],
            'sin extensión' => ['ana@mail', self::EMAIL_FORMATO],
            'doble arroba' => ['ana@@mail.com', self::EMAIL_FORMATO],
            'punto al inicio' => ['.ana@mail.com', self::EMAIL_FORMATO],
            'punto antes de la arroba' => ['ana.@mail.com', self::EMAIL_FORMATO],
            'puntos seguidos' => ['an..a@mail.com', self::EMAIL_FORMATO],
            'dominio que empieza con guion' => ['ana@-mail.com', self::EMAIL_FORMATO],
            'extensión de una letra' => ['ana@mail.c', self::EMAIL_FORMATO],
            'extensión con números' => ['ana@mail.c0m', self::EMAIL_FORMATO],
            'con espacio interno' => ['ana perez@mail.com', self::EMAIL_FORMATO],
            'con ñ' => ['ñandu@mail.com', self::EMAIL_FORMATO],
            'con salto de línea' => ["ana\n@mail.com", self::EMAIL_FORMATO],
            'casilla de más de 64 caracteres' => [str_repeat('a', 65) . '@mail.com', self::EMAIL_FORMATO],
            'más de 254 caracteres' => [str_repeat('a', 64) . '@' . str_repeat('b', 190) . '.com', 'El email no puede superar los 254 caracteres.'],
        ];
    }

    #[Test]
    #[DataProvider('telefonosValidos')]
    public function aceptaCelularesUruguayosOTelefonoVacio(?string $telefono, ?string $telefonoGuardado): void
    {
        $persona = new Persona(self::NOMBRE_VALIDO, self::EMAIL_VALIDO, $telefono);

        $this->assertSame($telefonoGuardado, $persona->telefono);
    }

    /** @return array<string, array{?string, ?string}> */
    public static function telefonosValidos(): array
    {
        return [
            'sin teléfono' => [null, null],
            'vacío se guarda como null' => ['', null],
            'celular del ejemplo' => ['097680102', '097680102'],
            'otro celular' => ['091234567', '091234567'],
        ];
    }

    #[Test]
    #[DataProvider('telefonosInvalidos')]
    public function rechazaTelefonosFueraDelFormato(string $telefono): void
    {
        $error = $this->errorDelCampo('telefono', fn () => new Persona(self::NOMBRE_VALIDO, self::EMAIL_VALIDO, $telefono));

        $this->assertSame(self::TELEFONO_FORMATO, $error);
    }

    /** @return array<string, array{string}> */
    public static function telefonosInvalidos(): array
    {
        return [
            'solo un espacio' => [' '],
            'ocho dígitos' => ['97680102'],
            'diez dígitos' => ['0976801020'],
            'con espacios' => ['097 680 102'],
            'con guiones' => ['097-680-102'],
            'con +598' => ['+59897680102'],
            'con 598 sin signo' => ['59897680102'],
            'no empieza con 09' => ['087680102'],
            'con una letra' => ['09768010a'],
            'con salto de línea final' => ["097680102\n"],
            'con dígitos que no son ASCII' => ['０９７６８０１０２'],
        ];
    }

    #[Test]
    public function informaLosErroresDeTodosLosCamposALaVez(): void
    {
        try {
            new Persona('', 'mal', '123');
            $this->fail('Se esperaba DatosInvalidos.');
        } catch (DatosInvalidos $error) {
            $this->assertSame(['nombre', 'email', 'telefono'], array_keys($error->errores()));
        }
    }

    #[Test]
    public function obtieneElDominioDelEmail(): void
    {
        $persona = new Persona(self::NOMBRE_VALIDO, 'ana@mail.com.uy', null);

        $this->assertSame('mail.com.uy', $persona->dominioDelEmail());
    }

    private function errorDelCampo(string $campo, callable $crearPersona): string
    {
        try {
            $crearPersona();
        } catch (DatosInvalidos $error) {
            $errores = $error->errores();
            $this->assertArrayHasKey($campo, $errores);
            return $errores[$campo];
        }
        $this->fail("Se esperaba un error en el campo {$campo}.");
    }
}
