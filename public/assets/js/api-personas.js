(function ($, global) {
    'use strict';

    const URL_PERSONAS = 'api/personas.php';
    const TIEMPO_LIMITE_MS = 15000;

    const MENSAJES = {
        sinConexion: 'No pudimos conectarnos con el servidor. Revisá tu conexión e intentá de nuevo.',
        tiempoAgotado: 'El servidor tardó demasiado y no pudimos confirmar si se guardó. Recargá la página antes de volver a intentar.',
        respuestaInesperada: 'El servidor devolvió una respuesta inesperada. Intentá de nuevo en unos minutos.',
        datosConErrores: 'Revisá los datos marcados.'
    };

    function tokenCsrf() {
        return $('meta[name="csrf-token"]').attr('content') || '';
    }

    function clasificarError(xhr, estado) {
        if (estado === 'timeout') {
            return { tipo: 'red', mensaje: MENSAJES.tiempoAgotado };
        }
        if (xhr.status === 0) {
            return { tipo: 'red', mensaje: MENSAJES.sinConexion };
        }
        const cuerpo = xhr.responseJSON;
        if ((xhr.status === 409 || xhr.status === 422) && cuerpo && cuerpo.errores) {
            return { tipo: 'campos', codigo: xhr.status, errores: cuerpo.errores, mensaje: MENSAJES.datosConErrores };
        }
        const mensaje = cuerpo && typeof cuerpo.mensaje === 'string' ? cuerpo.mensaje : MENSAJES.respuestaInesperada;
        return { tipo: 'servidor', mensaje: mensaje };
    }

    function registrar(datos) {
        return $.ajax({
            url: URL_PERSONAS,
            method: 'POST',
            data: datos,
            dataType: 'json',
            timeout: TIEMPO_LIMITE_MS,
            headers: { 'X-CSRF-Token': tokenCsrf() }
        }).then(
            function (cuerpo) {
                if (!cuerpo || !cuerpo.persona) {
                    return $.Deferred().reject({ tipo: 'servidor', mensaje: MENSAJES.respuestaInesperada });
                }
                return cuerpo.persona;
            },
            function (xhr, estado) {
                return $.Deferred().reject(clasificarError(xhr, estado));
            }
        );
    }

    function esPaginaValida(cuerpo) {
        return cuerpo !== null && typeof cuerpo === 'object'
            && Array.isArray(cuerpo.personas)
            && typeof cuerpo.pagina === 'number'
            && typeof cuerpo.totalPaginas === 'number'
            && typeof cuerpo.total === 'number';
    }

    function listar(pagina) {
        const xhr = $.ajax({
            url: URL_PERSONAS,
            method: 'GET',
            data: { pagina: pagina },
            dataType: 'json',
            timeout: TIEMPO_LIMITE_MS
        });
        const promesa = xhr.then(
            function (cuerpo) {
                if (!esPaginaValida(cuerpo)) {
                    return $.Deferred().reject({ tipo: 'servidor', mensaje: MENSAJES.respuestaInesperada });
                }
                return cuerpo;
            },
            function (xhrFallido, estado) {
                if (estado === 'abort') {
                    return $.Deferred().reject({ tipo: 'cancelado' });
                }
                return $.Deferred().reject(clasificarError(xhrFallido, estado));
            }
        );
        promesa.cancelar = function () { xhr.abort(); };
        return promesa;
    }

    global.RegistroPersonas.api = { registrar: registrar, listar: listar };
})(jQuery, window);
