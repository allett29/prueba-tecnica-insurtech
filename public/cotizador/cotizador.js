// Envía el formulario a cotizador_ajax.php y muestra la respuesta.
// Aquí no se calcula ningún precio: todo llega del servidor.
// formulario, aviso, llamar, validar y mostrarErrores vienen de lib/formulario.js

const resultado = document.querySelector('#resultado');
const mensaje = document.querySelector('#mensaje');
const botonEmitir = document.querySelector('#emitir');
const botonAsesor = document.querySelector('#asesor');

// Código y cédula de la última cotización; se usan para emitir y para reintentar
let cotizacion = {};

// Cada cambio en el auto suma 1; sirve para ignorar respuestas viejas que lleguen tarde
let cambio = 0;

// Mientras se llenan los datos del auto, la tarjeta muestra el precio. Todavía no se guarda nada
formulario.addEventListener('input', async (evento) => {
    if (!['marca', 'modelo', 'anio', 'valor', 'uso', 'deducible'].includes(evento.target.name)) {
        return;
    }

    // El auto cambió: la cotización anterior ya no se puede emitir
    document.getElementById('codigo').textContent = '—';
    botonEmitir.hidden = true;

    const esteCambio = ++cambio;
    await new Promise((seguir) => setTimeout(seguir, 300));  // espera a que termine de escribir
    if (esteCambio !== cambio) {
        return;
    }

    const datos = new FormData();  // solo lo necesario para el precio, sin datos personales
    for (const campo of ['anio', 'valor', 'uso', 'deducible']) {
        datos.set(campo, formulario[campo].value);
    }
    const completo = formulario.anio.checkValidity() && formulario.valor.checkValidity();
    const respuesta = completo ? await llamar('calcular', datos) : {};
    if (esteCambio === cambio) {
        mostrar(respuesta);
    }
});

formulario.addEventListener('submit', async (evento) => {
    evento.preventDefault();  // evita que la página se recargue
    if (!validar()) {
        return;
    }

    cambio++;
    const datos = new FormData(formulario);
    const respuesta = await llamar('cotizar', datos, formulario.querySelector('button'), 'Cotizando…');

    if (respuesta.codigo) {
        cotizacion = { codigo: respuesta.codigo, cedula: datos.get('cedula') };
        mostrar(respuesta);
        resultado.scrollIntoView({ block: 'nearest' });
    } else {
        aviso.textContent = respuesta.mensaje;
        mostrarErrores(respuesta.errores ?? {});
    }
});

// Reintentar usa el mismo código, así la aseguradora no crea otra póliza
botonEmitir.addEventListener('click', async () => {
    const datos = new FormData();
    datos.set('codigo', cotizacion.codigo);
    datos.set('cedula', cotizacion.cedula);
    const respuesta = await llamar('emitir', datos, botonEmitir, 'Emitiendo…');

    if (respuesta.poliza) {
        mensaje.textContent = 'Listo, tu póliza es ' + respuesta.poliza;
        botonEmitir.hidden = true;
    } else {
        mensaje.textContent = respuesta.mensaje;
        botonEmitir.textContent = 'Reintentar';
        botonEmitir.hidden = !respuesta.reintentar;  // si el auto ya tiene póliza, reintentar no sirve
    }
});

// Llena la tarjeta; lo que no venga en los datos queda con un guion
function mostrar(datos) {
    const rubros = datos.detalle ?? {};  // llega con los códigos de insurubros
    const hayPrecio = datos.estado === 1;  // 1 cotizada
    const escribir = (id, valor) => {
        document.getElementById(id).textContent = hayPrecio ? '$' + Number(valor).toFixed(2) : '—';
    };

    document.getElementById('codigo').textContent = datos.codigo ?? '—';
    escribir('neta', datos.prima_neta);
    escribir('recargo_uso', rubros[1]?.total ?? 0);        // solo viene si es comercial
    escribir('recargo_deducible', rubros[2]?.total ?? 0);  // solo viene si es bajo
    escribir('contribuciones', rubros[3]?.total + rubros[4]?.total);
    escribir('derechos', rubros[5]?.total);
    escribir('iva', rubros[7]?.total);
    escribir('total', datos.total);

    mensaje.textContent = datos.motivo ?? '';
    botonEmitir.textContent = 'Solicitar emisión';
    botonEmitir.hidden = !(hayPrecio && datos.codigo);  // sin código todavía no hay nada que emitir

    botonAsesor.hidden = datos.estado !== 2 && datos.estado !== 3;  // en inspección o rechazada
}
