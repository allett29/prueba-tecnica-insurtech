# Prueba técnica · Cotizador de seguro vehicular

**Aplicación publicada:** https://prueba-tecnica-insurtech-production.up.railway.app

| Parte | Dónde está |
|---|---|
| 1. Cotizador | Este archivo y el código |
| 2. Revisión de código | [parte2/README.md](parte2/README.md) |
| 3. Diseño de la plataforma | [parte3/README.md](parte3/README.md) |
| 4. Bitácora de IA | [Al final de este archivo](#parte-4--bitácora-de-herramientas-e-ia) |

## Cómo está organizado el proyecto y por qué

Es un **monolito modular**: un solo sistema, con una carpeta por módulo. Lo pensé para que sea fácil de leer hoy y pueda crecer sin desordenarse.

```
public/                 lo único visible desde el navegador
  index.php             portada
  cotizador/            módulo: pantallas, su JavaScript y su API (cotizador_ajax.php)
  lib/                  lo que comparten los módulos
    conexion.php        lee la configuración y abre la base
    funciones.php       cálculo del precio, validación de la cédula y respuestas
    encabezado.php      menú de todas las páginas
    formulario.js       funciones comunes de los formularios
    estilos.css
aseguradora/            API simulada de la aseguradora
pruebas/                pruebas del cálculo
base.sql                tablas y tarifa
.env.example            modelo de la configuración
Dockerfile              solo para publicar en Railway; no hace falta para ejecutarlo
parte2/  parte3/        las otras partes de la prueba
```

- **Una carpeta por módulo.** Todo lo del cotizador está junto. Un módulo nuevo va en su propia carpeta, y con muchos módulos los archivos se siguen encontrando rápido.
- **`lib` para lo compartido.** El nombre viene de *library*. La conexión, las funciones, el encabezado y los estilos se escriben una sola vez y no se repiten en cada módulo.
- **Un solo archivo de configuración, `.env`.** Para pasar el proyecto a otro equipo solo se cambia ese archivo. Está fuera de `public` y no se sube al repositorio, porque contiene la clave de la base.
- **Un solo archivo de funciones.** Son pocas y cortas; separarlas daba más archivos sin ganar nada. El precio se calcula en un único lugar, que usan la aplicación y las pruebas. Si crece, se divide por tema.
- **Solo `public` es visible.** La configuración, la base y las pruebas quedan fuera del alcance del navegador.

## Parte 1 · Cotizador

El cliente llena los datos de su auto, ve el precio con su desglose y solicita la póliza. Con su código y su cédula puede volver después a consultarla.

### Cómo probarlo

**Opción 1 · En línea, sin instalar nada**

1. Entrar a https://prueba-tecnica-insurtech-production.up.railway.app y elegir **Cotiza → Cotizador en línea**.
2. Llenar los datos. Para probar sirve la cédula `1710034065`. El precio aparece al completar el año y el valor.
3. Pulsar **Cotizar**, guardar el código y después pulsar **Solicitar emisión**.
4. Para volver a verla: **Consulta → Mi póliza**, con el código o el número de póliza y la cédula.

**Opción 2 · En su computadora, desde GitHub**

Necesita **PHP 8.3 o superior** (con `pdo_mysql`, `curl` y `mbstring`) y **MySQL 8**. **Composer** solo hace falta para las pruebas. En Windows, Laragon ya trae PHP y MySQL.

**1. Descargar el proyecto** y entrar a su carpeta:

```
git clone https://github.com/allett29/prueba-tecnica-insurtech.git
cd prueba-tecnica-insurtech
```

**2. Crear la base.** Abrir [base.sql](base.sql) en HeidiSQL, DBeaver u otro cliente, conectado como administrador, y ejecutarlo completo. Crea la base `insurtech`, sus tablas y la tarifa.

**3. Crear el usuario de la aplicación**, en el mismo cliente. Cambie `TU_CLAVE`:

```sql
CREATE USER 'cotizador_app'@'localhost' IDENTIFIED BY 'TU_CLAVE';
GRANT SELECT ON insurtech.* TO 'cotizador_app'@'localhost';
GRANT INSERT ON insurtech.insuclien TO 'cotizador_app'@'localhost';
GRANT INSERT ON insurtech.insuvehi TO 'cotizador_app'@'localhost';
GRANT INSERT, UPDATE ON insurtech.insucotiz TO 'cotizador_app'@'localhost';
GRANT INSERT ON insurtech.insudcotiz TO 'cotizador_app'@'localhost';
```

**4. Copiar `.env.example` con el nombre `.env`** y escribir esa misma clave en `BD_CLAVE`, entre las comillas.

**5. Encender la página y la aseguradora**, cada una en su propia terminal y dentro de la carpeta del proyecto. Las dos deben quedar abiertas:

```
php -S localhost:8000 -t public
```

```
php -S localhost:8001 aseguradora/aseguradora.php
```

**6. Abrir** http://localhost:8000 y seguir los pasos de la opción 1.

**Pruebas del cálculo** (opcional):

```
composer install
composer test
```

Si al emitir aparece "No pudimos confirmar la emisión", es la falla simulada de 1 de cada 5 llamadas: se pulsa **Reintentar**. Si falla siempre, la aseguradora del paso 5 está apagada.

### Base de datos

La IA propuso una sola tabla de cotizaciones con todo adentro: cliente, auto, desglose y estado. No la acepté: repite datos, cuesta filtrarla y obliga a cambiarla cada vez que el negocio crece. Propuse separarla pensando en la escalabilidad, y quedaron **10 tablas**:

| Qué propuse | Tablas | Para qué |
|---|---|---|
| Clientes y autos aparte | `insuclien`, `insuvehi` | Un cliente puede tener varios autos y cotizar varias veces sin repetir sus datos |
| Cotización y su detalle | `insucotiz`, `insudcotiz` | Saber qué rubros se cobraron y de dónde sale el total |
| Estados en tablas | `insuecotiz`, `insueverif` | Saber qué hacer con el auto y en qué punto va el trámite |
| Tarifa en la base | `insutasat`, `insuvalasg`, `insurubros`, `insutrubro` | Cambiar una tasa, un límite o el IVA con un `UPDATE`, sin tocar el código |

**Por qué tipos de rubro (`insutrubro`).** No todos los rubros se calculan igual: 1 es `PORCENTAJE`, como el IVA de 15 %, y 2 es `FIJO`, como los derechos de emisión de USD 3. Sin el tipo, ese 3 podría leerse como 3 %. Si más adelante aparece otra forma de cobro, se agrega como un tipo nuevo y se programa su cálculo, sin cambiar las tablas.

**Por qué estados en tablas.** La cotización guarda solo el código, y el nombre está en un único lugar. La base no acepta un estado que no exista, y se puede filtrar y sacar reportes por código:

- `insueverif` dice **qué hacer con el auto** según su antigüedad y su valor: 1 cotiza, 2 inspección, 3 no asegurable, 4 deriva a un asesor. Se decide una vez, al cotizar.
- `insuecotiz` dice **en qué punto va el trámite**: 1 cotizada, 2 en inspección, 3 rechazada, 4 emitiendo, 5 emitida, 6 error. Cambia con el tiempo.

Los campos siguen el patrón `tabla_dato_entidad`: `vehi_cod_clien` es, en vehículos, el código del cliente.

**Consultas principales.** Se ejecutan en la base local, después de cotizar y emitir.

Pólizas emitidas. El estado 5 es `EMITIDA`:

```sql
SELECT cotiz_cod_cotiz AS codigo, cotiz_num_poliz AS poliza, cotiz_val_total AS total, cotiz_fec_actu AS fecha
FROM insucotiz
WHERE cotiz_cod_ecotiz = 5;
```

Rubros cobrados en una póliza. Cambie el número por uno de la consulta anterior:

```sql
SELECT rubros_nom_rubros AS rubro, dcotiz_val_base AS base, dcotiz_val_aplic AS aplicado, dcotiz_val_total AS cobrado
FROM insucotiz
JOIN insudcotiz ON dcotiz_cod_cotiz = cotiz_cod_cotiz
JOIN insurubros ON rubros_cod_rubros = dcotiz_cod_rubros
WHERE cotiz_num_poliz = 'POL-000000'
ORDER BY rubros_cod_rubros;
```

De dónde sale el total: valor del auto × tasa = prima neta, más los rubros. `suma` y `total` deben ser iguales:

```sql
SELECT cotiz_val_aseg AS valor_auto, cotiz_por_tasa AS tasa, cotiz_pri_neta AS prima_neta,
       SUM(dcotiz_val_total) AS rubros, cotiz_pri_neta + SUM(dcotiz_val_total) AS suma, cotiz_val_total AS total
FROM insucotiz
JOIN insudcotiz ON dcotiz_cod_cotiz = cotiz_cod_cotiz
WHERE cotiz_num_poliz = 'POL-000000'
GROUP BY cotiz_cod_cotiz;
```

Todas las cotizaciones, con su cliente, auto y estado:

```sql
SELECT cotiz_cod_cotiz AS codigo, clien_nom_clien AS nombres, clien_ape_clien AS apellidos, vehi_mar_vehi AS marca,
       vehi_mod_vehi AS modelo, ecotiz_nom_ecotiz AS estado, cotiz_val_total AS total, cotiz_mot_cotiz AS motivo
FROM insucotiz
JOIN insuecotiz ON ecotiz_cod_ecotiz = cotiz_cod_ecotiz
JOIN insuvehi ON vehi_cod_vehi = cotiz_cod_vehi
JOIN insuclien ON clien_cod_clien = vehi_cod_clien
ORDER BY cotiz_fec_crea DESC;
```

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

- **Pendientes conocidos:** el botón Cotizar se bloquea mientras responde, pero si se vuelve a pulsar después con los mismos datos se guarda otra cotización. También faltan un botón para copiar el código y un enlace a la consulta.
- **Límite de intentos** en la consulta, para que nadie pruebe números de póliza.
- **Login** para asesores y clientes, y el **reporte** interno. Las opciones en gris del menú marcan su lugar.
- **Contacto con un asesor:** el botón aparece cuando el auto no se cotiza en línea, pero aún no tiene acción.
- **Vigencia** de cotizaciones y pólizas, que permita renovar.
- **Empresas con RUC**, con su validación, y **placa** del auto para identificarlo sin dudas.
- **Aviso de privacidad** y atención de pedidos para corregir o borrar datos.
- **IA** para leer la matrícula y llenar los datos del auto.

---

## Parte 4 · Bitácora de herramientas e IA

**Herramientas**
- **Claude Code:** para entender el negocio, discutir la arquitectura y escribir el código, las pruebas y los documentos. Yo definí la estructura, las tablas, sus nombres y qué entraba o no, y aprobé cada paso.
- **Cursor:** para leer el código que generaba la IA y verificar que no hiciera nada de más ni rompiera algo. Con eso le daba la siguiente instrucción. También para manejar el repositorio: hacer los commits y redactar su mensaje con más facilidad.

**Los prompts que más me sirvieron** (resumidos)
1. *"Explícame los términos que usa una aseguradora: prima neta, prima mínima, contribuciones sobre la prima neta y derechos de emisión."* Vengo del área financiera, así que el IVA y los impuestos ya los conocía; me faltaba el lenguaje de seguros. Primero entendí el negocio, calculé un caso a mano y recién después diseñamos las tablas.
2. *"Realizaste cosas que no te pedí. Por favor, rectifícalas y limítate a lo que te estoy pidiendo."* Desde ahí la IA propone, espera mi aprobación y hace solo lo solicitado. Si se extiende, puede romper algo o dejar código muerto que nadie usa.

**Dónde se equivocó la IA y cómo lo detecté**

| Qué hizo | Cómo lo detecté y qué decidí |
|---|---|
| La primera versión tenía 31 archivos para un cotizador pequeño | Al revisar la estructura. La borré completa y empezamos de nuevo, paso a paso: yo definí cada carpeta y cada archivo |
| Propuso una sola tabla para cliente, auto, desglose y estado | Al revisar el diseño antes de crearla. La separé en 10 tablas, explicadas en [Base de datos](#base-de-datos) |
| Escribió en el código valores y códigos del negocio que debían venir de la base | Al leer el código. La tarifa y los estados viven en la base, para que el sistema pueda crecer |
| Programó cosas que no solicité | Al leer el código en el editor. Quité lo que sobraba y dejé solo lo pedido |

**Qué no delegaría a la IA en una empresa de seguros**
- **La base de datos de producción**, ni ejecutar scripts sobre ella. Un error borra o expone datos de clientes. Solo le daría acceso a una copia de desarrollo con datos ficticios, porque un clon real trae cédulas y correos.
- **Emitir o rechazar una póliza sin que una persona lo revise**, porque compromete legalmente a la empresa.
