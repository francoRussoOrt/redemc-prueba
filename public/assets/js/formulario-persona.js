(function ($, global) {
    'use strict';

    const validacion = global.RegistroPersonas.validacion;
    const api = global.RegistroPersonas.api;

    const VALIDADORES = {
        nombre: function (valor) { return validacion.errorDeNombre(validacion.limpiarNombre(valor)); },
        email: function (valor) { return validacion.errorDeEmail(validacion.limpiarEmail(valor)); },
        telefono: validacion.errorDeTelefono
    };

    const CODIGO_DUPLICADO = 409;
    const MENSAJES_DUPLICADO = {
        email: 'Este email ya está registrado.',
        telefono: 'Este teléfono ya está registrado.'
    };

    function iniciarFormulario($formulario) {
        const $boton = $formulario.find('button[type="submit"]');
        const $spinner = $boton.find('.spinner-border');
        const $textoBoton = $boton.find('.boton-guardar__texto');
        const $aviso = $('#aviso-formulario');
        let enviando = false;

        function $campo(nombre) {
            return $formulario.find('[name="' + nombre + '"]');
        }

        function mostrarErrorDeCampo(nombre, mensaje) {
            const hayError = mensaje !== null;
            $campo(nombre)
                .toggleClass('is-invalid', hayError)
                .attr('aria-invalid', hayError ? 'true' : 'false');
            $('#error-' + nombre).text(mensaje || '').toggleClass('d-block', hayError);
            $('#ayuda-' + nombre).toggleClass('d-none', hayError);
        }

        function validarCampo(nombre) {
            const mensaje = VALIDADORES[nombre]($campo(nombre).val());
            mostrarErrorDeCampo(nombre, mensaje);
            return mensaje === null;
        }

        function primerCampoInvalido() {
            let primero = null;
            Object.keys(VALIDADORES).forEach(function (nombre) {
                if (!validarCampo(nombre) && primero === null) {
                    primero = nombre;
                }
            });
            return primero;
        }

        function mostrarAviso(tipo, mensaje) {
            $aviso.attr('class', 'aviso aviso--' + tipo).text(mensaje);
        }

        function ocultarAviso() {
            $aviso.attr('class', 'aviso').text('');
        }

        function marcarEnvio(activo) {
            enviando = activo;
            $boton.prop('disabled', activo).attr('aria-busy', activo ? 'true' : 'false');
            $spinner.toggleClass('d-none', !activo);
            $textoBoton.text(activo ? 'Guardando…' : 'Guardar');
        }

        function datosParaEnviar() {
            return {
                nombre: validacion.limpiarNombre($campo('nombre').val()),
                email: validacion.limpiarEmail($campo('email').val()),
                telefono: $campo('telefono').val()
            };
        }

        function alGuardar(persona) {
            $formulario[0].reset();
            Object.keys(VALIDADORES).forEach(function (nombre) { mostrarErrorDeCampo(nombre, null); });
            mostrarAviso('exito', 'Datos guardados.');
            $campo('nombre').trigger('focus');
            $(document).trigger('persona-guardada', [persona]);
        }

        function mensajeDelServidor(error, nombre) {
            if (error.codigo === CODIGO_DUPLICADO && MENSAJES_DUPLICADO[nombre]) {
                return MENSAJES_DUPLICADO[nombre];
            }
            return error.errores[nombre];
        }

        function alFallar(error) {
            if (error.tipo === 'campos') {
                const campos = Object.keys(error.errores);
                campos.forEach(function (nombre) { mostrarErrorDeCampo(nombre, mensajeDelServidor(error, nombre)); });
                $campo(campos[0]).trigger('focus');
            }
            mostrarAviso('error', error.mensaje);
        }

        $formulario.on('submit', function (evento) {
            evento.preventDefault();
            if (enviando) {
                return;
            }
            ocultarAviso();

            const campoInvalido = primerCampoInvalido();
            if (campoInvalido !== null) {
                $campo(campoInvalido).trigger('focus');
                return;
            }

            marcarEnvio(true);
            api.registrar(datosParaEnviar())
                .done(alGuardar)
                .fail(alFallar)
                .always(function () { marcarEnvio(false); });
        });

        $formulario.on('blur', '.form-control', function () {
            if (this.value !== '') {
                validarCampo(this.name);
            }
        });
        $formulario.on('input', '.form-control', function () {
            if ($aviso.hasClass('aviso--exito')) {
                ocultarAviso();
            }
            if ($(this).hasClass('is-invalid')) {
                validarCampo(this.name);
            }
        });
    }

    $(function () {
        iniciarFormulario($('#formulario-persona'));
    });
})(jQuery, window);
