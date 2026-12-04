<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Dominio\Persona;
use App\Http\Csrf;

Csrf::iniciarSesion();
$tokenCsrf = Csrf::token();
session_write_close();

$escapar = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= $escapar($tokenCsrf) ?>">
    <title>Registro de personas</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body>
<header class="franja">
    <div class="container-xl franja__contenido">
        <h1 class="franja__titulo">Registro de personas</h1>
        <p class="franja__subtitulo">Prueba técnica para RedEMC · Franco Russomanno</p>
    </div>
</header>

<main class="container-xl py-4 py-lg-5">
    <div class="row g-4 align-items-start">
        <div class="col-12 col-lg-4">
            <section class="tarjeta" aria-labelledby="titulo-formulario">
                <h2 id="titulo-formulario" class="tarjeta__titulo">Nueva persona</h2>
                <p class="tarjeta__ayuda">Los campos marcados con * son obligatorios.</p>

                <div id="aviso-formulario" class="aviso" role="status" aria-live="polite"></div>

                <form id="formulario-persona" method="post" novalidate>
                    <div class="mb-3">
                        <label for="campo-nombre" class="form-label campo__etiqueta">Nombre *</label>
                        <input id="campo-nombre" name="nombre" type="text" class="form-control campo__control"
                               autocomplete="name" maxlength="<?= Persona::NOMBRE_LONGITUD_MAXIMA ?>"
                               placeholder="Ana Pérez" required aria-describedby="error-nombre">
                        <div id="error-nombre" class="invalid-feedback"></div>
                    </div>

                    <div class="mb-3">
                        <label for="campo-email" class="form-label campo__etiqueta">Email *</label>
                        <input id="campo-email" name="email" type="email" class="form-control campo__control"
                               autocomplete="email" inputmode="email" spellcheck="false"
                               maxlength="<?= Persona::EMAIL_LONGITUD_MAXIMA ?>"
                               placeholder="nombre@dominio.com" required aria-describedby="error-email">
                        <div id="error-email" class="invalid-feedback"></div>
                    </div>

                    <div class="mb-3">
                        <label for="campo-telefono" class="form-label campo__etiqueta">
                            Teléfono <span class="campo__opcional">(opcional)</span>
                        </label>
                        <input id="campo-telefono" name="telefono" type="tel" class="form-control campo__control"
                               autocomplete="tel-national" inputmode="numeric" placeholder="097680102"
                               aria-describedby="ayuda-telefono error-telefono">
                        <div id="ayuda-telefono" class="form-text">Celular de 9 dígitos que empieza con 09.</div>
                        <div id="error-telefono" class="invalid-feedback"></div>
                    </div>

                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-primary boton-guardar">
                            <span class="spinner-border spinner-border-sm me-1 d-none" aria-hidden="true"></span>
                            <span class="boton-guardar__texto">Guardar</span>
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <div class="col-12 col-lg-8">
            <section class="tarjeta listado" aria-labelledby="titulo-listado">
                <div class="listado__encabezado">
                    <h2 id="titulo-listado" class="tarjeta__titulo">Personas registradas</h2>
                    <span id="listado-total" class="listado__total"></span>
                </div>

                <div class="listado__titulos" aria-hidden="true">
                    <span>Nombre</span>
                    <span>Email</span>
                    <span>Teléfono</span>
                    <span>Ingreso</span>
                </div>

                <div id="listado-personas" class="listado__personas" role="list"
                     aria-labelledby="titulo-listado" aria-busy="true"></div>

                <div id="listado-estado" class="listado__estado" role="status" aria-live="polite"></div>

                <nav id="listado-paginado" class="paginado" aria-label="Páginas del listado" hidden>
                    <button type="button" class="btn paginado__boton" data-direccion="-1">‹ Anterior</button>
                    <span id="listado-pagina" class="paginado__texto"></span>
                    <button type="button" class="btn paginado__boton" data-direccion="1">Siguiente ›</button>
                </nav>
            </section>
        </div>
    </div>
</main>

<footer class="pie">
    <div class="container-xl">
        Hecho por Franco Russomanno ·
        <a href="https://github.com/francoRussoOrt/redemc-prueba" class="pie__enlace" target="_blank" rel="noopener noreferrer">Ver el código en GitHub</a>
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"
        integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs"
        crossorigin="anonymous"></script>
<script src="assets/js/validacion-persona.js"></script>
<script src="assets/js/api-personas.js"></script>
<script src="assets/js/listado-personas.js"></script>
<script src="assets/js/formulario-persona.js"></script>
</body>
</html>
