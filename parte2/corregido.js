// Parte 2: los tres problemas más graves, corregidos. La revisión completa está en README.md.
//
// En cada corrección está primero el código ANTES, comentado, y debajo el código que queda.

const express = require('express');
const mysql = require('mysql2/promise');  // reemplaza a "mysql": permite usar await

const app = express();
app.use(express.json());

// ---------------------------------------------------------------
// CORRECCIÓN 1: claves escritas en el código
// ---------------------------------------------------------------
// ANTES:
//   const db = mysql.createConnection({
//     host: 'prod-db.empresa.com',
//     user: 'admin',
//     password: 'Seguros2024!',
//     database: 'polizas'
//   });
//   const ASEGURADORA_API_KEY = 'sk_live_8f3a9c2b7e1d';
//
// POR QUÉ ESTÁ MAL: quien vea el repositorio entra a la base de producción y emite pólizas.
// AHORA: las claves se leen de variables de entorno, que no se suben al repositorio.
// Las que estaban escritas ya se filtraron: también hay que cambiarlas.
const db = mysql.createPool({
  host: process.env.DB_HOST,
  user: process.env.DB_USUARIO,  // un usuario con permisos limitados, no admin
  password: process.env.DB_CLAVE,
  database: process.env.DB_NOMBRE
});

// ---------------------------------------------------------------
// CORRECCIÓN 2: inyección SQL
// ---------------------------------------------------------------
// ANTES:
//   db.query("SELECT * FROM polizas WHERE cedula = '" + cedula + "'", (err, rows) => {
//     if (err) return res.status(500).send(err);
//     res.json(rows);
//   });
//
// POR QUÉ ESTÁ MAL: si en la cédula escriben  ' OR '1'='1  la consulta queda
//   WHERE cedula = '' OR '1'='1'
// que siempre es verdad, y devuelve las pólizas de todos los clientes.
// AHORA: el ? reserva el lugar y el dato viaja aparte, como un texto cualquiera.

// Devuelve las pólizas de un cliente
// PENDIENTE (#4): falta el login. Hasta tenerlo, esta ruta no debe salir a producción.
app.get('/api/polizas', async (req, res) => {
  try {
    const [polizas] = await db.execute('SELECT * FROM polizas WHERE cedula = ?', [req.query.cedula ?? '']);
    res.json(polizas);
  } catch (error) {
    responderError(res, error);
  }
});

// ---------------------------------------------------------------
// CORRECCIÓN 3: póliza marcada como emitida sin confirmarlo
// ---------------------------------------------------------------
// ANTES:
//   const { cotizacionId } = req.body;
//   const resp = await fetch('https://api.aseguradora.example/emitir?key=' + ASEGURADORA_API_KEY, {
//     method: 'POST',
//     body: JSON.stringify({ cotizacionId })
//   });
//   const data = await resp.json();
//   db.query("UPDATE cotizaciones SET estado='EMITIDA' WHERE id=" + cotizacionId);
//   res.json(data);
//
// POR QUÉ ESTÁ MAL:
//   - Nunca revisa la respuesta: con un 503 igual marca EMITIDA y el cliente cree estar asegurado.
//   - Un doble clic emite dos pólizas, porque no revisa si ya se estaba emitiendo.
//   - No guarda el número de póliza.
//   - La ruta y los campos no son los del contrato, y la clave viaja en la URL.
//   - El UPDATE también permite inyección SQL.
//
// AHORA, en orden:
//   1. Aparta la cotización: pasa a EMITIENDO, y solo una solicitud lo logra.
//   2. Llama a la aseguradora con el contrato correcto.
//   3. Solo con 201 y un número de póliza queda EMITIDA; si no, ERROR, y se puede reintentar.
//
// PENDIENTE (#4): aquí también falta el login. Hoy cualquiera puede pedir la emisión de una cotización ajena.
app.post('/api/emitir', async (req, res) => {
  const id = req.body.cotizacionId ?? '';

  try {
    // 1. Si llegan dos solicitudes juntas, solo una logra cambiar el estado
    const [apartada] = await db.execute(
      "UPDATE cotizaciones SET estado = 'EMITIENDO' WHERE id = ? AND estado IN ('COTIZADA', 'ERROR')", [id]
    );
    if (apartada.affectedRows === 0) {
      return res.status(409).json({ error: 'La cotización no se puede emitir' });
    }

    const [[cotizacion]] = await db.execute('SELECT cedula, prima_total FROM cotizaciones WHERE id = ?', [id]);

    // 2. Fuera de cualquier transacción: puede tardar varios segundos
    const poliza = await pedirPoliza(id, cotizacion);

    // 3. poliza es null si la aseguradora no la confirmó
    await db.execute(
      'UPDATE cotizaciones SET estado = ?, numero_poliza = ? WHERE id = ?', [poliza ? 'EMITIDA' : 'ERROR', poliza, id]
    );
    if (!poliza) {
      return res.status(503).json({ error: 'No pudimos confirmar la emisión, intenta de nuevo' });
    }
    res.json({ numero_poliza: poliza, estado: 'EMITIDA' });
  } catch (error) {
    responderError(res, error);
  }
});

// Devuelve el número de póliza, o null si la aseguradora falló o no respondió.
// Al reintentar se envía el mismo cotizacion_id, para que la aseguradora no cree otra póliza.
async function pedirPoliza(id, cotizacion) {
  try {
    const respuesta = await fetch('https://api.aseguradora.example/emisiones', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Authorization: 'Bearer ' + process.env.ASEGURADORA_API_KEY  // ya no viaja en la URL
      },
      body: JSON.stringify({
        cotizacion_id: String(id),
        cedula: cotizacion.cedula,
        prima_total: Number(cotizacion.prima_total)
      }),
      signal: AbortSignal.timeout(10000)  // espera 10 segundos como máximo
    });

    return respuesta.status === 201 ? (await respuesta.json()).numero_poliza ?? null : null;
  } catch {
    return null;
  }
}

// El cliente ve un mensaje general; el detalle queda en el registro, sin datos personales
function responderError(res, error) {
  console.error('Error de base de datos:', error.code);
  res.status(500).json({ error: 'Ocurrió un error, intenta de nuevo' });
}

// calcularPrima (#9) queda pendiente: no se usa en este código. La versión correcta está en la Parte 1.

app.listen(3000);
