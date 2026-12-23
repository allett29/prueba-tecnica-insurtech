// Consulta una cotización con su código y cédula, y permite terminar una emisión pendiente.
// formulario, aviso, llamar, validar y mostrarDesglose vienen de lib/formulario.js

const mensaje = document.querySelector('#mensaje');
const botonEmitir = document.querySelector('#emitir');

// Nombres para el cliente de los códigos de insuecotiz
const estados = { 1: 'Cotizada', 2: 'En inspección', 3: 'Rechazada', 4: 'En proceso', 5: 'Emitida', 6: 'Sin confirmar' };

// Código y cédula consultados; se usan para emitir
let consulta = {};

formulario.addEventListener('submit', async (evento) => {
    evento.preventDefault();  // evita que la página se recargue
    if (!validar()) {
        return;
    }

    const datos = new FormData(formulario);
    const respuesta = await llamar('consultar', datos, formulario.querySelector('button'), 'Consultando…');

    consulta = { codigo: respuesta.codigo, cedula: datos.get('cedula') };
    aviso.textContent = respuesta.estado ? '' : respuesta.mensaje;
    mostrar(respuesta);
});

// Usa el mismo código de la cotización, así la aseguradora no crea otra póliza
botonEmitir.addEventListener('click', async () => {
    const datos = new FormData();
    datos.set('codigo', consulta.codigo);
    datos.set('cedula', consulta.cedula);
    const respuesta = await llamar('emitir', datos, botonEmitir, 'Emitiendo…');

    if (respuesta.poliza) {
        escribir('estado', estados[5]);
        escribir('poliza', respuesta.poliza);
        mensaje.textContent = 'Listo, tu póliza es ' + respuesta.poliza;
        botonEmitir.hidden = true;
    } else {
        mensaje.textContent = respuesta.mensaje;
        botonEmitir.textContent = 'Reintentar';
        botonEmitir.hidden = !respuesta.reintentar;
    }
});

// Llena la tarjeta; lo que no venga en los datos queda con un guion
function mostrar(datos) {
    escribir('estado', estados[datos.estado]);
    escribir('poliza', datos.poliza);
    escribir('cliente', datos.cliente);
    escribir('auto', datos.auto);
    escribir('valor', datos.valor && '$' + datos.valor);
    mostrarDesglose(datos);

    mensaje.textContent = datos.estado ? datos.motivo ?? '' : '';
    botonEmitir.textContent = 'Solicitar emisión';
    botonEmitir.hidden = ![1, 4, 6].includes(datos.estado);  // cotizada, en proceso o sin confirmar
}

// textContent escribe texto simple: si llega HTML, no se ejecuta
function escribir(id, valor) {
    document.getElementById(id).textContent = valor || '—';
}
