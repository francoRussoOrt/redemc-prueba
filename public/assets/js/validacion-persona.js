// Mismas reglas y mensajes que src/Dominio/Persona.php (D21). Si cambia una regla, cambiar las dos.
(function (global) {
    'use strict';

    const NOMBRE_LONGITUD_MAXIMA = 100;
    const EMAIL_LONGITUD_MAXIMA = 254;
    const EMAIL_PARTE_LOCAL_MAXIMA = 64;

    // Los huecos en los rangos del nombre excluyen los signos × (D7) y ÷ (F7).
    const REGEX_NOMBRE_LETRAS_LATINAS = /^[A-Za-z\u{C0}-\u{D6}\u{D8}-\u{F6}\u{F8}-\u{24F} ]+$/u;
    const REGEX_EMAIL = /^[A-Za-z0-9_%+-]+(?:\.[A-Za-z0-9_%+-]+)*@(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+[A-Za-z]{2,63}$/;
    const REGEX_CELULAR_URUGUAYO = /^09[0-9]{7}$/;

    // NFC une la letra y su tilde en un solo carácter: algunos teclados las envían separadas.
    function limpiarNombre(nombre) {
        return nombre.normalize('NFC').trim().replace(/ {2,}/g, ' ');
    }

    function limpiarEmail(email) {
        return email.trim().toLowerCase();
    }

    function errorDeNombre(nombre) {
        if (nombre === '') {
            return 'El nombre es obligatorio.';
        }
        if (nombre.length > NOMBRE_LONGITUD_MAXIMA) {
            return 'El nombre no puede superar los ' + NOMBRE_LONGITUD_MAXIMA + ' caracteres.';
        }
        if (!REGEX_NOMBRE_LETRAS_LATINAS.test(nombre)) {
            return 'El nombre solo puede contener letras y espacios.';
        }
        return null;
    }

    function errorDeEmail(email) {
        if (email === '') {
            return 'El email es obligatorio.';
        }
        if (email.length > EMAIL_LONGITUD_MAXIMA) {
            return 'El email no puede superar los ' + EMAIL_LONGITUD_MAXIMA + ' caracteres.';
        }
        const parteLocal = email.split('@')[0];
        if (parteLocal.length > EMAIL_PARTE_LOCAL_MAXIMA || !REGEX_EMAIL.test(email)) {
            return 'Ingresá un email válido (por ejemplo: nombre@dominio.com).';
        }
        return null;
    }

    function errorDeTelefono(telefono) {
        if (telefono === '' || REGEX_CELULAR_URUGUAYO.test(telefono)) {
            return null;
        }
        return 'El teléfono debe tener 9 dígitos y empezar con 09, sin espacios, guiones ni +598 (ej.: 097680102).';
    }

    global.RegistroPersonas = global.RegistroPersonas || {};
    global.RegistroPersonas.validacion = {
        limpiarNombre: limpiarNombre,
        limpiarEmail: limpiarEmail,
        errorDeNombre: errorDeNombre,
        errorDeEmail: errorDeEmail,
        errorDeTelefono: errorDeTelefono
    };
})(window);
