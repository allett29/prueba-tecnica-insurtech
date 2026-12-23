# Parte 3 · Diseño de la plataforma

## 1. Arquitectura y stack

```
   Web (Vue)          Panel interno          App móvil (después)
        └───────────────────┼───────────────────┘
                        API JSON
                            │
      ┌──────── Laravel: un solo sistema, por módulos ────────┐
      │  Cotizador · Emisión · Portal · Chatbot               │
      │  Aseguradoras (las 4 se usan igual) · Tareas en cola  │
      └────┬──────────────────┬───────────────────────┬───────┘
         MySQL        Aseguradoras A y B      Aseguradoras C y D
                           (API)               (correo y Excel)
```

**Monolito modular en un VPS:** un solo sistema y un solo despliegue, con cada tema en su módulo. Estando solo, los microservicios multiplicarían los despliegues y las fallas. Si un módulo crece, se separa después.

**Laravel**, porque trae login, permisos, colas, correos y pruebas, y ese tiempo lo dedico al negocio. Hay que seguir sus reglas y mantenerlo actualizado, pero para un portal con usuarios vale la pena. Ya lo he usado.

**MySQL**, porque es lo que ya usa la empresa. **Vue** para la web, que después puede convertirse en app.

## 2. Aseguradoras sin API

Para el resto del sistema las cuatro funcionan igual. Las que trabajan por correo responden "pendiente" en lugar de la póliza:

1. El sistema llena la **plantilla Excel de la aseguradora** y la envía por correo con un código en el asunto.
2. Una **bandeja de pendientes** muestra cada solicitud y avisa si se demoran.
3. Cuando responden, el código del asunto dice a qué cotización pertenece. Si llega en PDF o texto libre, **la IA extrae los datos**.
4. El sistema los **compara con lo cotizado** y una **persona confirma**. Solo entonces queda emitida.

Con cada aseguradora se acuerdan antes la plantilla, el buzón y el tiempo de respuesta.

## 3. Seguridad y datos personales

- **Permiso en dos momentos:** al cotizar, una casilla que cita la Ley Orgánica de Protección de Datos Personales, con fecha y versión del texto. Al emitir, el cliente firma en línea el documento de datos junto con la póliza, con un proveedor acreditado. El formato lo redacta un abogado.
- **Pedir solo lo necesario.** Cédula y correo tapados en pantalla, y nunca en direcciones ni registros.
- **Cifrado** en la conexión, en los datos sensibles y en los respaldos.
- **Permisos por rol**, doble factor para el equipo interno y código de un solo uso para los clientes.
- **Registro** de quién vio o cambió cada póliza.
- **Respaldo diario** fuera del servidor, y probar cada mes que se puede restaurar.
- **Proveedores** con acuerdo de tratamiento de datos. A la IA se le envía lo mínimo.

## 4. Construir, contratar y no hacer

| Construir | Contratar o usar como servicio | No hacer el primer año |
|---|---|---|
| Tarifas, cotización y emisión | Servidor y dominio | Microservicios |
| Conexión con las aseguradoras | Correo y WhatsApp | App nativa |
| Bandeja de pendientes | Firma electrónica y pagos | Entrenar una IA propia |
| Portal de clientes | IA para el chatbot y los documentos | Robots sobre los portales de las aseguradoras |
| | Monitoreo de errores | Que la IA emita sin una persona |

**Chatbot:** contratado por API al inicio. Responde preguntas frecuentes con información aprobada y pasa a un asesor lo que no sabe. Uno propio exige comprar un equipo desde el primer día (solo la tarjeta gráfica cuesta entre USD 800 y 2.800), mantenerlo encendido y ajustarlo. Tengo experiencia desarrollando uno, y lo evaluaría cuando el volumen lo justifique.

## 5. Primeros 90 días y costo

| Días | Entrega |
|---|---|
| 1–30 | Pedir a las aseguradoras sus ambientes de prueba. Base en Laravel, cotizador migrado y servidor de pruebas. Aseguradora A por API |
| 31–60 | Aseguradora B por API. Panel interno con permisos. Aseguradora C por correo, con su bandeja |
| 61–90 | Aseguradora D. Portal básico para consultar pólizas. Piloto de IA leyendo respuestas, con confirmación humana |

El chatbot y la firma electrónica entran después, con el flujo principal ya estable. El plan depende de que las aseguradoras entreguen a tiempo sus accesos.

| Etapa | USD al mes, sin sueldos |
|---|---|
| Desarrollo solo en mi equipo | 0 |
| Desarrollo con servidor de pruebas y dominio | ~15 |
| Producción: servidor (~24), respaldos, correo e IA | ~50–80 |

Son precios de referencia de diciembre de 2026, y se confirman al salir a producción. Aparte van los costos por uso, como la firma electrónica y los mensajes. Para administrar el servidor usaría un panel gratuito, o cPanel si se justifica su licencia.
