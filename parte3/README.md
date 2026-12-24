# Parte 3 · Diseño de la plataforma

## 1. Stack y arquitectura

**Laravel** es la base de todo. Es un framework completo: ya trae login, permisos por rol, tareas en cola, correos y pruebas. No hay que construir ni mantener esas piezas a mano, y ese tiempo va al negocio. En un solo sistema viven:

- **Portal del cliente:** cotizar, ver pólizas y pagos, y pagar.
- **Portal administrador:** validar pólizas, reportes, usuarios y permisos.
- **Procesos internos:** emisión, cobros recurrentes y conexión con las aseguradoras.

**MySQL**, porque es lo que ya usa la empresa. **Vue** para la web, y el mismo código se empaqueta como **app móvil**: propongo construir las dos a la par y lanzarlas juntas. **PayPhone** para los pagos, con el que ya tengo experiencia: guarda la tarjeta como un token y permite [cobrar otra vez sin pedirla](https://docs.payphone.app/tokenizacion), y con eso el sistema programa los cobros recurrentes.

```
 Web y app (Vue) ──► Laravel ──► MySQL
                        ├──► Aseguradoras A y B (API)
                        ├──► Aseguradoras C y D (correo y Excel)
                        └──► PayPhone · correo · IA
```

Es un **monolito modular**: un solo sistema dividido en módulos. Estando solo, es más simple de mantener que varios servicios.

**Servidor en Miami**, el más cercano a Ecuador entre los de [Vultr](https://www.vultr.com/pricing/), con dominio propio y cPanel. Se puede iniciar con **un VPS** para todo. Si el presupuesto lo permite, recomiendo **dos**: uno para el sistema y otro para la base, comunicados por red privada. Así la base no queda expuesta a internet y cada uno crece por separado.

## 2. Aseguradoras y chatbot

**A y B, con API:** cada una es un módulo que se conecta a su API.

**C y D, por correo y Excel:**
1. Primero les propondría una carpeta compartida segura (SFTP): es más confiable que el correo y no les exige construir una API.
2. Si no es posible, un **buzón que avisa al sistema** apenas llega un correo. Cada solicitud sale en la plantilla de la aseguradora con un código en el asunto, que identifica la respuesta.
3. El código lee los Excel de formato fijo. La **IA** solo extrae datos de PDF o texto libre.
4. El sistema compara contra lo cotizado y **una persona confirma** antes de emitir.

**Chatbot para clientes.** *Contratado por API:* se paga por uso y está listo en días. *Propio:* exige comprar equipo (solo la tarjeta gráfica, entre USD 800 y 2.800), entrenarlo y mantenerlo. Empezaría por API; he trabajado en uno propio y lo evaluaría cuando el volumen lo justifique.

## 3. Seguridad y datos personales

- **Doble verificación:** contraseña o token, más un código de un solo uso (OTP). Si una clave se filtra, no alcanza para entrar.
- **API:** tokens que vencen, CORS limitado a nuestros dominios y límite de intentos. DNS propio y HTTPS en todo.
- **Permiso de datos:** al cotizar, una casilla propia, sin marcar y separada de los términos, que cita la Ley Orgánica de Protección de Datos Personales. Se guarda la fecha y la versión del texto aceptado.
- **Firma de la póliza:** si se exige, el cliente usa su firma electrónica o un proveedor acreditado se la da en el momento. Si no puede en línea, sube el documento firmado a mano y una persona lo valida.
- **Área legal:** estos dos puntos necesitan un análisis más a fondo con ella antes de salir a producción: el texto del permiso, qué firma es válida y cuánto tiempo se guardan los datos.
- **Datos sensibles cifrados** y tapados en pantalla. Las tarjetas las guarda PayPhone, nunca nosotros.
- **Registro** de quién vio o cambió cada póliza, y **respaldo diario** fuera del servidor.

## 4. Construir, contratar y no hacer

| Construir | Contratar | No hacer el primer año |
|---|---|---|
| Cotización y emisión | Servidor, dominio y cPanel | Microservicios |
| Portales de cliente y administrador | PayPhone y firma electrónica | Una app aparte, con otro código |
| Conexión con aseguradoras | Correo y respaldos | Chatbot propio |
| App con el código de la web | IA por API | Que la IA emita sin una persona |

## 5. Primeros 90 días y costo

| Días | Entrega |
|---|---|
| 1–30 | Laravel con usuarios y permisos, y cotizador migrado. Pedir accesos de prueba a las aseguradoras y a PayPhone |
| 31–60 | Aseguradoras A y B, pagos y portal del cliente |
| 61–90 | Aseguradoras C y D, portal administrador, y web y app listas para lanzar |

El plan depende de que las aseguradoras entreguen sus accesos y de que las tiendas aprueben la app.

**El desarrollo y las pruebas se hacen en local, sin costo.** En producción, por mes y sin sueldos:

| Concepto, en USD | Un VPS | Dos VPS | Fuente |
|---|---|---|---|
| Servidor en Miami | 48 (8 GB) | 72 (8 GB + 4 GB) | [Vultr](https://www.vultr.com/pricing/) |
| cPanel, licencia Solo | 33 | 33 | [cPanel](https://www.cpanel.net/pricing/) |
| Dominio .com.ec (35,70 al año) | 3 | 3 | [Dynadot](https://www.dynadot.com/es/dominio/com.ec) |
| Respaldos (estimado, 20 % del servidor) | 10 | 14 | – |
| Correo, hasta 3.000 al mes | 0 | 0 | [Resend](https://resend.com/pricing) |
| IA para chatbot y documentos (estimado) | 15 | 15 | [Claude](https://platform.claude.com/docs/en/about-claude/pricing) |
| **Total aproximado** | **~110** | **~140** | |

**Aparte:** PayPhone cobra [5 % más IVA por cada cobro con tarjeta](https://www.payphone.app/negocios), y publicar la app cuesta [USD 99 al año en Apple](https://developer.apple.com/programs/whats-included/) y USD 25 una sola vez en Google. La firma electrónica se cotiza con el proveedor. Precios de diciembre de 2026.
