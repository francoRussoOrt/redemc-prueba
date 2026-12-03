(function ($, global) {
    'use strict';

    const api = global.RegistroPersonas.api;

    const formatoFecha = new Intl.DateTimeFormat('es-UY', {
        day: '2-digit',
        month: '2-digit',
        year: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false
    });

    function crearDato(clase, texto) {
        return $('<span>', { 'class': 'persona__dato ' + clase, text: texto });
    }

    function crearEmail(email) {
        const posicionArroba = email.lastIndexOf('@');
        return $('<span>', { 'class': 'persona__dato persona__email' }).append(
            document.createTextNode(email.slice(0, posicionArroba)),
            $('<wbr>'),
            document.createTextNode(email.slice(posicionArroba))
        );
    }

    function crearFila(persona, esNueva) {
        const claseTelefono = persona.telefono ? 'persona__telefono' : 'persona__telefono persona__telefono--vacio';
        const $fecha = $('<time>', {
            'class': 'persona__dato persona__fecha',
            datetime: persona.fechaInsertado,
            text: formatoFecha.format(new Date(persona.fechaInsertado))
        });

        return $('<div>', { 'class': esNueva ? 'persona persona--nueva' : 'persona', role: 'listitem' }).append(
            crearDato('persona__nombre', persona.nombre),
            crearEmail(persona.email),
            crearDato(claseTelefono, persona.telefono || 'Sin teléfono'),
            $fecha
        );
    }

    function iniciarListado() {
        const $personas = $('#listado-personas');
        const $estado = $('#listado-estado');
        const $total = $('#listado-total');
        const $paginado = $('#listado-paginado');
        const $textoPagina = $('#listado-pagina');
        const $anterior = $paginado.find('[data-direccion="-1"]');
        const $siguiente = $paginado.find('[data-direccion="1"]');
        let paginaPedida = 1;
        let pedidoEnCurso = null;

        function mostrarEstado(mensaje, conReintento) {
            $estado.text(mensaje);
            if (conReintento) {
                $estado.append(' ', $('<button>', {
                    type: 'button',
                    'class': 'btn btn-link p-0 align-baseline listado__reintentar',
                    text: 'Reintentar'
                }));
            }
        }

        function mostrarPagina(datos, idNueva) {
            paginaPedida = datos.pagina;
            $personas.empty().append(datos.personas.map(function (persona) {
                return crearFila(persona, persona.id === idNueva);
            }));

            $total.text(datos.total > 0 ? datos.total + ' en total' : '');
            if (datos.total === 0) {
                mostrarEstado('Todavía no hay personas registradas.', false);
            } else {
                $estado.empty();
            }

            $paginado.prop('hidden', datos.totalPaginas <= 1);
            $textoPagina.text('Página ' + datos.pagina + ' de ' + datos.totalPaginas);
            $anterior.prop('disabled', datos.pagina <= 1);
            $siguiente.prop('disabled', datos.pagina >= datos.totalPaginas);
        }

        function marcarCarga(activa) {
            $personas.attr('aria-busy', activa ? 'true' : 'false').toggleClass('listado__personas--cargando', activa);
        }

        function cargar(pagina, idNueva) {
            if (pedidoEnCurso) {
                pedidoEnCurso.cancelar();
            }
            marcarCarga(true);
            paginaPedida = pagina;

            const pedido = api.listar(pagina);
            pedidoEnCurso = pedido;

            return pedido
                .done(function (datos) { mostrarPagina(datos, idNueva); })
                .fail(function (error) {
                    if (error.tipo !== 'cancelado') {
                        mostrarEstado('No se pudo cargar el listado.', true);
                    }
                })
                .always(function () {
                    if (pedidoEnCurso === pedido) {
                        pedidoEnCurso = null;
                        marcarCarga(false);
                    }
                });
        }

        $paginado.on('click', '.paginado__boton', function () {
            const $boton = $(this);
            const $otroBoton = $boton.is($anterior) ? $siguiente : $anterior;
            cargar(Math.max(1, paginaPedida + Number($boton.data('direccion')))).done(function () {
                if ($boton.prop('disabled')) {
                    $otroBoton.trigger('focus');
                }
            });
        });

        $estado.on('click', '.listado__reintentar', function () {
            cargar(paginaPedida);
        });

        $(document).on('persona-guardada', function (evento, persona) {
            cargar(1, persona.id);
        });

        mostrarEstado('Cargando personas…', false);
        cargar(1);
    }

    $(iniciarListado);
})(jQuery, window);
