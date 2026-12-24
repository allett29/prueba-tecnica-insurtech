# Prueba técnica · Cotizador de seguro vehicular

**Aplicación publicada:** https://prueba-tecnica-insurtech-production.up.railway.app

| Parte | Dónde está |
|---|---|
| 1. Cotizador | Este archivo y el código |
| 2. Revisión de código | [parte2/README.md](parte2/README.md) |
| 3. Diseño de la plataforma | [parte3/README.md](parte3/README.md) |
| 4. Bitácora de IA | [Al final de este archivo](#parte-4--bitácora-de-herramientas-e-ia) |

## Parte 1 · Cotizador

El cliente llena los datos de su auto, ve el precio con su desglose y solicita la póliza. Con su código y su cédula puede volver después a consultarla.

### Cómo ejecutarlo

Necesita **PHP 8.3 o superior** (con `pdo_mysql`, `curl` y `mbstring`), **MySQL 8** y **Composer** para las pruebas.

**1. Crear la base** con sus tablas y la tarifa, ejecutando [base.sql](base.sql) como administrador:

```
mysql -u root -p < base.sql
```

**2. Crear el usuario de la aplicación.** Cambie `TU_CLAVE`:

```sql
CREATE USER 'cotizador_app'@'localhost' IDENTIFIED BY 'TU_CLAVE';
GRANT SELECT ON insurtech.* TO 'cotizador_app'@'localhost';
GRANT INSERT ON insurtech.insuclien TO 'cotizador_app'@'localhost';
GRANT INSERT ON insurtech.insuvehi TO 'cotizador_app'@'localhost';
GRANT INSERT, UPDATE ON insurtech.insucotiz TO 'cotizador_app'@'localhost';
GRANT INSERT ON insurtech.insudcotiz TO 'cotizador_app'@'localhost';
```

**3. Copiar `.env.example` como `.env`** y escribir la clave en `BD_CLAVE`.

**4. Encender la página y la aseguradora**, cada una en su terminal:

```
php -S localhost:8000 -t public
php -S localhost:8001 aseguradora/aseguradora.php
```

**5. Abrir** http://localhost:8000. Para probar sirve la cédula `1710034065`.

**Pruebas del cálculo:**

```
composer install
composer test
```

Si al emitir aparece "No pudimos confirmar la emisión", es la falla simulada de 1 de cada 5 llamadas: se pulsa **Reintentar**. Si falla siempre, la aseguradora está apagada.

### Estructura

```
public/                 lo único visible desde el navegador
  index.php             portada
  cotizador/            pantallas (cotizador, consulta) y la API (cotizador_ajax.php)
  lib/                  conexión, cálculo, encabezado y estilos
aseguradora/            API simulada de la aseguradora
base.sql                tablas y tarifa
pruebas/                pruebas del cálculo
```

En la base, los campos siguen el patrón `tabla_dato_entidad`: `vehi_cod_clien` es, en vehículos, el código del cliente.

### API

Todo entra por `POST` a `cotizador/cotizador_ajax.php`, según el campo `accion`:

| Acción | Qué hace |
|---|---|
| `calcular` | Devuelve el precio sin guardar nada |
| `cotizar` | Valida, calcula, guarda y devuelve el código |
| `consultar` | Busca por código o número de póliza, más la cédula |
| `emitir` | Pide la póliza a la aseguradora |

### Decisiones

- **PHP puro.** El cotizador es pequeño y un framework agregaba más de lo que resolvía. Para la plataforma completa propongo Laravel (Parte 3).
- **MySQL**, porque es lo que ya usa la empresa.
- **La tarifa está en la base.** Cambiar una tasa o el IVA es un `UPDATE`, sin tocar el código.
- **Cada cotización guarda su detalle**, con el porcentaje aplicado ese día. Si la tarifa cambia, las anteriores no se alteran y se puede explicar su total.
- **El precio se calcula solo en el servidor.** El navegador nunca lo envía.
- **Una sola póliza, aunque algo falle:**
  1. Antes de llamar a la aseguradora, la cotización se aparta. Si llegan dos solicitudes juntas, solo una sigue.
  2. Solo queda emitida si la aseguradora responde 201 con el número de póliza. Si no, queda en error y se puede reintentar.
  3. El reintento usa el mismo código, y la aseguradora devuelve la misma póliza en lugar de crear otra.
- **Datos personales:** se piden con autorización y se guarda la fecha. La cédula y el correo no van en la dirección de la página ni en los registros, y la API los devuelve tapados.
- **Seguridad:** consultas preparadas, validación en el navegador y en el servidor, claves en el `.env` y un usuario de base que no puede borrar ni cambiar la tarifa.

### Supuestos ante ambigüedades

- **Antigüedad** = año actual menos año del auto. Un modelo del próximo año cuenta como 0.
- **8.000 y 60.000 exactos** sí se cotizan.
- **Recargos y contribuciones** se calculan sobre la prima neta, sin sumarse entre sí.
- **Deducible estándar:** precio normal, sin recargo. El enunciado solo define el del bajo.
- **Prima mínima de USD 250:** con las tasas actuales nunca se activa, porque el auto más barato ya da 256. Está programada por si cambia la tarifa.
- **Más de 15 años o valor fuera de rango:** se guarda como rechazada, con su motivo. Si fallan los dos, se informa la antigüedad.
- **Una póliza por auto.** Como no se pide la placa, un auto se reconoce por dueño, marca, modelo y año.
- **Si la cédula ya existe**, se conservan los datos guardados: sin login no se sabe quién escribe.
- **Estado `EMITIENDO`:** se agregó a los cinco del enunciado para evitar la doble emisión.

### Segunda versión

- **Pendientes conocidos:** evitar que se guarden cotizaciones repetidas al pulsar varias veces Cotizar, un botón para copiar el código y un enlace a la consulta desde la cotización.
- **Límite de intentos** en la consulta, para que nadie pruebe números de póliza.
- **Login** para asesores y clientes, y el **reporte** interno. Las opciones en gris del menú marcan su lugar.
- **Contacto con un asesor:** el botón aparece cuando el auto no se cotiza en línea, pero aún no tiene acción.
- **Vigencia** de cotizaciones y pólizas, que permita renovar.
- **Empresas con RUC**, y placa del auto.
- **Aviso de privacidad** y atención de pedidos para corregir o borrar datos.
- **IA** para leer la matrícula y llenar los datos del auto.

---

## Parte 4 · Bitácora de herramientas e IA

**Herramientas**
- **Claude Code:** para entender el negocio, discutir la arquitectura y escribir el código, las pruebas y los documentos. Yo definí la estructura, las tablas, sus nombres y qué entraba o no, y aprobé cada paso.
- **Cursor:** para leer el código que generaba la IA y verificar que no hiciera nada de más ni rompiera algo. Con eso le daba la siguiente instrucción.

**Los prompts que más me sirvieron**
1. *"No entiendo mucho qué es la prima, la prima neta mínima, las contribuciones sobre la prima neta, los derechos de emisión y el IVA."* Primero entendí el negocio, calculé un caso a mano y recién después diseñamos las tablas.
2. *"Haces cosas adicionales a las que te pido."* Desde ahí la IA propone, espera mi aprobación y hace solo lo pedido.

**Dónde se equivocó la IA y cómo lo detecté**

| Qué hizo | Cómo lo detecté y qué decidí |
|---|---|
| La primera versión tenía 31 archivos para un cotizador pequeño | Al revisar la estructura. La borré completa y empezamos de nuevo, paso a paso |
| Agregó a la portada textos, botones y tarjetas que no pedí | Al verla en el navegador. Volvimos a solo el encabezado |
| Declaró constantes para códigos que ya estaban en la base | Al leer el código. Ahora compara directo contra el código de la tabla |

**Qué no delegaría a la IA en una empresa de seguros**
- **La base de datos de producción**, ni ejecutar scripts sobre ella. Un error borra o expone datos de clientes. Solo le daría acceso a una copia de desarrollo con datos ficticios, porque un clon real trae cédulas y correos.
- **Emitir o rechazar una póliza sin que una persona lo revise**, porque compromete legalmente a la empresa.
