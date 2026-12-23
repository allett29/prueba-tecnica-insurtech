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
