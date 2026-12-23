// Funciones que comparten el cotizador y la consulta: llamar a la API, validar y mostrar errores.

const formulario = document.querySelector('#formulario');
const aviso = document.querySelector('#aviso');

// Llama a la API; si recibe un botón, lo bloquea hasta que llega la respuesta
async function llamar(accion, datos, boton, textoEspera) {
    const texto = boton?.textContent;
    if (boton) {
        boton.disabled = true;
        boton.textContent = textoEspera;
    }
    datos.set('accion', accion);

    try {
        const respuesta = await fetch('cotizador_ajax.php', { method: 'POST', body: datos });
        return await respuesta.json();
    } catch {
        return { mensaje: 'No hay conexión, intenta de nuevo', reintentar: true };
    } finally {
        if (boton) {
            boton.disabled = false;
            boton.textContent = texto;
        }
    }
}

// Revisa los campos con las reglas del HTML (required, pattern, min, max); el servidor los vuelve a revisar
function validar() {
    const errores = {};
    for (const campo of formulario.querySelectorAll('input')) {
        if (!campo.checkValidity()) {
            errores[campo.name] = campo.closest('label').querySelector('small').dataset.mensaje;
        }
    }
    aviso.textContent = '';
    mostrarErrores(errores);

    return Object.keys(errores).length === 0;
}

// Escribe cada error debajo de su campo, borra los anteriores y va al primero que falla
function mostrarErrores(errores) {
    for (const texto of formulario.querySelectorAll('small')) {
        const campo = texto.closest('label').querySelector('input');
        texto.textContent = errores[campo.name] ?? '';
        campo.toggleAttribute('aria-invalid', campo.name in errores);
    }
    formulario.querySelector('[aria-invalid]')?.focus();
}
